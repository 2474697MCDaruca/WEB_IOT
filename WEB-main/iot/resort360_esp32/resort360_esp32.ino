// ESP32 + DHT22 + SSD1306. Copy config.example.h to config.h first.
#include <Wire.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include <DHT.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SSD1306.h>
#include "config.h"

DHT dht(DHT_PIN, DHT22);
Adafruit_SSD1306 display(128, 64, &Wire, -1);
bool oledReady = false;
unsigned long lastRead = 0, lastSend = 0;
float temperature = NAN, humidity = NAN;
String bootId, pendingPayload;
uint32_t sequenceNumber = 0;

void setup() {
  Serial.begin(115200);
  dht.begin();
  Wire.begin(21, 22);
  oledReady = display.begin(SSD1306_SWITCHCAPVCC, 0x3C);
  if (!oledReady) Serial.println("OLED not detected; uploads remain enabled.");
  bootId = String((uint32_t)(ESP.getEfuseMac() >> 32), HEX)
    + String((uint32_t)ESP.getEfuseMac(), HEX) + "-" + String(esp_random(), HEX);
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.begin("ZTE_2.4G_uM6dQk", "FSLQQrMV");
}

void loop() {
  unsigned long now = millis();
  if (now - lastRead >= 2000) {
    lastRead = now;
    temperature = dht.readTemperature();
    humidity = dht.readHumidity();
    bool valid = !isnan(temperature) && !isnan(humidity);
    if (valid) Serial.printf("Temperature: %.1f C | Humidity: %.1f%%\n", temperature, humidity);
    else Serial.println("Failed to read DHT22!");
    if (oledReady) {
      display.clearDisplay();
      display.setTextColor(SSD1306_WHITE);
      display.setTextSize(1);
      display.setCursor(5, 0);
      display.println("RESORT TEMP MONITOR");
      display.drawLine(0, 12, 127, 12, SSD1306_WHITE);
      if (!valid) {
        display.setCursor(10, 30);
        display.println("Sensor Error!");
      } else {
        display.setCursor(5, 18);
        display.println("Temperature:");
        display.setTextSize(2);
        display.setCursor(5, 28);
        display.print(temperature, 1);
        display.println(" C");
        display.setTextSize(1);
        display.setCursor(5, 52);
        display.print("Humidity: ");
        display.print(humidity, 1);
        display.print("%");
      }
      display.display();
    }
  }
  if (now - lastSend < 30000) { delay(10); return; }
  lastSend = now;
  if (WiFi.status() != WL_CONNECTED) {
    WiFi.reconnect();
    Serial.println("Wi-Fi unavailable; retrying.");
    return;
  }
  if (pendingPayload.isEmpty()) {
    if (isnan(temperature) || isnan(humidity) || temperature < -55 || temperature > 125 || humidity < 0 || humidity > 100) return;
    String sampleId = bootId + "-" + String(++sequenceNumber);
    pendingPayload = "{\"sample_id\":\"" + sampleId + "\",\"temperature\":"
      + String(temperature, 2) + ",\"humidity\":" + String(humidity, 2) + "}";
  }
  HTTPClient http;
  http.setConnectTimeout(2000);
  http.setTimeout(2000);
  if (!http.begin(RESORT_ENDPOINT)) return;
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Authorization", String("Bearer ") + RESORT_DEVICE_KEY);
  int code = http.POST(pendingPayload);
  Serial.printf("Resort360 HTTP status: %d\n", code);
  // Keep identical sample ID and values for retries after transient failures.
  if (code == 200 || code == 201 || code == 409 || code == 422) pendingPayload = "";
  if (code == 401) Serial.println("Check device key and enabled status.");
  http.end();
}
