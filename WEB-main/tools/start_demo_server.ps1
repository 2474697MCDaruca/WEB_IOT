$ErrorActionPreference = 'Stop'

$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$php = (Get-Command php -ErrorAction Stop).Source
$uploadTemp = Join-Path $projectRoot 'storage/upload-tmp'
$router = Join-Path $projectRoot 'tools/demo-router.php'

New-Item -ItemType Directory -Force -Path $uploadTemp | Out-Null

# XAMPP's global C:\xampp\tmp may be read-only for this account. Keep PHP
# multipart uploads in the project's writable temporary directory instead.
$phpArgs = @(
    '-d', "upload_tmp_dir=$uploadTemp",
    '-d', 'display_startup_errors=0',
    '-d', 'display_errors=0',
    '-d', 'log_errors=1',
    '-S', '127.0.0.1:8080',
    '-t', $projectRoot,
    $router
)

& $php @phpArgs
