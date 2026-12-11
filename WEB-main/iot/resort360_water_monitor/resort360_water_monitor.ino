#include <Arduino.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include <NetworkClientSecure.h>
#include <time.h>
#include <freertos/FreeRTOS.h>
#include <freertos/task.h>
#include <freertos/queue.h>
#include "config.h"

enum State : uint8_t {
  NORMAL = 0,
  STATE_RISING = 1,
  HIGH_LEVEL = 2
};

struct WaterSample { int raw; uint8_t state; };
QueueHandle_t uploadQueue;

// HTTP runs in a separate task so network outages never pause the local alarm.
void uploadTask(void*) {
  const char* states[] = {"normal", "rising", "high"};
  String bootId = String((uint32_t)(ESP.getEfuseMac() >> 32), HEX)
    + String((uint32_t)ESP.getEfuseMac(), HEX) + "-" + String(esp_random(), HEX);
  uint32_t sequence = 0;
  String pending;
  bool wasConnected = false;
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  configTime(0, 0, "pool.ntp.org", "time.google.com");
  for (;;) {
    if (WiFi.status() == WL_CONNECTED) {
      if (!wasConnected) {
        Serial.printf("Water Wi-Fi connected: IP %s, RSSI %d dBm\n",
          WiFi.localIP().toString().c_str(), WiFi.RSSI());
        wasConnected = true;
      }
      WaterSample sample;
      if (pending.isEmpty() && xQueueReceive(uploadQueue, &sample, 0) == pdTRUE) {
        pending = "{\"sample_id\":\"" + bootId + "-" + String(++sequence)
          + "\",\"water_level\":\"" + states[sample.state]
          + "\",\"raw_value\":" + String(sample.raw) + "}";
      }
      if (!pending.isEmpty()) {
        if (time(nullptr) < 1700000000) {
          Serial.println("Waiting for network time before HTTPS upload.");
          vTaskDelay(pdMS_TO_TICKS(6000));
          continue;
        }
        NetworkClientSecure client;
        client.useBuiltinCACertBundle();
        HTTPClient http;
        http.setConnectTimeout(10000);
        http.setTimeout(10000);
        if (http.begin(client, RESORT_ENDPOINT)) {
          http.addHeader("Content-Type", "application/json");
          http.addHeader("Authorization", String("Bearer ") + RESORT_DEVICE_KEY);
          int code = http.POST(pending);
          Serial.printf("Water upload HTTP: %d\n", code);
          if (code < 0) Serial.printf("Water upload error: %s\n", HTTPClient::errorToString(code).c_str());
          if (code > 0 && code != 200 && code != 201) Serial.println(http.getString());
          if (code == 200 || code == 201 || code == 409 || code == 422) pending = "";
          if (code == 401) Serial.println("Check water device key / active status.");
          http.end();
        }
      }
    } else {
      if (wasConnected) Serial.println("Water Wi-Fi disconnected; reconnecting.");
      wasConnected = false;
      Serial.println("Water upload: waiting for Wi-Fi.");
      WiFi.reconnect();
    }
    vTaskDelay(pdMS_TO_TICKS(6000));
  }
}

/*
  Resort360 - Water Level Monitoring System
  Board: ESP32 Dev Module
  Sensor: 1 Analog Water Level Sensor

  NORMAL -> RISING -> HIGH
*/

// Pin Configuration
const uint8_t PIN_SENSOR     = 34;
const uint8_t PIN_SENSOR_PWR = 4;
const uint8_t PIN_RED        = 26;
const uint8_t PIN_GREEN      = 25;
const uint8_t PIN_BUZZER     = 27;
const uint8_t PIN_MUTE       = 0;

// 0 = Active Buzzer
// 1 = Passive Buzzer
#define PASSIVE_BUZZER 0

// Water Level Thresholds
// Adjust based on actual sensor readings
const int RISING_AT = 500;
const int HIGH_AT   = 1000;

// Timing Configuration
const uint32_t SAMPLE_MS = 300;
const uint8_t CONFIRM = 3;
const uint32_t CLEAR_MS = 2000;
const uint32_t MUTE_MS = 60000;

// Water Level States


const char* NAMES[] = {
  "NORMAL",
  "RISING",
  "HIGH"
};

State current = NORMAL;
State candidate = NORMAL;

uint8_t confirmCount = 0;

uint32_t lowerSince = 0;
uint32_t lastSample = 0;

bool lowering = false;
bool muted = false;

uint32_t mutedUntil = 0;

int lastRaw = 0;

// Read Water Sensor
int readSensor() {
  digitalWrite(PIN_SENSOR_PWR, HIGH);
  delay(20);

  long sum = 0;

  for (int i = 0; i < 16; i++) {
    sum += analogRead(PIN_SENSOR);
    delayMicroseconds(500);
  }

  digitalWrite(PIN_SENSOR_PWR, LOW);

  return sum / 16;
}

// Determine Water Level
State classify(int value) {
  if (value >= HIGH_AT) {
    return HIGH_LEVEL;
  }

  if (value >= RISING_AT) {
    return STATE_RISING;
  }

  return NORMAL;
}

