$pidFile = Join-Path $PSScriptRoot 'storage\logs\dev\pids.txt'
if (-not (Test-Path $pidFile)) { Write-Host 'Nichts zu beenden.'; exit 0 }

Get-Content $pidFile | ForEach-Object {
    $name, $id = $_ -split ';'
    taskkill /PID $id /T /F 2>$null | Out-Null
    Write-Host "$name beendet"
}
Remove-Item $pidFile