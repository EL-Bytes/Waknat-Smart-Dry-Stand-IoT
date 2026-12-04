<?php
/**
 * API Endpoint: Set Buzzer Status
 * Updates system_settings table
 */
header('Content-Type: application/json');
include '../db_conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get status (1 = Unmute/Active, 0 = Mute/Silent)
    $status = isset($_POST['status']) ? intval($_POST['status']) : 1;

    // Ensure we only use 1 or 0
    if ($status !== 1 && $status !== 0) {
        $status = 1;
    }

    // Update database
    $sql = "UPDATE system_settings SET buzzer_enabled = $status WHERE id = 1";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['success' => true, 'status' => $status, 'message' => 'Buzzer updated']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

mysqli_close($conn);
?>