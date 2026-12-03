$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
$projectRoot = Split-Path $PSScriptRoot -Parent
$pluginRoot = Join-Path $projectRoot 'app\public\wp-content\plugins\wp2-weer'
$outputDir = Join-Path $projectRoot 'oplevering'
[IO.Directory]::CreateDirectory($outputDir) | Out-Null
$header = Get-Content -LiteralPath (Join-Path $pluginRoot 'wp2-weer.php') -Raw
$version = [regex]::Match($header, 'Version:\s*([0-9.]+)').Groups[1].Value
if (!$version) { throw 'Geen plug-inversie gevonden.' }
$zipPath = Join-Path $outputDir "wp2-weer-$version.zip"
$stream = [IO.File]::Open($zipPath, [IO.FileMode]::Create)
$archive = [IO.Compression.ZipArchive]::new($stream, [IO.Compression.ZipArchiveMode]::Create)
try {
    $files = Get-ChildItem -LiteralPath $pluginRoot -Recurse -File | Sort-Object FullName
    foreach ($file in $files) {
        $relative = $file.FullName.Substring($pluginRoot.Length + 1).Replace('\', '/')
        [IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $file.FullName, "wp2-weer/$relative", [IO.Compression.CompressionLevel]::Optimal) | Out-Null
    }
} finally {
    $archive.Dispose()
    $stream.Dispose()
}
$check = [IO.Compression.ZipFile]::OpenRead($zipPath)
try {
    if (!$check.GetEntry('wp2-weer/wp2-weer.php')) { throw 'De ZIP mist het plug-inhoofdbestand.' }
    if ($check.Entries.Count -ne $files.Count) { throw 'Het aantal ZIP-bestanden klopt niet.' }
    Write-Output "ZIP gecontroleerd: $($check.Entries.Count) bestanden."
} finally { $check.Dispose() }
Write-Output $zipPath
Get-FileHash -LiteralPath $zipPath -Algorithm SHA256 | Select-Object Hash
