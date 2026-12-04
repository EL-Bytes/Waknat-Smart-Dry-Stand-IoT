<?php
/**
 * Save Data Endpoint
 * Receives data from ESP32 and saves to database
 * Sends enhanced Telegram alerts on status change
 */

include "db_conn.php";

// ---------------------------
// 1. Get POST data from ESP32 or test form
// ---------------------------
$temperature = isset($_POST['temperature']) ? floatval($_POST['temperature']) : 0;
$humidity = isset($_POST['humidity']) ? floatval($_POST['humidity']) : 0;
$rain = isset($_POST['rain_status']) ? intval($_POST['rain_status']) : 0;
$status = isset($_POST['stand_status']) ? $_POST['stand_status'] : 'CLOSE';
$esp32_status = isset($_POST['esp32_status']) ? $_POST['esp32_status'] : 'ONLINE';

// Validate stand status
if ($status !== 'OPEN' && $status !== 'CLOSE') {
    $status = 'CLOSE';
}

// ---------------------------
// 2. Telegram Configuration
// ---------------------------
$telegram_token = "8154492501:AAEaRZNNmevqMVO1y7mtgAurydzi2EYRJ34";
$chat_id = "816631316";

// ---------------------------
// 3. Check Previous Status & Send Telegram Alert if Changed
// ---------------------------
$prev_query = mysqli_query($conn, "SELECT stand_status, temperature, humidity, rain_status FROM sensor_data ORDER BY id DESC LIMIT 1");

$statusChanged = false;
$previous_status = null;

if ($prev_query && mysqli_num_rows($prev_query) > 0) {
    $row = mysqli_fetch_assoc($prev_query);
    $previous_status = $row['stand_status'];

    // If no temp/humidity provided, use last known values
    if ($temperature <= 0) {
        $temperature = floatval($row['temperature']);
    }
    if ($humidity <= 0) {
        $humidity = floatval($row['humidity']);
    }

    // Check if status has changed
    if ($status != $previous_status) {
        $statusChanged = true;
    }
}

// Build weather description
$weatherStatus = ($rain == 0) ? "☀️ Sunny/Dry" : "🌧️ Rainy";

// Send Telegram alert if status changed
if ($statusChanged) {
    $timestamp = date('Y-m-d H:i:s');

    // Determine emoji and action text
    $statusEmoji = ($status === 'OPEN') ? "🟢" : "🔴";
    $actionText = ($status === 'OPEN') ? "Clothes stand is now OPEN" : "Clothes stand is now CLOSED";

    $message = "🔔 *WAKNAT ALERT*\n\n" .
        "$statusEmoji *Stand Status: $status*\n" .
        "━━━━━━━━━━━━━━━\n" .
        "📌 *Action:* $actionText\n\n" .
        "📊 *Current Conditions:*\n" .
        "🌡️ Temperature: {$temperature}°C\n" .
        "💧 Humidity: {$humidity}%\n" .
        "$weatherStatus\n\n" .
        "⏰ *Time:* $timestamp\n" .
        "━━━━━━━━━━━━━━━\n" .
        "📱 Check dashboard for details";

    // Send to Telegram
    $url = "https://api.telegram.org/bot$telegram_token/sendMessage?" .
        "chat_id=$chat_id" .
        "&text=" . urlencode($message) .
        "&parse_mode=Markdown";

    // Suppress errors to ensure data is still saved
    @file_get_contents($url);
}

// ---------------------------
// 4. Insert sensor data into database
// ---------------------------
$sql = "INSERT INTO sensor_data (temperature, humidity, rain_status, stand_status, esp32_status) 
        VALUES ('$temperature', '$humidity', '$rain', '$status', '$esp32_status')";

$insertResult = mysqli_query($conn, $sql);

// ---------------------------
// 5. Ensure system_settings has at least one row
// ---------------------------
$result = mysqli_query($conn, "SELECT buzzer_enabled FROM system_settings ORDER BY id DESC LIMIT 1");

if (!$result || mysqli_num_rows($result) == 0) {
    mysqli_query($conn, "INSERT INTO system_settings (buzzer_enabled) VALUES (1)");
    $buzzer = 1;
} else {
    $row = mysqli_fetch_assoc($result);
    $buzzer = $row['buzzer_enabled'];
}

// ---------------------------
// NEW: Auto-Buzzer Logic based on Weather
// ---------------------------

// if ($buzzer == 1) {
//     $buzzer_output = 1;
// }

// ---------------------------
// 6. Get current servo command
// ---------------------------
$servoFile = 'servo_status.txt';
$servoCommand = 'CLOSE';

if (file_exists($servoFile)) {
    $servoCommand = trim(file_get_contents($servoFile));
}

// ---------------------------
// 7. Return response for ESP32
// ---------------------------
// Format: buzzer_status,servo_command
// Example: 1,OPEN or 0,CLOSE
echo $buzzer . "," . $servoCommand;

// Close database connection
mysqli_close($conn);
?>