# Windows PowerShell 5.1 or PowerShell 7. Run from any directory.
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$path = Join-Path $root '.env.compose'
if (Test-Path -LiteralPath $path) {
    Write-Host '.env.compose already exists; retaining your current configuration.'
    return
}
function New-RandomBytes([int]$Count) {
    $bytes = New-Object byte[] $Count
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes); return ,$bytes } finally { $rng.Dispose() }
}
function New-RandomHex {
    [BitConverter]::ToString((New-RandomBytes 32)).Replace('-', '').ToLowerInvariant()
}
$lines = @(
    'WEB_PORT=8080'
    ('APP_KEY=base64:' + [Convert]::ToBase64String((New-RandomBytes 32)))
    ('DB_PASSWORD=' + (New-RandomHex))
    ('REDIS_PASSWORD=' + (New-RandomHex))
    ('AI_SERVICE_TOKEN=' + (New-RandomHex))
)
$encoding = New-Object System.Text.UTF8Encoding($false)
$bytes = $encoding.GetBytes(($lines -join "`n") + "`n")
$file = [IO.File]::Open($path, [IO.FileMode]::CreateNew, [IO.FileAccess]::Write, [IO.FileShare]::None)
try { $file.Write($bytes, 0, $bytes.Length) } finally { $file.Dispose() }
Write-Host 'Generated private local configuration. Do not commit or share it.'
