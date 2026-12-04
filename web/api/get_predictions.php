<?php
/**
 * API Endpoint: Get Predictions
 * Analyzes historical data to predict trends
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

include '../db_conn.php';

$response = [
    'temp_trend_text' => 'Stable',
    'temp_prediction' => 'Temperature is expected to remain stable.',
    'temp_confidence' => 75,
    'hum_trend_text' => 'Stable',
    'hum_prediction' => 'Humidity levels are expected to remain stable.',
    'hum_confidence' => 75,
    'rain_probability' => 0,
    'rain_prediction' => 'No rain expected based on current conditions.',
    'rain_confidence' => 70
];

// Get recent readings for analysis
$sql = "SELECT temperature, humidity, rain_status, created_at FROM sensor_data ORDER BY id DESC LIMIT 50";
$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    $readings = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $readings[] = $row;
    }

    if (count($readings) >= 10) {
        // Analyze temperature trend
        $recentTemp = array_slice($readings, 0, 10);
        $olderTemp = array_slice($readings, 10, 10);

        $recentTempAvg = array_sum(array_column($recentTemp, 'temperature')) / count($recentTemp);

        if (count($olderTemp) > 0) {
            $olderTempAvg = array_sum(array_column($olderTemp, 'temperature')) / count($olderTemp);
            $tempDiff = $recentTempAvg - $olderTempAvg;

            if ($tempDiff > 1) {
                $response['temp_trend_text'] = 'Rising ↑';
                $response['temp_prediction'] = sprintf('Temperature is increasing. Current avg: %.1f°C (up %.1f°C from earlier readings).', $recentTempAvg, $tempDiff);
                $response['temp_confidence'] = min(95, 70 + abs($tempDiff) * 5);
            } elseif ($tempDiff < -1) {
                $response['temp_trend_text'] = 'Falling ↓';
                $response['temp_prediction'] = sprintf('Temperature is decreasing. Current avg: %.1f°C (down %.1f°C from earlier readings).', $recentTempAvg, abs($tempDiff));
                $response['temp_confidence'] = min(95, 70 + abs($tempDiff) * 5);
            } else {
                $response['temp_trend_text'] = 'Stable →';
                $response['temp_prediction'] = sprintf('Temperature is stable around %.1f°C.', $recentTempAvg);
                $response['temp_confidence'] = 85;
            }
        }

        // Analyze humidity trend
        $recentHum = array_slice($readings, 0, 10);
        $olderHum = array_slice($readings, 10, 10);

        $recentHumAvg = array_sum(array_column($recentHum, 'humidity')) / count($recentHum);

        if (count($olderHum) > 0) {
            $olderHumAvg = array_sum(array_column($olderHum, 'humidity')) / count($olderHum);
            $humDiff = $recentHumAvg - $olderHumAvg;

            if ($humDiff > 3) {
                $response['hum_trend_text'] = 'Rising ↑';
                $response['hum_prediction'] = sprintf('Humidity is increasing. Current avg: %.0f%% (up %.0f%% from earlier readings).', $recentHumAvg, $humDiff);
                $response['hum_confidence'] = min(95, 70 + abs($humDiff) * 3);
            } elseif ($humDiff < -3) {
                $response['hum_trend_text'] = 'Falling ↓';
                $response['hum_prediction'] = sprintf('Humidity is decreasing. Current avg: %.0f%% (down %.0f%% from earlier).', $recentHumAvg, abs($humDiff));
                $response['hum_confidence'] = min(95, 70 + abs($humDiff) * 3);
            } else {
                $response['hum_trend_text'] = 'Stable →';
                $response['hum_prediction'] = sprintf('Humidity is stable around %.0f%%.', $recentHumAvg);
                $response['hum_confidence'] = 85;
            }
        }

        // Analyze rain probability
        // Based on humidity levels and recent rain status
        $recentRainCount = 0;
        $recentHumHigh = 0;
        $recent10 = array_slice($readings, 0, 10);

        foreach ($recent10 as $r) {
            if ($r['rain_status'] != 0)
                $recentRainCount++;
            if ($r['humidity'] > 70)
                $recentHumHigh++;
        }

        $currentHumidity = floatval($readings[0]['humidity']);

        // Calculate rain probability
        $rainProb = 0;
        if ($currentHumidity > 80) {
            $rainProb = 60 + ($currentHumidity - 80) * 2;
        } elseif ($currentHumidity > 70) {
            $rainProb = 30 + ($currentHumidity - 70);
        } elseif ($currentHumidity > 60) {
            $rainProb = 10 + ($currentHumidity - 60);
        } else {
            $rainProb = max(0, $currentHumidity / 6);
        }

        // Adjust based on recent rain history
        $rainProb += $recentRainCount * 5;
        $rainProb = min(95, max(5, $rainProb));

        $response['rain_probability'] = round($rainProb);

        if ($rainProb > 70) {
            $response['rain_prediction'] = 'High chance of rain. Consider retracting the stand.';
            $response['rain_confidence'] = 85;
        } elseif ($rainProb > 40) {
            $response['rain_prediction'] = 'Moderate chance of rain. Monitor conditions closely.';
            $response['rain_confidence'] = 75;
        } else {
            $response['rain_prediction'] = 'Low chance of rain. Conditions look favorable for drying.';
            $response['rain_confidence'] = 80;
        }
    }
}

mysqli_close($conn);

echo json_encode($response);
?>