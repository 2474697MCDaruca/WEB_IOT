# ESP32 temperature and humidity integration

## Hosted website connection

The current sketches in `iot/resort360_esp32/` and `iot/resort360_water_monitor/`
send to `https://mnbresort.site/WEB-main/api/sensor.php`. Configure the `config.h`
inside the relevant sketch folder using the device key issued by that hosted
website. Local database keys only work if the same device record exists online.

Use ESP32 Arduino core **3.3.12 or newer**. Both sketches validate HTTPS using
the built-in CA bundle and wait for NTP clock synchronization. The configured
2.4 GHz Wi-Fi must have internet and NTP access. Upload the changed sketch to
the matching board; editing `config.h` alone does not change installed firmware.
Temperature uploads run every 30 seconds; water uploads run every 6 seconds.

For a temperature board connected by USB, this command forwards actual serial
readings through the computer's internet connection:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File tools/start_sensor_usb_bridge.ps1 -Port COM3
```

The bridge reads the endpoint and key from the sketch's `config.h`. Use
`-MaxSamples 1` for a single accepted sample. For a water board use
`tools/start_water_usb_bridge.ps1 -Port <its-COM-port>`. Only one process can
open a serial port, so close Serial Monitor before running a bridge. Keep the
computer and bridge running for USB forwarding; direct Wi-Fi firmware does
not require the bridge. Avoid running both transports for the same device.

The dashboard marks a device online after the API accepts a new real sample;
it becomes stale when readings stop. A 401 response means the hosted device
is disabled or its key does not match. No synthetic readings are needed.

Verified on 2026-12-09: the temperature sketch compiled for
`esp32:esp32:esp32` with core 3.3.12 and was flashed to the temperature board
on COM3. Two successive direct Wi-Fi uploads returned HTTP 200 from the
hosted API, with actual measurements near 31.5 C and 60% humidity. The
temporary USB bridge was stopped after this check. Keep the board powered
and its configured Wi-Fi connected to the internet.

The separate water ESP32 was subsequently identified by its actual
`Raw: 0 | Detected: NORMAL | State: NORMAL` serial output and flashed on COM3.
Direct HTTPS uploads returned HTTP 200. Intermittent connection-refused
errors were observed, followed by two successful HTTP 200 retries/uploads.
Its measured raw ADC value was 0 during this check; wet-sensor response and
threshold calibration have not been verified. View its readings at
`https://mnbresort.site/WEB-main/index.php#sea_level` (Sea Level Monitoring).

The LAN-only notes below describe the earlier local installation.

The web ingestion path is implemented and tested with real HTTP requests against MariaDB. Physical ESP32/DHT22 operation, wiring, sensor accuracy and Wi-Fi coverage were **not** tested because no device was supplied.

## Configure a device

1. Sign in as administrator, open Facility monitoring, and add a device linked to an active facility.
2. Set an appropriate name, minimum/maximum temperature, and stale interval. Defaults are 15–40°C and five minutes; these are implementation defaults, not validated safety thresholds.
3. Save the one-time key privately. Only its SHA-256 hash remains in the database.
4. On the ESP32, use the XAMPP computer's LAN address and `http://<LAN-IP>:8081/api/sensor.php (local sensor server) or `http://<LAN-IP>/webngakingbaby/api/sensor.php` (XAMPP Apache)`. Both machines must have network connectivity. Permit Apache on the chosen trusted LAN interface/port through the Windows firewall if needed. `localhost` on the ESP32 refers to the ESP32, not the PC.
5. The supplied `.ino` example targets a DHT22 sensor on GPIO 4. Install the ESP32 board support, Adafruit DHT sensor library and Adafruit Unified Sensor, Adafruit GFX, and Adafruit SSD1306 in Arduino IDE. Copy `iot/config.example.h` to `iot/config.h`, provide actual configuration and upload the sketch. Check the sensor/module's wiring and pull-up requirements before powering it.
6. Observe Facility monitoring and Temperature history. The dashboard shows server receipt time in Asia/Manila. Stop sending samples to confirm stale detection. Compare readings against an independent reference to validate accuracy.

## HTTP contract

