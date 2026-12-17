$php84 = "C:\Users\Admin\.local\runtimes\php84\php.exe"
if (-not (Test-Path $php84)) {
    Write-Error "Isolated PHP 8.4 binary not found at $php84"
    exit 1
}
& $php84 @args
exit $LASTEXITCODE