// Control Buzzer
void buzz(bool on) {
#if PASSIVE_BUZZER
  if (on) {
    tone(PIN_BUZZER, 2000);
  } else {
    noTone(PIN_BUZZER);
  }
#else
  digitalWrite(PIN_BUZZER, on ? HIGH : LOW);
#endif
}

// Update Water Level State
void updateState(int value) {
  State detected = classify(value);
  uint32_t now = millis();

  if (detected == current) {
    candidate = current;
    confirmCount = 0;
    lowering = false;
    return;
  }

  // Reset confirmation when detected level changes
  if (detected != candidate) {
    candidate = detected;
    confirmCount = 0;
    lowering = false;
  }

  // Increasing Water Level
  if (detected > current) {
    lowering = false;

    confirmCount++;

    if (confirmCount >= CONFIRM) {
      current = detected;
      confirmCount = 0;
      muted = false;

      Serial.printf(
        ">>> STATE CHANGED: %s\n",
        NAMES[current]
      );
    }
  }

  // Decreasing Water Level
  else if (detected < current) {
    confirmCount = 0;

    if (!lowering) {
      lowering = true;
      lowerSince = now;
    }

    if (now - lowerSince >= CLEAR_MS) {
      current = detected;
      lowering = false;

      if (current == NORMAL) {
        muted = false;
      }

      Serial.printf(
        ">>> STATE CHANGED: %s\n",
        NAMES[current]
      );
    }
  }
}

// Control LED Indicators and Buzzer
void updateOutputs() {
  uint32_t now = millis();

  // Automatically end mute
  if (muted &&
      (int32_t)(now - mutedUntil) >= 0) {

    muted = false;
    Serial.println("Buzzer unmuted");
  }

  bool buzzerOn = false;

  switch (current) {

    case NORMAL:

      digitalWrite(PIN_GREEN, HIGH);
      digitalWrite(PIN_RED, LOW);

      buzzerOn = false;
      break;

    case STATE_RISING:

      digitalWrite(PIN_GREEN, HIGH);
      digitalWrite(PIN_RED, LOW);

      // Short beep every 3 seconds
      buzzerOn = (now % 3000UL) < 150UL;
      break;

    case HIGH_LEVEL:

      digitalWrite(PIN_GREEN, LOW);
      digitalWrite(PIN_RED, HIGH);

      // Continuous alarm
      buzzerOn = true;
      break;
  }

  if (muted) {
    buzzerOn = false;
  }

  buzz(buzzerOn);
}

// Handle Mute Button
void handleMute() {
  static bool lastReading = HIGH;
  static bool stableReading = HIGH;
  static uint32_t changedAt = 0;

  bool reading = digitalRead(PIN_MUTE);

  if (reading != lastReading) {
    changedAt = millis();
    lastReading = reading;
  }

  if (millis() - changedAt >= 30) {
    if (reading != stableReading) {
      stableReading = reading;

      if (stableReading == LOW &&
          current != NORMAL) {

        muted = true;
        mutedUntil = millis() + MUTE_MS;

        Serial.println(
          "Buzzer muted for 60 seconds"
        );
      }
    }
  }
}

// Setup
void setup() {
  Serial.begin(115200);
  uploadQueue = xQueueCreate(1, sizeof(WaterSample));
  if (!uploadQueue || xTaskCreate(uploadTask, "water-upload", 8192, nullptr, 1, nullptr) != pdPASS) {
    uploadQueue = nullptr;
    Serial.println("Upload task unavailable; local alarm remains active.");
  }

  pinMode(PIN_SENSOR, INPUT);
  pinMode(PIN_SENSOR_PWR, OUTPUT);
  pinMode(PIN_RED, OUTPUT);
  pinMode(PIN_GREEN, OUTPUT);
  pinMode(PIN_BUZZER, OUTPUT);
  pinMode(PIN_MUTE, INPUT_PULLUP);

  digitalWrite(PIN_SENSOR_PWR, LOW);

  analogReadResolution(12);

  // Startup Test
  digitalWrite(PIN_RED, HIGH);
  digitalWrite(PIN_GREEN, HIGH);

  buzz(true);
  delay(200);

  buzz(false);
  delay(300);

  digitalWrite(PIN_RED, LOW);
  digitalWrite(PIN_GREEN, HIGH);

  Serial.println("========================");
  Serial.println("RESORT360 WATER MONITOR");
  Serial.println("System Ready");
  Serial.println("========================");

  Serial.println("NORMAL: 0 - 499");
  Serial.println("RISING: 500 - 999");
  Serial.println("HIGH: 1000 - 4095");

  Serial.println("========================");
}

// Main Loop
void loop() {
  uint32_t now = millis();

  if (now - lastSample >= SAMPLE_MS) {
    lastSample = now;

    lastRaw = readSensor();

    updateState(lastRaw);
    WaterSample snapshot = {lastRaw, (uint8_t)current};
    if (uploadQueue) xQueueOverwrite(uploadQueue, &snapshot);

    Serial.printf(
      "Raw: %d | Detected: %s | State: %s%s\n",
      lastRaw,
      NAMES[classify(lastRaw)],
      NAMES[current],
      muted ? " [MUTED]" : ""
    );
  }

  handleMute();
  updateOutputs();
}
