param([Parameter(ValueFromRemainingArguments = $true)][string[]]$WpArgs)
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path $PSScriptRoot -Parent
$sites = Get-Content -LiteralPath (Join-Path $env:APPDATA 'Local\sites.json') -Raw | ConvertFrom-Json
$site = @($sites.PSObject.Properties.Value | Where-Object {
    $sitePath = $_.path -replace '^~', $env:USERPROFILE
    [IO.Path]::GetFullPath($sitePath).TrimEnd('\') -eq $projectRoot.TrimEnd('\')
})
if ($site.Count -ne 1) { throw 'Deze map moet bij precies één Local-site horen.' }
$version = $site[0].services.php.version
$phpPaths = @(Get-ChildItem -LiteralPath (Join-Path $env:APPDATA 'Local\lightning-services') -Directory | Where-Object { $_.Name -like "php-$version+*" })
if (!$phpPaths) { throw 'De PHP-versie van deze Local-site is niet geïnstalleerd.' }
$phpDir = Join-Path $phpPaths[0].FullName 'bin\win64'
$phpExe = Join-Path $phpDir 'php.exe'
$wpCli = Join-Path $env:LOCALAPPDATA 'Programs\Local\resources\extraResources\bin\wp-cli\wp-cli.phar'
$phpArgs = @('-n', '-d', "extension_dir=$phpDir\ext", '-d', "mysqli.default_port=$($site[0].services.mysql.ports.MYSQL[0])", '-d', 'date.timezone=Europe/Berlin')
foreach ($extension in @('mysqli', 'curl', 'openssl', 'mbstring', 'zip', 'fileinfo')) {
    $phpArgs += @('-d', "extension=php_$extension.dll")
}
& $phpExe @phpArgs $wpCli "--path=$projectRoot\app\public" @WpArgs
if ($LASTEXITCODE -ne 0) { throw "WP-CLI is gestopt met foutcode $LASTEXITCODE." }
