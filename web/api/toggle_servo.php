<?php
header('Content-Type: application/json');

// Simple file-based persistent storage for servo status
// This simulates a database field without altering the schema
$file = '../servo_status.txt';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'] ?? '';

    if ($status === 'OPEN' || $status === 'CLOSE') {
        file_put_contents($file, $status);
        echo json_encode(['success' => true, 'status' => $status, 'message' => 'Servo status updated']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
    }
} else {
    // GET request - return current status
    $current = file_exists($file) ? file_get_contents($file) : 'CLOSE'; // Default close
    echo json_encode(['success' => true, 'status' => $current]);
}
?>