param([string]$Port = 'COM3')

$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$config = Get-Content -Raw (Join-Path $project 'iot/resort360_esp32/config.h')
$key = [regex]::Match($config, 'RESORT_DEVICE_KEY\s*=?\s*"([a-f0-9]{64})"').Groups[1].Value
if (!$key) { throw 'Missing ESP32 device key in the sketch config.' }

$serial = [IO.Ports.SerialPort]::new($Port, 115200)
$serial.ReadTimeout = 5000
$culture = [Globalization.CultureInfo]::InvariantCulture
$nextSend = [datetime]::MinValue
try {
    $serial.Open()
    while ($true) {
        try { $line = $serial.ReadLine().Trim() }
        catch { if ($_.Exception.InnerException -is [TimeoutException]) { continue }; throw }
        if ($line -notmatch '^Temperature: (-?\d+\.\d+) C \| Humidity: (\d+\.\d+)%$') { continue }
        if ([datetime]::UtcNow -lt $nextSend) { continue }
        $body = @{
            temperature = [double]::Parse($Matches[1], $culture)
            humidity = [double]::Parse($Matches[2], $culture)
            sample_id = 'usb-' + [guid]::NewGuid().ToString('N')
        } | ConvertTo-Json -Compress
        $nextSend = [datetime]::UtcNow.AddSeconds(30)
        try {
            $response = Invoke-WebRequest -UseBasicParsing -Method Post -Uri 'http://127.0.0.1:8080/api/sensor.php' `
                -Headers @{ Authorization = "Bearer $key" } -ContentType 'application/json' -Body $body -TimeoutSec 5
            Write-Output "Sensor reading accepted (HTTP $($response.StatusCode))."
        } catch {
            Write-Output "Sensor upload failed: $($_.Exception.Message)"
        }
    }
} finally {
    $serial.Dispose()
}
