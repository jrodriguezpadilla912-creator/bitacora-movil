# Inicia el servidor MySQL local del proyecto (si no está corriendo).
# Uso:  powershell -ExecutionPolicy Bypass -File scripts\iniciar-mysql.ps1

$mysqld = 'C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqld.exe'
$ini = "$env:LOCALAPPDATA\MySQL\my.ini"

if (Get-Process mysqld -ErrorAction SilentlyContinue) {
    Write-Host 'MySQL ya está corriendo.'
    exit 0
}

Start-Process -FilePath $mysqld -ArgumentList "--defaults-file=`"$ini`"" -WindowStyle Hidden
Write-Host 'MySQL iniciado en 127.0.0.1:3306'
