# Waknat Smart Dry Stand — ESP32 Automated Clothesline & Predictive Dashboard

> Weather-responsive ESP32 drying rack (DHT11, rain sensor, servo motor, buzzer) integrated with an 8-endpoint PHP/MySQL Chart.js dashboard & weather prediction.

## Project Overview
- **Author:** Muhammad Suhail Azman ([EL-Bytes](https://github.com/EL-Bytes))
- **Portfolio:** https://el-bytes.github.io/
- **Course:** ITT569 Internet of Things (+ Tinkercad Embedded Labs)
- **Year:** 2025/2026
- **Role:** IoT Firmware & Web Engineer (Team of 4)
- **Tech Stack:** ESP32 C++ (.ino: DHT, ESP32Servo, WiFi, HTTPClient), PHP, MySQL, JavaScript (Chart.js), HTML5, CSS3, Tinkercad

## Hardware & Software Features

- **Autonomous Weather Protection:** ESP32 reads DHT11 temperature/humidity and rain sensor state (`RAIN_PIN 34`); retracts laundry rack via `ESP32Servo` (`SERVO_PIN 26`) with buzzer alerts (`BUZZER_PIN 32`) whenever rain is detected or humidity >= 70%.
- **8-Endpoint PHP/MySQL API:** Ingests live sensor telemetry (`save_data.php`) and powers Chart.js trends, daily summaries, remote servo/buzzer controls, and next-day drying predictions.
- **Setup:** Import `database/smart_dry_iot.sql` into MySQL, update `web/db_conn.php`, and set your Wi-Fi credentials & server IP in `firmware/Waknat-Smart-Cloth-Stand.ino`.

## Repository Structure

- `firmware/` — Sanitized ESP32 Arduino C++ sketch (`Waknat-Smart-Cloth-Stand.ino`).
- `web/` — Complete PHP/MySQL/Chart.js monitoring dashboard and 8 REST API endpoints.
- `database/` — MySQL schema (`smart_dry_iot.sql`).
- `diagrams/` — System flowchart (`.drawio`).

## Screenshots

### Waknat Smart Dry Dashboard — Live Telemetry & Chart.js Trends
![Waknat Smart Dry Dashboard — Live Telemetry & Chart.js Trends](screenshots/waknat_dashboard.png)

### IoT Sensor Acquisition, Weather Logic & MySQL Flowchart
![IoT Sensor Acquisition, Weather Logic & MySQL Flowchart](screenshots/waknat_flowchart.png)

### ITT569 Tinkercad Embedded Circuit Prototyping
![ITT569 Tinkercad Embedded Circuit Prototyping](screenshots/waknat_tinkercad.png)

---
*Part of the engineering portfolio of Muhammad Suhail Azman — UiTM Arau (Netcentric Computing) & Politeknik Mersing (AKJ).* 
