$mysqladmin = "C:\Users\Admin\.local\runtimes\mysql84\bin\mysqladmin.exe"
& $mysqladmin -h 127.0.0.1 -P 3307 -u root shutdown
exit $LASTEXITCODE
