$projekt = $PSScriptRoot
$logs    = Join-Path $projekt 'storage\logs\dev'
$pidFile = Join-Path $projekt 'storage\logs\dev\pids.txt'
New-Item -ItemType Directory -Force -Path $logs | Out-Null

if (Test-Path $pidFile) {
    Write-Host 'Es läuft schon etwas (pids.txt vorhanden). Erst stop-dev.ps1 ausführen.'
    exit 1
}

function Starte($name, $befehl, $argumente, $ordner) {
    $p = Start-Process -FilePath $befehl -ArgumentList $argumente `
        -WorkingDirectory $ordner -WindowStyle Hidden -PassThru `
        -RedirectStandardOutput (Join-Path $logs "$name.log") `
        -RedirectStandardError  (Join-Path $logs "$name.err.log")
    "$name;$($p.Id)" | Add-Content $pidFile
    Write-Host "$name gestartet (PID $($p.Id))"
}

Starte 'artisan' 'php'      'artisan serve'        $projekt
Starte 'vite'    'cmd.exe'  '/c npm run dev'       $projekt
Starte 'mailpit' 'C:\Entwicklung\mailpit\mailpit.exe' '' 'C:\Entwicklung\mailpit'