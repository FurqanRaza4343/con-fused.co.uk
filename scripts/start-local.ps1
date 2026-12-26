# abdullah fayyaz
# Starts a local WordPress (WordPress Playground CLI) with the Con-Fused theme mounted and the starter content imported.
#
# Usage:
#   powershell -ExecutionPolicy Bypass -File scripts\start-local.ps1            # start (keeps the site you had)
#   powershell -ExecutionPolicy Bypass -File scripts\start-local.ps1 -Reset     # wipe the local site and import again
#   powershell -ExecutionPolicy Bypass -File scripts\start-local.ps1 -Port 9500
#
# Needs Node.js 20+ (no PHP, database or LocalWP install needed). Stop with Ctrl+C.
# The first start downloads WordPress and imports about 130 pages and 70 images: allow 3 to 5 minutes.
# Wait for the line "Ready!", then open the address shown. You are logged in as "admin" automatically.
# Edits made in wp-admin are kept between runs (the site is stored under your user folder).
# Edits made to the theme files are picked up straight away: just refresh the browser.
param(
    [int]$Port = 9400,
    [switch]$Reset
)
$root = Split-Path -Parent $PSScriptRoot
$theme = Join-Path $root 'theme\confused'
$blueprint = Join-Path $root 'playground\blueprint.json'

$cliArgs = @('--yes', '@wp-playground/cli@latest', 'start', '--path', $theme, '--blueprint', $blueprint, '--skip-browser', '--port', $Port)
if ($Reset) { $cliArgs += '--reset' }

Write-Host "Starting Con-Fused local preview on http://127.0.0.1:$Port"
if ($Reset) { Write-Host 'Reset requested: the local site will be rebuilt from the starter content.' }
npx @cliArgs
