<?php
/**
 * API Endpoint: Get Sensor Data
 * Returns sensor readings with optional pagination
 */

// Set timezone to Malaysia
date_default_timezone_set('Asia/Kuala_Lumpur');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

include '../db_conn.php';

// Get pagination parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = isset($_GET['per_page']) ? min(100, max(10, intval($_GET['per_page']))) : 50;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 0;

$response = [
    'data' => [],
    'total' => 0,
    'page' => $page,
    'per_page' => $perPage
];

// Count total records
$countResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM sensor_data");
if ($countResult) {
    $countRow = mysqli_fetch_assoc($countResult);
    $response['total'] = intval($countRow['total']);
}

// Fetch data
$hours = isset($_GET['hours']) ? intval($_GET['hours']) : 0;
$today = isset($_GET['today']) ? true : false;

if ($today) {
    // Fetch today's data (from 00:00 to now)
    $todayDate = date('Y-m-d');
    $sql = "SELECT * FROM sensor_data WHERE DATE(created_at) = '$todayDate' ORDER BY id DESC";
} elseif ($hours > 0) {
    // Fetch last X hours of data (rolling window)
    $sql = "SELECT * FROM sensor_data WHERE created_at >= DATE_SUB(NOW(), INTERVAL $hours HOUR) ORDER BY id DESC";
} elseif ($limit > 0) {
    // Simple limit (for charts)
    $sql = "SELECT * FROM sensor_data ORDER BY id DESC LIMIT $limit";
} else {
    // Paginated (for table)
    $offset = ($page - 1) * $perPage;
    $sql = "SELECT * FROM sensor_data ORDER BY id DESC LIMIT $perPage OFFSET $offset";
}

$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $response['data'][] = [
            'id' => intval($row['id']),
            'temperature' => floatval($row['temperature']),
            'humidity' => floatval($row['humidity']),
            'rain_status' => intval($row['rain_status']),
            'stand_status' => $row['stand_status'],
            'esp32_status' => $row['esp32_status'],
            'created_at' => $row['created_at']
        ];
    }
}

mysqli_close($conn);

echo json_encode($response);
?>