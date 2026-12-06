$content = Get-Content "c:\Users\CASSANDRA DARUCA\Downloads\WEB-main\WEB-main\app\CashPayments.php"
$lines = New-Object System.Collections.Generic.List[string]
foreach ($line in $content) {
    if ($line -like "*payments.manage*") { continue }
    if ($line -like "return ['id'=>*") { continue }
    $lines.Add($line)
}
$lines | Set-Content "c:\Users\CASSANDRA DARUCA\Downloads\WEB-main\WEB-main\app\CashPayments.php"