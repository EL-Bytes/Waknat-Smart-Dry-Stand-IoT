<?php
/**
 * API Endpoint: Get Tomorrow's Prediction
 * Uses historical data to predict temperature, humidity, and weather for tomorrow
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

include '../db_conn.php';

$response = [
    'predicted_temp_min' => 0,
    'predicted_temp_max' => 0,
    'predicted_temp_avg' => 0,
    'temp_confidence' => 70,
    'predicted_humidity_min' => 0,
    'predicted_humidity_max' => 0,
    'predicted_humidity_avg' => 0,
    'humidity_confidence' => 70,
    'predicted_weather' => 'Partly Cloudy',
    'weather_description' => 'Variable conditions expected',
    'weather_confidence' => 65,
    'drying_recommendation' => 'Fair',
    'recommendation_reason' => 'Conditions may be suitable for drying',
    'drying_score' => 5
];

// Get last 24 hours of data for analysis
$sql = "SELECT temperature, humidity, rain_status, created_at 
        FROM sensor_data 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY created_at DESC";
$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    $readings = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $readings[] = $row;
    }

    $count = count($readings);

    if ($count >= 5) {
        // Calculate temperature statistics
        $temps = array_column($readings, 'temperature');
        $tempMin = floatval(min($temps));
        $tempMax = floatval(max($temps));
        $tempAvg = array_sum($temps) / $count;

        // Calculate humidity statistics
        $hums = array_column($readings, 'humidity');
        $humMin = floatval(min($hums));
        $humMax = floatval(max($hums));
        $humAvg = array_sum($hums) / $count;

        // Analyze temperature trend (first half vs second half)
        $half = intval($count / 2);
        $recentTemps = array_slice($temps, 0, $half);
        $olderTemps = array_slice($temps, $half);

        $recentTempAvg = count($recentTemps) > 0 ? array_sum($recentTemps) / count($recentTemps) : $tempAvg;
        $olderTempAvg = count($olderTemps) > 0 ? array_sum($olderTemps) / count($olderTemps) : $tempAvg;
        $tempTrend = $recentTempAvg - $olderTempAvg;

        // Predict tomorrow's temperature with trend adjustment
        $predictedTempAvg = $tempAvg + ($tempTrend * 0.5);
        $predictedTempMin = $tempMin + ($tempTrend * 0.3);
        $predictedTempMax = $tempMax + ($tempTrend * 0.3);

        $response['predicted_temp_min'] = round($predictedTempMin, 1);
        $response['predicted_temp_max'] = round($predictedTempMax, 1);
        $response['predicted_temp_avg'] = round($predictedTempAvg, 1);

        // Temperature confidence based on data stability
        $tempStdDev = calculateStdDev($temps);
        $response['temp_confidence'] = max(50, min(95, 85 - ($tempStdDev * 2)));

        // Analyze humidity trend
        $recentHums = array_slice($hums, 0, $half);
        $olderHums = array_slice($hums, $half);

        $recentHumAvg = count($recentHums) > 0 ? array_sum($recentHums) / count($recentHums) : $humAvg;
        $olderHumAvg = count($olderHums) > 0 ? array_sum($olderHums) / count($olderHums) : $humAvg;
        $humTrend = $recentHumAvg - $olderHumAvg;

        // Predict tomorrow's humidity with trend adjustment
        $predictedHumAvg = $humAvg + ($humTrend * 0.5);
        $predictedHumMin = max(0, $humMin + ($humTrend * 0.3));
        $predictedHumMax = min(100, $humMax + ($humTrend * 0.3));

        $response['predicted_humidity_min'] = round($predictedHumMin);
        $response['predicted_humidity_max'] = round($predictedHumMax);
        $response['predicted_humidity_avg'] = round($predictedHumAvg);

        // Humidity confidence
        $humStdDev = calculateStdDev($hums);
        $response['humidity_confidence'] = max(50, min(95, 85 - ($humStdDev * 1.5)));

        // Weather prediction based on humidity and rain history
        $rainCount = 0;
        foreach ($readings as $r) {
            if ($r['rain_status'] != 0)
                $rainCount++;
        }
        $rainPercentage = ($rainCount / $count) * 100;

        if ($rainPercentage > 50 || $predictedHumAvg > 80) {
            $response['predicted_weather'] = 'Rainy';
            $response['weather_description'] = 'High chance of rain expected';
            $response['weather_confidence'] = round(min(90, 60 + $rainPercentage * 0.5));
        } elseif ($rainPercentage > 20 || $predictedHumAvg > 70) {
            $response['predicted_weather'] = 'Cloudy';
            $response['weather_description'] = 'Overcast with possible showers';
            $response['weather_confidence'] = round(70 + ($humAvg - 60) * 0.5);
        } elseif ($predictedHumAvg > 60) {
            $response['predicted_weather'] = 'Partly Cloudy';
            $response['weather_description'] = 'Mix of sun and clouds expected';
            $response['weather_confidence'] = 75;
        } else {
            $response['predicted_weather'] = 'Sunny';
            $response['weather_description'] = 'Clear skies and good sunshine';
            $response['weather_confidence'] = round(min(90, 80 + (60 - $predictedHumAvg)));
        }

        // Calculate drying score (1-10)
        $dryingScore = 5; // Base score

        // Temperature factor (+/- 2 points)
        if ($predictedTempAvg >= 28 && $predictedTempAvg <= 35) {
            $dryingScore += 2;
        } elseif ($predictedTempAvg >= 25 && $predictedTempAvg <= 38) {
            $dryingScore += 1;
        } elseif ($predictedTempAvg < 20 || $predictedTempAvg > 40) {
            $dryingScore -= 2;
        }

        // Humidity factor (+/- 2 points)
        if ($predictedHumAvg < 50) {
            $dryingScore += 2;
        } elseif ($predictedHumAvg < 60) {
            $dryingScore += 1;
        } elseif ($predictedHumAvg > 75) {
            $dryingScore -= 2;
        } elseif ($predictedHumAvg > 65) {
            $dryingScore -= 1;
        }

        // Weather factor (+/- 1 point)
        if ($response['predicted_weather'] === 'Sunny') {
            $dryingScore += 1;
        } elseif ($response['predicted_weather'] === 'Rainy') {
            $dryingScore -= 2;
        }

        $dryingScore = max(1, min(10, $dryingScore));
        $response['drying_score'] = $dryingScore;

        // Generate recommendation based on score
        if ($dryingScore >= 8) {
            $response['drying_recommendation'] = 'Excellent';
            $response['recommendation_reason'] = 'Perfect conditions for drying clothes outdoors';
        } elseif ($dryingScore >= 6) {
            $response['drying_recommendation'] = 'Good';
            $response['recommendation_reason'] = 'Favorable conditions for drying';
        } elseif ($dryingScore >= 4) {
            $response['drying_recommendation'] = 'Fair';
            $response['recommendation_reason'] = 'Moderate drying conditions';
        } else {
            $response['drying_recommendation'] = 'Poor';
            $response['recommendation_reason'] = 'Consider indoor drying or wait for better weather';
        }
    }
}

mysqli_close($conn);

// Helper function to calculate standard deviation
function calculateStdDev($arr)
{
    $count = count($arr);
    if ($count < 2)
        return 0;

    $mean = array_sum($arr) / $count;
    $sumSquares = 0;

    foreach ($arr as $value) {
        $sumSquares += pow($value - $mean, 2);
    }

    return sqrt($sumSquares / ($count - 1));
}

echo json_encode($response);
?>