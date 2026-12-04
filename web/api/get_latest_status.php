<?php
/**
 * API Endpoint: Get Latest Status
 * Returns current ESP32, buzzer, sensor status, and stand duration
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

include '../db_conn.php';

$response = [
    'esp32_online' => false,
    'buzzer_muted' => false,
    'temperature' => 0,
    'humidity' => 0,
    'rain_status' => 'Unknown',
    'stand_status' => 'Unknown',
    'last_update' => null,
    'temp_trend' => 0,
    'hum_trend' => 0,
    'stand_duration_seconds' => 0,
    'stand_duration_formatted' => '0h 0m',
    'last_change_time' => null
];

// Get latest sensor data
$sql = "SELECT * FROM sensor_data ORDER BY id DESC LIMIT 10";
$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }

    // Latest reading
    $latest = $rows[0];
    $response['temperature'] = round(floatval($latest['temperature']), 1);
    $response['humidity'] = round(floatval($latest['humidity']), 0);
    $response['rain_status'] = ($latest['rain_status'] == 0) ? 'Dry' : 'Rain';
    $response['stand_status'] = $latest['stand_status'];
    $response['last_update'] = $latest['created_at'];

    // Check if ESP32 is online (if last update was within 60 seconds)
    $lastUpdateTime = strtotime($latest['created_at']);
    $currentTime = time();
    $timeDiff = $currentTime - $lastUpdateTime;
    $response['esp32_online'] = ($latest['esp32_status'] === 'ONLINE' && $timeDiff < 60);

    // Calculate trends (compare avg of last 5 vs previous 5)
    if (count($rows) >= 6) {
        $recent5 = array_slice($rows, 0, 5);
        $prev5 = array_slice($rows, 5, 5);

        $recentTempAvg = array_sum(array_column($recent5, 'temperature')) / 5;
        $prevTempAvg = count($prev5) > 0 ? array_sum(array_column($prev5, 'temperature')) / count($prev5) : $recentTempAvg;
        $response['temp_trend'] = round($recentTempAvg - $prevTempAvg, 1);

        $recentHumAvg = array_sum(array_column($recent5, 'humidity')) / 5;
        $prevHumAvg = count($prev5) > 0 ? array_sum(array_column($prev5, 'humidity')) / count($prev5) : $recentHumAvg;
        $response['hum_trend'] = round($recentHumAvg - $prevHumAvg, 1);
    }

    // Calculate stand duration (how long in current state)
    $currentStatus = $latest['stand_status'];

    // Find when the status last changed
    $sqlLastChange = "SELECT created_at FROM sensor_data 
                      WHERE stand_status != '$currentStatus' 
                      ORDER BY id DESC LIMIT 1";
    $resultLastChange = mysqli_query($conn, $sqlLastChange);

    if ($resultLastChange && mysqli_num_rows($resultLastChange) > 0) {
        $lastChangeRow = mysqli_fetch_assoc($resultLastChange);
        $lastChangeTime = strtotime($lastChangeRow['created_at']);

        // Get the first record after the status change
        $sqlFirstCurrent = "SELECT created_at FROM sensor_data 
                            WHERE stand_status = '$currentStatus' 
                            AND created_at > '{$lastChangeRow['created_at']}'
                            ORDER BY id ASC LIMIT 1";
        $resultFirstCurrent = mysqli_query($conn, $sqlFirstCurrent);

        if ($resultFirstCurrent && mysqli_num_rows($resultFirstCurrent) > 0) {
            $firstCurrentRow = mysqli_fetch_assoc($resultFirstCurrent);
            $durationStart = strtotime($firstCurrentRow['created_at']);
            $durationSeconds = time() - $durationStart;

            $response['stand_duration_seconds'] = $durationSeconds;
            $response['last_change_time'] = $firstCurrentRow['created_at'];

            // Format duration
            $hours = floor($durationSeconds / 3600);
            $minutes = floor(($durationSeconds % 3600) / 60);

            if ($hours > 0) {
                $response['stand_duration_formatted'] = "{$hours}h {$minutes}m";
            } else {
                $response['stand_duration_formatted'] = "{$minutes}m";
            }
        }
    } else {
        // Status has never changed, use first record time
        $sqlFirst = "SELECT created_at FROM sensor_data ORDER BY id ASC LIMIT 1";
        $resultFirst = mysqli_query($conn, $sqlFirst);

        if ($resultFirst && mysqli_num_rows($resultFirst) > 0) {
            $firstRow = mysqli_fetch_assoc($resultFirst);
            $durationStart = strtotime($firstRow['created_at']);
            $durationSeconds = time() - $durationStart;

            $response['stand_duration_seconds'] = $durationSeconds;
            $response['last_change_time'] = $firstRow['created_at'];

            $hours = floor($durationSeconds / 3600);
            $minutes = floor(($durationSeconds % 3600) / 60);

            if ($hours > 0) {
                $response['stand_duration_formatted'] = "{$hours}h {$minutes}m";
            } else {
                $response['stand_duration_formatted'] = "{$minutes}m";
            }
        }
    }
}

// Get buzzer status
$buzzerResult = mysqli_query($conn, "SELECT buzzer_enabled FROM system_settings LIMIT 1");
if ($buzzerResult && mysqli_num_rows($buzzerResult) > 0) {
    $buzzerRow = mysqli_fetch_assoc($buzzerResult);
    $response['buzzer_muted'] = ($buzzerRow['buzzer_enabled'] == 0);
}

// Get pending servo command (from file, set by user via dashboard)
$servoFile = '../servo_status.txt';
if (file_exists($servoFile)) {
    $servoCommand = trim(file_get_contents($servoFile));
    $response['servo_command'] = ($servoCommand === 'OPEN' || $servoCommand === 'CLOSE') ? $servoCommand : 'OPEN';
} else {
    $response['servo_command'] = 'OPEN'; // Default
}

mysqli_close($conn);

echo json_encode($response);
?>