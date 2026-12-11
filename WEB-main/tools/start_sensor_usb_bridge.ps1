param(
    [string]$Port = 'COM3',
    [string]$Endpoint = '',
    [int]$MaxSamples = 0
)

$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$config = Get-Content -Raw (Join-Path $project 'iot/resort360_esp32/config.h')
$key = [regex]::Match($config, 'RESORT_DEVICE_KEY\s*=?\s*"([a-f0-9]{64})"').Groups[1].Value
if (!$key) { throw 'Missing ESP32 device key in the sketch config.' }
if (!$Endpoint) { $Endpoint = [regex]::Match($config, 'RESORT_ENDPOINT\s+"([^"]+)"').Groups[1].Value }
if (!$Endpoint) { throw 'Missing sensor endpoint in the sketch config.' }
$accepted = 0
$pending = $null

$serial = [IO.Ports.SerialPort]::new($Port, 115200)
$serial.ReadTimeout = 5000
$culture = [Globalization.CultureInfo]::InvariantCulture
$nextSend = [datetime]::MinValue
try {
    $serial.Open()
    Write-Output "Temperature USB bridge reading $Port and posting to $Endpoint."
    while ($true) {
        try { $line = $serial.ReadLine().Trim() }
        catch { if ($_.Exception.InnerException -is [TimeoutException]) { continue }; throw }
        if ($line -notmatch '^Temperature: (-?\d+\.\d+) C \| Humidity: (\d+\.\d+)%$') { continue }
        if ([datetime]::UtcNow -lt $nextSend) { continue }
        if (!$pending) { $pending = @{
            temperature = [double]::Parse($Matches[1], $culture)
            humidity = [double]::Parse($Matches[2], $culture)
            sample_id = 'usb-' + [guid]::NewGuid().ToString('N')
        } | ConvertTo-Json -Compress }
        $nextSend = [datetime]::UtcNow.AddSeconds(30)
        try {
            $response = Invoke-RestMethod -Method Post -Uri $Endpoint `
                -Headers @{ Authorization = "Bearer $key" } -ContentType 'application/json' -Body $pending -TimeoutSec 15
            if ($response.success -ne $true) { throw 'API did not confirm acceptance.' }
            Write-Output "Sensor reading accepted: id=$($response.data.id), duplicate=$($response.data.duplicate)."
            $pending = $null
            $accepted++
            if ($MaxSamples -gt 0 -and $accepted -ge $MaxSamples) { break }
        } catch {
            Write-Output "Sensor upload failed: $($_.Exception.Message)"
        }
    }
} finally {
    $serial.Dispose()
}
