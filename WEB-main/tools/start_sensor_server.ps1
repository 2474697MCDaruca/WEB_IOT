param([string]$ListenAddress = '192.168.1.19', [int]$Port = 8081)
$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$php = (Get-Command php -ErrorAction Stop).Source
Set-Location -LiteralPath $projectRoot
& $php -d display_errors=0 -d upload_tmp_dir=storage/upload-tmp -S "${ListenAddress}:$Port" -t . tools/local-router.php
