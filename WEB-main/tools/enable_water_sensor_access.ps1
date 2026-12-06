# Run in PowerShell as Administrator. Restricts access to the local subnet.
#Requires -RunAsAdministrator
param([string]$ListenAddress = '192.168.1.19', [int]$Port = 8081)
$ErrorActionPreference = 'Stop'
$php = (Get-Command php -ErrorAction Stop).Source
$ruleName = "Resort360-Water-Sensor-$Port"
if (Get-NetFirewallRule -Name $ruleName -ErrorAction SilentlyContinue) {
    Remove-NetFirewallRule -Name $ruleName
}
New-NetFirewallRule -Name $ruleName -DisplayName 'Resort360 water sensor local network' `
    -Direction Inbound -Action Allow -Protocol TCP -LocalPort $Port `
    -LocalAddress $ListenAddress -RemoteAddress LocalSubnet -Program $php -Profile Any | Out-Null
Write-Output "Water sensor access enabled on ${ListenAddress}:$Port for the local subnet."
