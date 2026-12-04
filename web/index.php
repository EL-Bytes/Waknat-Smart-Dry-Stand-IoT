<?php
// Include database connection
include "db_conn.php";

// ---------------------------
// Handle buzzer toggle from button (moved from dashboard.php)
// ---------------------------
if (isset($_POST['toggle_buzzer'])) {
    $result = mysqli_query($conn, "SELECT buzzer_enabled FROM system_settings LIMIT 1");
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $current = $row['buzzer_enabled'];
        $new = ($current == 1) ? 0 : 1;
        mysqli_query($conn, "UPDATE system_settings SET buzzer_enabled = $new WHERE id = 1");
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Waknat Smart Dry Stand - IoT Clothes Drying Monitoring Dashboard">
    <title>Waknat Smart Cloth Stand | Dashboard</title>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>👕</text></svg>">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <!-- ========================================
         Top Navigation Bar
         ======================================== -->
    <nav class="top-nav">
        <div class="nav-container">
            <!-- Logo -->
            <a href="index.php" class="nav-brand">
                <div class="nav-logo">
                    <i class="fa-solid fa-shirt"></i>
                </div>
                <div class="nav-title">Waknat <span>Smart Cloth Stand</span></div>
            </a>

            <!-- Navigation Links (Desktop) -->
            <div class="nav-links">
                <a href="index.php" class="nav-link active">
                    <i class="fa-solid fa-gauge-high"></i>
                    <span>Dashboard</span>
                </a>
                <a href="#insight-section" class="nav-link">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span>Smart Insight</span>
                </a>
            </div>

            <!-- Right Side -->
            <div class="nav-right">
                <!-- ESP32 Status -->
                <div class="esp32-badge" id="esp32Badge">
                    <span class="status-dot"></span>
                    <span>ESP32 Online</span>
                </div>

                <!-- Mobile Menu Button -->
                <button class="mobile-menu-btn" id="mobileMenuBtn">
                    <i class="fa-solid fa-bars"></i>
                </button>
            </div>
        </div>
    </nav>

    <!-- Mobile Navigation Overlay -->
    <div class="mobile-nav-overlay" id="mobileNavOverlay">
        <div class="mobile-nav-menu">
            <a href="index.php" class="mobile-nav-link active">
                <i class="fa-solid fa-gauge-high"></i>
                <span>Dashboard</span>
            </a>
            <a href="#insight-section" class="mobile-nav-link" onclick="closeMobileMenu()">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
                <span>Smart Insight</span>
            </a>
            <hr style="border: none; border-top: 1px solid #E2E8F0; margin: 1rem 0;">
            <div style="padding: 1rem; background: #F8FAFC; border-radius: 10px;">
                <div style="font-size: 0.75rem; color: #64748B; margin-bottom: 0.5rem;">CONTROLS</div>
                <div style="display: flex; gap: 0.5rem; margin-bottom: 0.75rem;">
                    <button class="servo-btn active" id="mobileServoOpen" onclick="toggleServo('OPEN')"
                        style="flex:1; padding: 0.75rem; border-radius: 8px; border: none; background: #51CF66; color: white; font-weight: 600; cursor: pointer;">
                        <i class="fa-solid fa-door-open"></i> Open
                    </button>
                    <button class="servo-btn" id="mobileServoClose" onclick="toggleServo('CLOSE')"
                        style="flex:1; padding: 0.75rem; border-radius: 8px; border: none; background: #E2E8F0; color: #64748B; font-weight: 600; cursor: pointer;">
                        <i class="fa-solid fa-door-closed"></i> Close
                    </button>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <button class="buzzer-btn active" id="mobileBuzzerOn" onclick="setBuzzer(1)"
                        style="flex:1; padding: 0.75rem; border-radius: 8px; border: none; background: #F7941D; color: white; font-weight: 600; cursor: pointer;">
                        <i class="fa-solid fa-volume-high"></i> Sound On
                    </button>
                    <button class="buzzer-btn" id="mobileBuzzerOff" onclick="setBuzzer(0)"
                        style="flex:1; padding: 0.75rem; border-radius: 8px; border: none; background: #E2E8F0; color: #64748B; font-weight: 600; cursor: pointer;">
                        <i class="fa-solid fa-volume-xmark"></i> Mute
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================
         Main Content
         ======================================== -->
    <main class="main-container">
        <!-- Page Header -->
        <header class="page-header">
            <h1 class="page-title">Drying Monitor Dashboard</h1>
            <p class="page-subtitle">
                <span class="live-dot"></span>
                <span id="lastUpdate"> Live • Updated just now</span>
            </p>
        </header>

        <!-- ========================================
             Today's Summary Bar
             ======================================== -->
        <div class="card summary-card slide-up">
            <div class="summary-grid">
                <div class="summary-item">
                    <div class="summary-icon">
                        <i class="fa-solid fa-calendar-day"></i>
                    </div>
                    <div class="summary-label">Today's Readings</div>
                    <div class="summary-value" id="todayReadings">--</div>
                </div>
                <div class="summary-item">
                    <div class="summary-icon">
                        <i class="fa-solid fa-temperature-half"></i>
                    </div>
                    <div class="summary-label">Avg Temperature</div>
                    <div class="summary-value" id="avgTemp">--°C</div>
                </div>
                <div class="summary-item">
                    <div class="summary-icon">
                        <i class="fa-solid fa-droplet"></i>
                    </div>
                    <div class="summary-label">Avg Humidity</div>
                    <div class="summary-value" id="avgHumidity">--%</div>
                </div>
                <div class="summary-item">
                    <div class="summary-icon">
                        <i class="fa-solid fa-toggle-on"></i>
                    </div>
                    <div class="summary-label">Stand Changes</div>
                    <div class="summary-value" id="standChanges">--</div>
                </div>
                <div class="summary-item">
                    <div class="summary-icon">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div class="summary-label">Best Drying Time</div>
                    <div class="summary-value" id="bestDryingTime">--</div>
                </div>
            </div>
        </div>

        <!-- ========================================
             Control Cards Section (Stand & Alert)
             ======================================== -->
        <section class="control-cards-grid">
            <!-- Stand Control Card -->
            <div class="control-card stand-control fade-in">
                <div class="control-card-header">
                    <div class="control-icon">
                        <i class="fa-solid fa-shirt"></i>
                    </div>
                    <div class="control-info">
                        <span class="control-title">Stand Control</span>
                        <span class="control-subtitle" id="standControlStatus">Manage clothes stand</span>
                    </div>
                </div>
                <div class="control-buttons">
                    <button class="control-btn open active" id="mainServoOpen" onclick="toggleServo('OPEN')">
                        <i class="fa-solid fa-door-open"></i>
                        <span>Open</span>
                    </button>
                    <button class="control-btn close" id="mainServoClose" onclick="toggleServo('CLOSE')">
                        <i class="fa-solid fa-door-closed"></i>
                        <span>Close</span>
                    </button>
                    <button class="control-btn auto" id="mainServoAuto" onclick="toggleServo('AUTO')">
                        <i class="fa-solid fa-robot"></i>
                        <span>Auto</span>
                    </button>
                </div>
            </div>

            <!-- Spacer for Humidity alignment -->
            <div class="control-spacer"></div>

            <!-- Buzzer Control Card -->
            <div class="control-card alert-control fade-in">
                <div class="control-card-header">
                    <div class="control-icon">
                        <i class="fa-solid fa-volume-high"></i>
                    </div>
                    <div class="control-info">
                        <span class="control-title">Buzzer Control</span>
                        <span class="control-subtitle" id="alertControlStatus">Buzzer sound settings</span>
                    </div>
                </div>
                <div class="control-buttons">
                    <button class="control-btn alert-on active" id="mainBuzzerOn" onclick="setBuzzer(1)">
                        <i class="fa-solid fa-volume-high"></i>
                        <span>On</span>
                    </button>
                    <button class="control-btn mute" id="mainBuzzerOff" onclick="setBuzzer(0)">
                        <i class="fa-solid fa-volume-xmark"></i>
                        <span>Mute</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- ========================================
             Main Stats Row (Temperature, Humidity, Weather)
             ======================================== -->
        <section class="stats-grid">
            <!-- Temperature Card -->
            <div class="card stat-card temp-card fade-in">
                <div class="card-bg-icon">
                    <i class="fa-solid fa-temperature-high"></i>
                </div>
                <div class="card-header">
                    <span class="card-title">
                        <i class="fa-solid fa-fire-flame-curved"></i>
                        Temperature
                    </span>
                    <span class="stat-trend" id="tempTrend">
                        <i class="fa-solid fa-minus"></i>
                        Stable
                    </span>
                </div>
                <div class="stat-value" id="tempValue">--<span class="stat-unit">°C</span></div>
                <div class="stat-progress">
                    <div class="progress-label">
                        <span>Drying Potential</span>
                        <span id="tempPotential">0%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" id="tempProgress" style="width: 0%"></div>
                    </div>
                </div>
            </div>

            <!-- Humidity Card -->
            <div class="card stat-card humidity-card fade-in">
                <div class="card-bg-icon">
                    <i class="fa-solid fa-droplet"></i>
                </div>
                <div class="card-header">
                    <span class="card-title">
                        <i class="fa-solid fa-wind"></i>
                        Humidity
                    </span>
                    <span class="stat-trend" id="humTrend">
                        <i class="fa-solid fa-minus"></i>
                        Stable
                    </span>
                </div>
                <div class="stat-value" id="humValue">--<span class="stat-unit">%</span></div>
                <div class="stat-progress">
                    <div class="progress-label">
                        <span>Air Moisture</span>
                        <span id="humLevel">0%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" id="humProgress"
                            style="width: 0%; background: linear-gradient(90deg, #22D3EE, #4DABF7);"></div>-->
                    </div>
                </div>
            </div>

            <!-- Weather Card -->
            <div class="card stat-card weather-card fade-in">
                <div class="card-bg-icon">
                    <i class="fa-solid fa-cloud-sun"></i>
                </div>
                <div class="card-header">
                    <span class="card-title">
                        <i class="fa-solid fa-cloud"></i>
                        Weather Status
                    </span>
                </div>
                <div class="stat-value" id="weatherStatus">
                    <i class="fa-solid fa-sun" style="margin-right: 0.5rem;"></i>
                    Sunny
                </div>
                <p style="color: var(--text-secondary); font-size: 0.85rem; margin-top: 0.5rem;" id="weatherDesc">
                    Great conditions for drying clothes
                </p>
            </div>
        </section>

        <!-- ========================================
             Status Cards Row (Stand, Alert, Duration, Tip)
             ======================================== -->
        <section class="status-grid status-grid-2col">

            <!-- Duration -->
            <div class="card status-card fade-in">
                <div class="status-icon duration">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
                <div class="status-info">
                    <div class="status-label">Current Duration</div>
                    <div class="status-value" id="durationValue">0h 0m</div>
                    <div class="status-subtext" id="durationSubtext">Since last change</div>
                </div>
            </div>

            <!-- Quick Tip -->
            <div class="card status-card fade-in">
                <div class="status-icon tip">
                    <i class="fa-solid fa-lightbulb"></i>
                </div>
                <div class="status-info">
                    <div class="status-label">Quick Tip</div>
                    <div class="status-value" style="font-size: 0.95rem; font-weight: 500; color: var(--text-primary);"
                        id="quickTip">Loading...</div>
                </div>
            </div>
        </section>

        <!-- ========================================
             Charts Row
             ======================================== -->
        <section class="charts-grid">
            <!-- Temperature Chart -->
            <div class="card chart-card fade-in">
                <div class="chart-header">
                    <h3 class="chart-title">
                        <i class="fa-solid fa-chart-area"></i>
                        Temperature Trends
                    </h3>
                    <div class="time-filters">
                        <button class="time-filter-btn" data-period="1h" data-chart="temp">1H</button>
                        <button class="time-filter-btn" data-period="6h" data-chart="temp">6H</button>
                        <button class="time-filter-btn active" data-period="24h" data-chart="temp">24H</button>
                    </div>
                </div>
                <div class="chart-area">
                    <canvas id="tempChart"></canvas>
                </div>
            </div>

            <!-- Humidity Chart -->
            <!-- Humidity Chart -->
            <div class="card chart-card fade-in">
                <div class="chart-header">
                    <h3 class="chart-title">
                        <i class="fa-solid fa-chart-area"></i>
                        Humidity Trends
                    </h3>
                    <div class="time-filters">
                        <button class="time-filter-btn" data-period="1h" data-chart="hum">1H</button>
                        <button class="time-filter-btn" data-period="6h" data-chart="hum">6H</button>
                        <button class="time-filter-btn active" data-period="24h" data-chart="hum">24H</button>
                    </div>
                </div>
                <div class="chart-area">
                    <canvas id="humChart"></canvas>
                </div>
            </div>
        </section>
        <!-- ========================================
             Smart Drying Insight Section
             ======================================== -->
        <section id="insight-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    Smart Drying Insight
                </h2>
                <span class="section-badge">Tomorrow's Forecast</span>
            </div>

            <div class="insight-grid">
                <!-- Predicted Temperature -->
                <div class="card insight-card fade-in">
                    <div class="insight-icon">
                        <i class="fa-solid fa-temperature-arrow-up"></i>
                    </div>
                    <div class="insight-label">Expected Temperature</div>
                    <div class="insight-value" id="predTemp">--°C</div>
                    <div class="insight-range" id="predTempRange">Range: --°C to --°C</div>
                    <div class="insight-confidence">
                        <i class="fa-solid fa-chart-pie"></i>
                        <span id="predTempConf">--% confidence</span>
                    </div>
                </div>

                <!-- Predicted Humidity -->
                <div class="card insight-card fade-in">
                    <div class="insight-icon">
                        <i class="fa-solid fa-water"></i>
                    </div>
                    <div class="insight-label">Expected Humidity</div>
                    <div class="insight-value" id="predHum">--%</div>
                    <div class="insight-range" id="predHumRange">Range: --% to --%</div>
                    <div class="insight-confidence">
                        <i class="fa-solid fa-chart-pie"></i>
                        <span id="predHumConf">--% confidence</span>
                    </div>
                </div>

                <!-- Predicted Weather -->
                <div class="card insight-card fade-in">
                    <div class="insight-icon">
                        <i class="fa-solid fa-cloud-sun"></i>
                    </div>
                    <div class="insight-label">Weather Outlook</div>
                    <div class="insight-value" id="predWeather">--</div>
                    <div class="insight-range" id="predWeatherDesc">Loading prediction...</div>
                    <div class="insight-confidence">
                        <i class="fa-solid fa-chart-pie"></i>
                        <span id="predWeatherConf">--% confidence</span>
                    </div>
                </div>

                <!-- Drying Recommendation -->
                <div class="card insight-card fade-in">
                    <div class="insight-icon">
                        <i class="fa-solid fa-shirt"></i>
                    </div>
                    <div class="insight-label">Drying Recommendation</div>
                    <div class="insight-value" id="predRecommend" style="font-size: 1.1rem;">--</div>
                    <div class="insight-range" id="predRecommendDesc">Based on predicted conditions</div>
                    <div class="insight-confidence">
                        <i class="fa-solid fa-star"></i>
                        <span id="predDryingScore">-- Drying Score</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================
             Sensor History Table
             ======================================== -->
        <section>
            <div class="card table-card fade-in">
                <div class="table-header">
                    <h3 class="table-title">
                        <i class="fa-solid fa-table-list"></i>
                        Sensor History
                    </h3>
                    <div class="table-controls">
                        <div class="search-input">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" id="tableSearch" placeholder="Search records...">
                        </div>
                        <button class="refresh-btn" id="refreshBtn">
                            <i class="fa-solid fa-rotate"></i>
                            Refresh
                        </button>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th><i class="fa-solid fa-hashtag"></i> ID</th>
                                <th><i class="fa-solid fa-thermometer-half"></i> Temp</th>
                                <th><i class="fa-solid fa-droplet"></i> Humidity</th>
                                <th><i class="fa-solid fa-cloud-rain"></i> Weather</th>
                                <th><i class="fa-solid fa-toggle-on"></i> Stand</th>
                                <th><i class="fa-solid fa-calendar"></i> Timestamp</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <tr>
                                <td colspan="6" class="loading-row">
                                    <i class="fa-solid fa-spinner fa-spin"></i>
                                    Loading sensor data...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <span class="pagination-info" id="paginationInfo">Showing 0 to 0 of 0 entries</span>
                    <div class="pagination-controls" id="paginationControls">
                        <button class="page-btn" data-page="prev" disabled>
                            <i class="fa-solid fa-chevron-left"></i> Prev
                        </button>
                        <button class="page-btn active" data-page="1">1</button>
                        <button class="page-btn" data-page="next" disabled>
                            Next <i class="fa-solid fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="main-footer">
            <p>
                <i class="fa-solid fa-shirt"></i>
                Waknat Smart Dry Cloth Stand IoT © 2026 | Smart Clothes Drying Solution
            </p>
        </footer>
    </main>

    <!-- Custom JavaScript -->
    <script src="assets/js/dashboard.js"></script>
</body>

</html>
