$ErrorActionPreference = 'Stop'

$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$php = (Get-Command php -ErrorAction Stop).Source
$worker = Join-Path $projectRoot 'tools/send_reservation_emails.php'
$stdout = Join-Path $projectRoot 'storage/booking-mail-worker.out.log'
$stderr = Join-Path $projectRoot 'storage/booking-mail-worker.err.log'

# The worker sends queued guest reservation emails through the configured SMTP account.
Start-Process -FilePath $php `
    -ArgumentList ('"' + $worker + '" --watch') `
    -WorkingDirectory $projectRoot `
    -WindowStyle Hidden `
    -RedirectStandardOutput $stdout `
    -RedirectStandardError $stderr
