<?php
/**
 * API Endpoint: ESP32 Status
 * Returns current commands for ESP32 to read
 * ESP32 can poll this endpoint to get servo and buzzer status
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

include '../db_conn.php';

$response = [
    'servo_command' => 'CLOSE',
    'buzzer_enabled' => 1,
    'timestamp' => date('Y-m-d H:i:s')
];

// Get servo status from file
$servoFile = '../servo_status.txt';
if (file_exists($servoFile)) {
    $servoStatus = trim(file_get_contents($servoFile));
    if ($servoStatus === 'OPEN' || $servoStatus === 'CLOSE') {
        $response['servo_command'] = $servoStatus;
    }
}

// Get buzzer status from database
$result = mysqli_query($conn, "SELECT buzzer_enabled FROM system_settings LIMIT 1");
if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    $response['buzzer_enabled'] = intval($row['buzzer_enabled']);
}

mysqli_close($conn);

echo json_encode($response);
?>