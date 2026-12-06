# ESP32 water monitor

Open `iot/resort360_water_monitor/resort360_water_monitor.ino` in Arduino IDE and select **ESP32 Dev Module**. The adjacent `config.h` contains the existing project's Wi-Fi settings and a dedicated registered water-device key. Check those Wi-Fi settings privately before uploading; do not share that file.

Upload this sketch to the water ESP32 once by USB, then it can send readings over Wi-Fi without USB. The original pasted sketch has no networking or OTA updater, so the website cannot install firmware over Wi-Fi. Keep the original wiring: analog sensor GPIO34, sensor power GPIO4, red LED GPIO26, green LED GPIO25, buzzer GPIO27, mute GPIO0.

The computer and ESP32 must share a reachable Wi-Fi/LAN network. The configured endpoint is `http://192.168.1.19:8081/api/sensor.php`. The computer and PHP server must stay on. Restart the sensor listener from the project directory with:

```powershell
powershell -ExecutionPolicy Bypass -File tools/start_sensor_server.ps1 -ListenAddress 192.168.1.19 -Port 8081
```

Windows denied the automatic firewall update. In **PowerShell as Administrator**, run this once from the project directory to allow the sensor through the firewall:

```powershell
powershell -ExecutionPolicy Bypass -File tools/enable_water_sensor_access.ps1
```

If the computer's IP changes, update `RESORT_ENDPOINT` in the sketch's `config.h` and upload again. This endpoint is for the local network.

Open Sea Level Monitoring in the website. `ESP32 Water Level Monitor` initially shows no data; real uploads populate NORMAL / RISING / HIGH, raw ADC value, connection status and last received time. Uploads occur every six seconds and the existing page refreshes automatically every thirty seconds (or use its refresh button). A reading older than one minute shows stale.

The thresholds and state confirmation match the supplied code: NORMAL below 500, RISING from 500, HIGH from 1000, three confirmations when increasing and two seconds when decreasing. Raw ADC values are not meters. No fabricated readings are added. Network operations run separately from sampling and the local alarm. Serial Monitor at 115200 shows `Water upload HTTP: 200` after a successful upload.

Backend verification: `php tests/sensor_water.php`. The test uses a temporary device and removes its own data afterward. For a new database run `php tools/migrate_sea_level.php` before using the updated sensor API.

The API tests passed through localhost and the computer's LAN address. The sketch has not been compiled or uploaded here, and no physical board reading has been verified yet.
