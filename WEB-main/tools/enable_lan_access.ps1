$ErrorActionPreference = 'Stop'
$resultPath = Join-Path $PSScriptRoot '../storage/lan-firewall-result.txt'
try {
    $ruleName = 'MNB-Resort-LAN-8080'
    if (!(Get-NetFirewallRule -Name $ruleName -ErrorAction SilentlyContinue)) {
        New-NetFirewallRule -Name $ruleName -DisplayName 'MNB Resort local network port 8080' -Direction Inbound -Action Allow -Protocol TCP -LocalPort 8080 -LocalAddress 192.168.1.17 -RemoteAddress LocalSubnet -Program 'C:\xampp\php\php.exe' -Profile Any | Out-Null
    } else {
        Enable-NetFirewallRule -Name $ruleName
    }
    'Enabled local-subnet access to 192.168.1.17:8080.' | Set-Content -LiteralPath $resultPath
} catch {
    $_.Exception.Message | Set-Content -LiteralPath $resultPath
    exit 1
}