```http
POST /webngakingbaby/api/sensor.php
Authorization: Bearer <64-character-device-key>
Content-Type: application/json

{"sample_id":"device-boot-session-0001","temperature":28.25,"humidity":65.5}
```

Success:

```json
{"success":true,"message":"Temperature received.","data":{"id":1,"duplicate":false}}
```

`sample_id` must be 1–80 characters from letters, digits, dot, underscore, colon or hyphen. Use a unique boot/session identifier plus a monotonic sequence. Retrying the same sample ID and rounded temperature/humidity values returns the original ID with `duplicate:true`; the sample does not insert twice or make an old device appear newly online. Reusing an ID with different values returns 409. Invalid/out-of-range values return 422; valid range is -55 to 125°C. A new sample within five seconds returns 429. The example sends every thirty seconds and retries transient failures with the same payload.

A disabled/unknown device key returns 401. A rotated key immediately replaces the old credential. Keys never appear in ordinary device listings, logs, or reports. Browser session cookies and CSRF tokens are not device credentials. The device endpoint validates its bearer key and accepts POST only. Apache `CGIPassAuth On` is included to expose Authorization to PHP under XAMPP.

HTTP is suitable only for the intended trusted local demonstration network. For untrusted networks, configure HTTPS and certificate verification on both Apache and the ESP32. The provided example is not a cloud service, health/safety alarm or substitute for sensor calibration. A restart loses the sketch's in-memory retry queue; durable device buffering was not specified in the source requirements.

Library references: [Espressif Arduino ESP32](https://github.com/espressif/arduino-esp32), [Adafruit DHT sensor library](https://github.com/adafruit/DHT-sensor-library).

## This workstation: OLED sketch and LAN server

The updated `iot/resort360_esp32.ino` retains DHT22 on GPIO 4 and the 128x64 SSD1306 OLED at address 0x3C, SDA 21 / SCL 22. Local measurements/display refresh every two seconds; HTTP uploads run every thirty seconds. Network calls can briefly delay OLED refresh. An OLED failure does not stop uploads.

1. The current Wi-Fi IP is `192.168.1.19`. The sensor endpoint is `http://192.168.1.19:8081/api/sensor.php`. Keep the PC and ESP32 on the same reachable Wi-Fi network. Update the address if the PC IP changes.
2. To restart the LAN server from the project directory, run `powershell -ExecutionPolicy Bypass -File tools/start_sensor_server.ps1`. For another PC address, add `-ListenAddress <PC-IP>`. The server uses a restricted router and binds to that LAN address. Allow TCP 8081 on the Windows private-network firewall if another LAN device cannot connect; this has not been verified from physical hardware.
3. Sign in as administrator at the website, open **Facility monitoring**, and add a device linked to the actual room/facility. Save the generated one-time device key. For an existing device whose key is lost, rotate its key and update its firmware.
4. Copy `iot/config.example.h` to `config.h` next to the sketch. Set `WIFI_SSID`, `WIFI_PASSWORD`, and `RESORT_DEVICE_KEY`. Keep `RESORT_ENDPOINT` set to the LAN endpoint above. Never use `127.0.0.1` or `localhost` in the ESP32 configuration.
5. Open the sketch in Arduino IDE. If the IDE creates a sketch folder, place `config.h` in that same folder. Install ESP32 board support plus the four Adafruit libraries listed above, select your ESP32 board and USB port, and upload.
6. Open Serial Monitor at 115200 baud. HTTP 200 indicates acceptance; 401 means an invalid/disabled key; negative status indicates a connection problem. Facility monitoring automatically refreshes every thirty seconds and shows both temperature and humidity. Old temperature-only readings show no humidity.

For an existing database on another installation, run `php tools/migrate_sensor_humidity.php` before using the updated API/UI. The migration preserves existing readings and can be run again safely. Fresh installations include the nullable humidity column. Humidity is optional for older firmware; when supplied it must be 0–100 percent. Duplicate detection compares both measurements.

Validation: `php tests/sensor_humidity.php` checks accepted readings, database persistence, duplicate retries, conflicting humidity, invalid humidity, rate limiting, bad credentials, and legacy temperature-only submissions. It cleans up its temporary device/readings. API checks passed locally; firmware compilation and physical ESP32 upload remain to be performed in Arduino IDE.
