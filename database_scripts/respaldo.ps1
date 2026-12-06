<#
 Empresa: Bigbitbyte
 Autor: Carlos González Laines
 Fecha de creación: 05/diciembre/2026
 Propósito: genera el respaldo lógico semanal con el nombre que exige el manual de base de datos.
 Uso:  $env:MYSQL_PWD = '<contraseña>'; .\respaldo.ps1 -Destino 'D:\Backups_DB'
#>
param(
    [string]$Destino = (Join-Path $HOME 'Backups_DB'),
    [string]$BaseDeDatos = 'bigbitbyte_db',
    [string]$Usuario = 'DB_ADMIN',
    [string]$Servidor = '127.0.0.1',
    [int]$Puerto = 3306,
    [string]$MysqlDump = 'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqldump.exe'
)

$ErrorActionPreference = 'Stop'
New-Item -ItemType Directory -Force $Destino | Out-Null
$archivo = Join-Path $Destino ("Backup_Bigbitbyte_{0}.sql" -f (Get-Date -Format 'yyyyMMdd'))

& $MysqlDump "--host=$Servidor" "--port=$Puerto" "--user=$Usuario" '--single-transaction' '--no-tablespaces' '--routines' '--triggers' '--default-character-set=utf8mb4' "--result-file=$archivo" $BaseDeDatos

if ($LASTEXITCODE -ne 0) { throw "mysqldump terminó con código $LASTEXITCODE" }

Get-Item $archivo | Select-Object FullName, Length, LastWriteTime
