$mysqlDir = "C:\Users\Admin\.local\runtimes\mysql84"
$mysqld = "$mysqlDir\bin\mysqld.exe"
$mysqladmin = "$mysqlDir\bin\mysqladmin.exe"
$ini = "$mysqlDir\my.ini"

$conn = Test-NetConnection -ComputerName 127.0.0.1 -Port 3307 -WarningAction SilentlyContinue
if ($conn.TcpTestSucceeded) {
    Write-Host "MySQL 8.4 is already listening on 127.0.0.1:3307."
    exit 0
}

Start-Process -FilePath $mysqld -ArgumentList "--defaults-file=$ini" -WindowStyle Hidden
for ($i = 0; $i -lt 20; $i++) {
    Start-Sleep -Milliseconds 500
    $ping = & $mysqladmin -h 127.0.0.1 -P 3307 -u root ping 2>&1
    if ($ping -match "mysqld is alive") {
        Write-Host "MySQL 8.4 started on 127.0.0.1:3307."
        exit 0
    }
}
Write-Error "MySQL 8.4 failed to respond on port 3307."
exit 1
