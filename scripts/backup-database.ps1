param(
    [string]$OutputDir = $env:BACKUP_DIR,
    [string]$MysqlDump = "C:\xampp\mysql\bin\mysqldump.exe",
    [string]$Database = $env:DB_NAME,
    [string]$User = $env:DB_USER,
    [string]$Password = $env:DB_PASS,
    [string]$HostName = $env:DB_HOST
)

if (-not $OutputDir) {
    $OutputDir = Join-Path (Split-Path -Parent $PSScriptRoot) "arpan-atelier-backups"
}
if (-not $Database) { $Database = "clothing_ecommerce" }
if (-not $User) { $User = "root" }
if (-not $HostName) { $HostName = "localhost" }

New-Item -ItemType Directory -Force -Path $OutputDir | Out-Null
$timestamp = Get-Date -Format "yyyyMMdd-HHmmss"
$outputPath = Join-Path $OutputDir "$Database-$timestamp.sql"

$args = @("--host=$HostName", "--user=$User", "--single-transaction", "--routines", "--triggers", $Database)
if ($Password) {
    $args = @("--password=$Password") + $args
}

& $MysqlDump @args | Set-Content -Path $outputPath -Encoding UTF8

$backup = Get-Item -Path $outputPath
if ($backup.Length -lt 100) {
    throw "Backup looks too small and may have failed: $outputPath"
}

$hash = Get-FileHash -Algorithm SHA256 -Path $outputPath
$hash.Hash | Set-Content -Path "$outputPath.sha256" -Encoding ASCII

Write-Output "Backup written to $outputPath"
Write-Output "SHA256 written to $outputPath.sha256"
