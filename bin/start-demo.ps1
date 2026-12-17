$root = Split-Path -Parent $PSScriptRoot
& "$PSScriptRoot\mysql84-start.ps1"
if ($LASTEXITCODE -ne 0) { exit 1 }

Write-Host "Starting RetailNexa Clickable Prototype at http://127.0.0.1:8000 ..."
& "$PSScriptRoot\artisan.ps1" serve --host=127.0.0.1 --port=8000
