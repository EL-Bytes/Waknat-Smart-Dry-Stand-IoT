#include <DHT.h>
#include <ESP32Servo.h>
#include <WiFi.h>
#include <HTTPClient.h>

// ----------------------------
// WiFi Configuration
// ----------------------------
const char* ssid = "YOUR_WIFI_SSID";
const char* password = "YOUR_WIFI_PASSWORD";

// Server URL
const char* serverName = "http://192.168.56.1/waknat-dry-stand/save_data.php";

// ----------------------------
// Pin Definitions
// ----------------------------
#define DHTPIN 4
#define DHTTYPE DHT11
#define RAIN_PIN 34
#define SERVO_PIN 26
#define BUZZER_PIN 32   // Active buzzer

// ----------------------------
// Threshold
// ----------------------------
#define HUMIDITY_THRESHOLD 70

// ----------------------------
// Objects
// ----------------------------
DHT dht(DHTPIN, DHTTYPE);
Servo myServo;

// ----------------------------
// Stand & buzzer states
// ----------------------------
bool standClosed = false;  // false=open, true=closed
int buzzerStatus = 1;      // 1=unmuted, 0=muted (fetched from server)

// ----------------------------
// Setup
// ----------------------------
void setup() {
  Serial.begin(115200);

  // Connect to WiFi
  WiFi.begin(ssid, password);
  Serial.print("Connecting to WiFi");
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println("\nWiFi connected");
  Serial.print("ESP32 IP: ");
  Serial.println(WiFi.localIP());

  // Initialize sensors & buzzer
  dht.begin();
  pinMode(RAIN_PIN, INPUT);
  pinMode(BUZZER_PIN, OUTPUT);
  digitalWrite(BUZZER_PIN, LOW);

  // Initialize servo
  myServo.attach(SERVO_PIN);
  myServo.write(90); // Start OPEN
  delay(1000);

  Serial.println("WAKNAT Smart Cloth Drying Stand Initialized");
}

// ----------------------------
// Main loop
// ----------------------------
void loop() {
  float humidity = dht.readHumidity();
  float temperature = dht.readTemperature();  // <-- Added temperature
  int rain = digitalRead(RAIN_PIN); // LOW = rain

  if (isnan(humidity) || isnan(temperature)) {
    Serial.println("DHT read failed");
    humidity = 0;
    temperature = 0;
  }

  // ---------------------------
  // Decide Stand Action
  // ---------------------------
  if (humidity >= HUMIDITY_THRESHOLD || rain == LOW) {
    if (!standClosed) {
      myServo.write(0);  // CLOSE
      buzzClose();
      standClosed = true;
      Serial.println("Action: CLOSE stand");
    }
  } else {
    if (standClosed) {
      myServo.write(90); // OPEN
      buzzOpen();
      standClosed = false;
      Serial.println("Action: OPEN stand");
    }
  }

  // ---------------------------
  // Send Data to Server & Fetch buzzer_status
  // ---------------------------
  if (WiFi.status() == WL_CONNECTED) {
    HTTPClient http;
    http.begin(serverName);
    http.addHeader("Content-Type", "application/x-www-form-urlencoded");

    // Build POST data string with actual temperature
    String postData = "temperature=" + String(temperature);
    postData += "&humidity=" + String(humidity);
    postData += "&rain_status=" + String(rain == LOW ? 1 : 0);
    postData += "&stand_status=" + String(standClosed ? "CLOSED" : "OPEN");
    postData += "&esp32_status=ONLINE";

    int httpResponseCode = http.POST(postData);
    if (httpResponseCode > 0) {
      String response = http.getString();
      buzzerStatus = response.toInt(); // Fetch latest buzzer_enabled from server
      Serial.print("Buzzer mute status: ");
      Serial.println(buzzerStatus);
    } else {
      Serial.print("Error in HTTP POST: ");
      Serial.println(httpResponseCode);
    }

    http.end();
  }

  // ---------------------------
  // Debug output
  // ---------------------------
  Serial.print("Temperature: "); Serial.print(temperature); Serial.print("°C | ");
  Serial.print("Humidity: "); Serial.print(humidity); Serial.print("% | ");
  Serial.print("Rain: "); Serial.println(rain == LOW ? "YES" : "NO");

  delay(1000);
}

// ----------------------------
// Helper Functions
// ----------------------------

// Stand OPEN → 1.5 seconds
void buzzOpen() {
  if (!buzzerStatus) return; // Skip if muted
  digitalWrite(BUZZER_PIN, HIGH);
  delay(1500);
  digitalWrite(BUZZER_PIN, LOW);
}

// Stand CLOSE → 2 × 0.5s
void buzzClose() {
  if (!buzzerStatus) return; // Skip if muted
  for (int i = 0; i < 2; i++) {
    digitalWrite(BUZZER_PIN, HIGH);
    delay(500);
    digitalWrite(BUZZER_PIN, LOW);
    delay(300);
  }
}
