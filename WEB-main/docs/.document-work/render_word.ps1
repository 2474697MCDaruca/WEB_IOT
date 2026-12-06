param([string]$FileName='Resort360_Project_Documentation.docx',[string]$PdfName='final.pdf')
$ErrorActionPreference='Stop'
$root=Split-Path $PSScriptRoot -Parent
$word=New-Object -ComObject Word.Application
$word.Visible=$false
$word.DisplayAlerts=0
try {
 $doc=$word.Documents.Open((Join-Path $root $FileName),$false,$true)
 $doc.Repaginate()
 $rows=@()
 foreach($p in $doc.Paragraphs){
   $txt=$p.Range.Text.Trim()
   if($txt.Length -gt 0){$rows+= [PSCustomObject]@{page=$p.Range.Information(3);text=$txt}}
 }
 $rows | ConvertTo-Json -Depth 3 | Set-Content -Encoding UTF8 (Join-Path $PSScriptRoot 'pagination.json')
 $doc.ExportAsFixedFormat((Join-Path $PSScriptRoot $PdfName),17)
 Write-Output ('Pages: '+$doc.ComputeStatistics(2))
 $doc.Close(0)
} finally {$word.Quit()}
