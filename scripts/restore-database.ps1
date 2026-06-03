param(
    [Parameter(Mandatory=$true)]
    [string]$InputFile,
    [switch]$Force,
    [string]$Mysql = "C:\xampp\mysql\bin\mysql.exe",
    [string]$Database = $env:DB_NAME,
    [string]$User = $env:DB_USER,
    [string]$Password = $env:DB_PASS,
    [string]$HostName = $env:DB_HOST
)

if (-not (Test-Path $InputFile)) {
    throw "Backup file not found: $InputFile"
}

$resolvedInput = Resolve-Path -Path $InputFile
$backup = Get-Item -Path $resolvedInput
if ($backup.Length -lt 100) {
    throw "Backup file looks too small to restore safely: $resolvedInput"
}

$hashFile = "$resolvedInput.sha256"
if (Test-Path $hashFile) {
    $expectedHash = (Get-Content -Path $hashFile -Raw).Trim().ToUpperInvariant()
    $actualHash = (Get-FileHash -Algorithm SHA256 -Path $resolvedInput).Hash.ToUpperInvariant()
    if ($expectedHash -ne $actualHash) {
        throw "Backup checksum mismatch. Restore stopped."
    }
}

if (-not $Database) { $Database = "clothing_ecommerce" }
if (-not $User) { $User = "root" }
if (-not $HostName) { $HostName = "localhost" }

if (-not $Force) {
    $confirmation = Read-Host "Type RESTORE to overwrite database '$Database'"
    if ($confirmation -ne "RESTORE") {
        throw "Restore cancelled."
    }
}

$args = @("--host=$HostName", "--user=$User", $Database)
if ($Password) {
    $args = @("--password=$Password") + $args
}

Get-Content -Path $resolvedInput | & $Mysql @args
if ($LASTEXITCODE -ne 0) {
    throw "mysql restore failed with exit code $LASTEXITCODE"
}

Write-Output "Restored $resolvedInput into $Database"
Write-Output "Run: php scripts/validate-database.php"
