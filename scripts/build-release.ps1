param(
    [string]$OutputDir = ".\release"
)

$root = Split-Path -Parent $PSScriptRoot
$releaseRoot = Join-Path $root $OutputDir
$packageDir = Join-Path $releaseRoot "arpan-atelier"
$zipPath = Join-Path $releaseRoot "arpan-atelier-release.zip"

if (Test-Path $packageDir) {
    Remove-Item -LiteralPath $packageDir -Recurse -Force
}

New-Item -ItemType Directory -Force -Path $packageDir | Out-Null

$excludeDirs = @(
    ".git",
    ".github",
    "backups",
    "node_modules",
    "vendor",
    "release"
)

$excludeFiles = @(
    ".env",
    ".env.local",
    "php-server.out.log",
    "php-server.err.log",
    "php-server-8000.out.log",
    "php-server-8000.err.log"
)

Get-ChildItem -LiteralPath $root -Force | ForEach-Object {
    if ($excludeDirs -contains $_.Name -or $excludeFiles -contains $_.Name) {
        return
    }

    $destination = Join-Path $packageDir $_.Name
    Copy-Item -LiteralPath $_.FullName -Destination $destination -Recurse -Force
}

if (Test-Path $zipPath) {
    Remove-Item -LiteralPath $zipPath -Force
}

Compress-Archive -Path (Join-Path $packageDir '*') -DestinationPath $zipPath -Force

Write-Output "Release package written to $zipPath"
