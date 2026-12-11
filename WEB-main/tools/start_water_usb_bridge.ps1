param(
    [string]$Port = 'COM3',
    [string]$Endpoint = '',
    [int]$IntervalSeconds = 6
)

$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$config = Get-Content -Raw (Join-Path $project 'iot/resort360_water_monitor/config.h')
$keyMatch = [regex]::Match($config, 'RESORT_DEVICE_KEY\s+"([a-f0-9]{64})"')
if (!$keyMatch.Success) { throw 'Missing ESP32 water-monitor device key.' }
$key = $keyMatch.Groups[1].Value
if (!$Endpoint) { $Endpoint = [regex]::Match($config, 'RESORT_ENDPOINT\s+"([^"]+)"').Groups[1].Value }
if (!$Endpoint) { throw 'Missing water sensor endpoint in the sketch config.' }

$serial = [IO.Ports.SerialPort]::new($Port, 115200, [IO.Ports.Parity]::None, 8, [IO.Ports.StopBits]::One)
$serial.ReadTimeout = 1500
$serial.NewLine = "`n"
$sequence = 0
$pending = $null
$nextSend = [datetime]::MinValue

try {
    $serial.Open()
    Write-Output "Water USB bridge reading $Port and posting to $Endpoint."
    while ($true) {
        try { $line = $serial.ReadLine().Trim() }
        catch [TimeoutException] { $line = '' }

        if (!$pending -and $line -match '^Raw:\s*(\d+)\s+\|\s+Detected:\s+(?:NORMAL|RISING|HIGH)\s+\|\s+State:\s+(NORMAL|RISING|HIGH)') {
            $sequence++
            $pending = @{
                sample_id = 'usb-' + [guid]::NewGuid().ToString('N') + '-' + $sequence
                water_level = $Matches[2].ToLowerInvariant()
                raw_value = [int]$Matches[1]
            } | ConvertTo-Json -Compress
        }

        if ($pending -and [datetime]::UtcNow -ge $nextSend) {
            $nextSend = [datetime]::UtcNow.AddSeconds($IntervalSeconds)
            try {
                $response = Invoke-RestMethod -Method Post -Uri $Endpoint `
                    -Headers @{ Authorization = "Bearer $key" } `
                    -ContentType 'application/json' -Body $pending -TimeoutSec 15
                if ($response.success -ne $true) { throw 'API did not confirm acceptance.' }
                Write-Output "Water reading accepted: $($response.data.duplicate -eq $false)"
                $pending = $null
            } catch {
                Write-Output "Water USB bridge upload failed: $($_.Exception.Message)"
            }
        }
    }
} finally {
    $serial.Dispose()
}
