# abdullah fayyaz
# Uploads the theme folder (theme\confused) to a WordPress host over FTP, for example InfinityFree.
# Run it yourself in a terminal: it asks for the FTP details and password and never saves them.
#
#   powershell -ExecutionPolicy Bypass -File scripts\deploy-ftp.ps1
#
# It copies files into  <remote folder>  (default /htdocs/wp-content/themes/confused). WordPress itself must already be installed.
$ErrorActionPreference = 'Stop'
$local = Join-Path (Split-Path -Parent $PSScriptRoot) 'theme\confused'
if (-not (Test-Path $local)) { throw "Theme folder not found: $local" }

$server = (Read-Host 'FTP host (hosting panel > FTP details, for example ftpupload.net)').Trim()
$user   = (Read-Host 'FTP username').Trim()
$secure = Read-Host 'FTP password (typing is hidden)' -AsSecureString
$remote = (Read-Host 'Remote folder [/htdocs/wp-content/themes/confused]').Trim()
if (-not $remote) { $remote = '/htdocs/wp-content/themes/confused' }
$remote = '/' + $remote.Trim('/')

$cred = New-Object System.Net.NetworkCredential($user, $secure)

function New-RemoteDir([string]$path) {
    try {
        $r = [System.Net.FtpWebRequest]::Create("ftp://$server$path")
        $r.Credentials = $cred
        $r.Method = [System.Net.WebRequestMethods+Ftp]::MakeDirectory
        $r.UseBinary = $true
        $r.GetResponse().Close()
    } catch { }   # already exists
}

# create every level of the remote path
$acc = ''
foreach ($part in $remote.Trim('/').Split('/')) { $acc += '/' + $part; New-RemoteDir $acc }

$files = Get-ChildItem -Path $local -Recurse -File
$total = $files.Count; $i = 0; $failed = @()
foreach ($f in $files) {
    $i++
    $rel = $f.FullName.Substring($local.Length).TrimStart('\').Replace('\', '/')
    $dir = ($rel -split '/')[0..([Math]::Max(0, ($rel -split '/').Count - 2))] -join '/'
    if ($rel.Contains('/')) {
        $acc2 = $remote
        foreach ($seg in $dir.Split('/')) { if ($seg) { $acc2 += '/' + $seg; New-RemoteDir $acc2 } }
    }
    $ok = $false
    for ($try = 1; $try -le 3 -and -not $ok; $try++) {
        try {
            $wc = New-Object System.Net.WebClient
            $wc.Credentials = $cred
            $wc.UploadFile("ftp://$server$remote/$rel", $f.FullName) | Out-Null
            $ok = $true
        } catch { Start-Sleep -Seconds 2 }
    }
    if (-not $ok) { $failed += $rel }
    Write-Progress -Activity 'Uploading theme' -Status "$i / $total  $rel" -PercentComplete ([int](100 * $i / $total))
}
Write-Progress -Activity 'Uploading theme' -Completed
Write-Host "Uploaded $($total - $failed.Count) of $total files to $remote"
if ($failed.Count) { Write-Host 'Failed files (run the script again, it overwrites):'; $failed | ForEach-Object { Write-Host "  $_" } }
