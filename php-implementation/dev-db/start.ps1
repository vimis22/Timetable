# Starts the local dev database (port 5433) and the PHP server on http://localhost:8000
# First-time setup is described in README.md in this folder.
$pgBin  = "C:\Program Files\PostgreSQL\17\bin"
$pgData = "$env:LOCALAPPDATA\sdu-timetable-pg\data"
$php    = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $php) { $php = "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe" }

& "$pgBin\pg_ctl.exe" -D $pgData status *> $null
if ($LASTEXITCODE -ne 0) { & "$pgBin\pg_ctl.exe" -D $pgData -o "-p 5433" -l "$env:LOCALAPPDATA\sdu-timetable-pg\pg.log" start }

$env:DB_PORT = "5433"
$env:DB_PASSWORD = ""
Start-Process "http://localhost:8000/login.php"
& $php -S localhost:8000 -t (Split-Path $PSScriptRoot)
