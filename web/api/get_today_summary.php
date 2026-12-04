<?php
/**
 * API Endpoint: Get Today's Summary
 * Returns aggregated statistics for the current day
 */

// Set timezone to Malaysia
date_default_timezone_set('Asia/Kuala_Lumpur');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

include '../db_conn.php';

$response = [
    'today_readings' => 0,
    'avg_temperature' => 0,
    'avg_humidity' => 0,
    'stand_changes' => 0,
    'best_drying_time' => '10AM-2PM',
    'total_open_duration' => '0h 0m',
    'max_temp' => 0,
    'min_temp' => 0,
    'max_humidity' => 0,
    'min_humidity' => 0
];

// Get today's date range
$today = date('Y-m-d');

// Get aggregated stats for today
$sql = "SELECT 
            COUNT(*) as total_readings,
            AVG(temperature) as avg_temp,
            AVG(humidity) as avg_hum,
            MAX(temperature) as max_temp,
            MIN(temperature) as min_temp,
            MAX(humidity) as max_hum,
            MIN(humidity) as min_hum
        FROM sensor_data 
        WHERE DATE(created_at) = '$today'";

$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);

    $response['today_readings'] = intval($row['total_readings']);
    $response['avg_temperature'] = round(floatval($row['avg_temp']), 1);
    $response['avg_humidity'] = round(floatval($row['avg_hum']));
    $response['max_temp'] = round(floatval($row['max_temp']), 1);
    $response['min_temp'] = round(floatval($row['min_temp']), 1);
    $response['max_humidity'] = round(floatval($row['max_hum']));
    $response['min_humidity'] = round(floatval($row['min_hum']));
}

// Count stand status changes today
$sqlChanges = "SELECT COUNT(*) as changes FROM (
    SELECT stand_status, 
           LAG(stand_status) OVER (ORDER BY id) as prev_status
    FROM sensor_data 
    WHERE DATE(created_at) = '$today'
) t WHERE stand_status != prev_status AND prev_status IS NOT NULL";

$resultChanges = mysqli_query($conn, $sqlChanges);
if ($resultChanges && mysqli_num_rows($resultChanges) > 0) {
    $changesRow = mysqli_fetch_assoc($resultChanges);
    $response['stand_changes'] = intval($changesRow['changes']);
}

// Calculate best drying time based on temperature and humidity
$sqlHourly = "SELECT 
                HOUR(created_at) as hour,
                AVG(temperature) as avg_temp,
                AVG(humidity) as avg_hum
              FROM sensor_data 
              WHERE DATE(created_at) = '$today'
              GROUP BY HOUR(created_at)
              ORDER BY hour";

$resultHourly = mysqli_query($conn, $sqlHourly);
$bestHour = -1;
$bestScore = -999;

if ($resultHourly && mysqli_num_rows($resultHourly) > 0) {
    while ($hourRow = mysqli_fetch_assoc($resultHourly)) {
        $hour = intval($hourRow['hour']);
        $temp = floatval($hourRow['avg_temp']);
        $hum = floatval($hourRow['avg_hum']);

        // Calculate drying score (higher is better)
        // Optimal: temp 28-35, humidity < 60
        $tempScore = 0;
        if ($temp >= 28 && $temp <= 35) {
            $tempScore = 100 - abs(31.5 - $temp) * 5;
        } elseif ($temp >= 25 && $temp <= 38) {
            $tempScore = 60;
        } else {
            $tempScore = max(0, 100 - abs(30 - $temp) * 10);
        }

        $humScore = max(0, 100 - $hum);

        $totalScore = ($tempScore * 0.6) + ($humScore * 0.4);

        if ($totalScore > $bestScore) {
            $bestScore = $totalScore;
            $bestHour = $hour;
        }
    }
}

if ($bestHour >= 0) {
    // Cap bestHour to max 15 (3PM) so end time doesn't exceed 6PM
    $bestHour = min(15, max(8, $bestHour));
    $startHour = max(6, $bestHour - 1);
    $endHour = min(18, $bestHour + 2);

    $startAmPm = $startHour >= 12 ? 'PM' : 'AM';
    $endAmPm = $endHour >= 12 ? 'PM' : 'AM';

    $startHour12 = $startHour > 12 ? $startHour - 12 : ($startHour == 0 ? 12 : $startHour);
    $endHour12 = $endHour > 12 ? $endHour - 12 : ($endHour == 0 ? 12 : $endHour);

    $response['best_drying_time'] = "{$startHour12}{$startAmPm}-{$endHour12}{$endAmPm}";
} else {
    // Default if no data - realistic drying time
    $response['best_drying_time'] = '10AM-2PM';
}

// Calculate total time stand was open today
$sqlDuration = "SELECT stand_status, created_at 
                FROM sensor_data 
                WHERE DATE(created_at) = '$today'
                ORDER BY created_at ASC";

$resultDuration = mysqli_query($conn, $sqlDuration);
$totalOpenSeconds = 0;
$lastOpenTime = null;

if ($resultDuration && mysqli_num_rows($resultDuration) > 0) {
    while ($durRow = mysqli_fetch_assoc($resultDuration)) {
        $status = $durRow['stand_status'];
        $time = strtotime($durRow['created_at']);

        if ($status === 'OPEN' && $lastOpenTime === null) {
            $lastOpenTime = $time;
        } elseif ($status === 'CLOSE' && $lastOpenTime !== null) {
            $totalOpenSeconds += ($time - $lastOpenTime);
            $lastOpenTime = null;
        }
    }

    // If still open, count until now
    if ($lastOpenTime !== null) {
        $totalOpenSeconds += (time() - $lastOpenTime);
    }
}

$hours = floor($totalOpenSeconds / 3600);
$minutes = floor(($totalOpenSeconds % 3600) / 60);
$response['total_open_duration'] = "{$hours}h {$minutes}m";

mysqli_close($conn);

echo json_encode($response);
?>