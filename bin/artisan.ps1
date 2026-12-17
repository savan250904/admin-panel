$php84 = "C:\Users\Admin\.local\runtimes\php84\php.exe"
$root = Split-Path -Parent $PSScriptRoot
& $php84 "$root\artisan" @args
exit $LASTEXITCODE
