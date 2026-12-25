param([ValidateSet('shared', 'vps', 'both')][string]$Target)

$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot -Parent)
$configPath = Join-Path (Get-Location) 'deploy.local.json'
if (-not (Test-Path -LiteralPath $configPath)) {
    throw 'Copy deploy.example.json to deploy.local.json and fill in the deployment targets first.'
}
$config = Get-Content -LiteralPath $configPath -Raw | ConvertFrom-Json
if (-not $Target) {
    Write-Host '1. Shared hosting'
    Write-Host '2. VPS'
    Write-Host '3. Both'
    $Target = switch (Read-Host 'Choose target') {
        '1' { 'shared' }
        '2' { 'vps' }
        '3' { 'both' }
        default { throw 'Invalid target.' }
    }
}
$names = @(if ($Target -eq 'both') { 'shared'; 'vps' } else { $Target })
$targets = @()
$configChanged = $false
foreach ($name in $names) {
    $entry = $config.$name
    if ($entry -and ($entry.user -notmatch '^[a-zA-Z0-9._-]+$' -or $entry.host -notmatch '^[a-zA-Z0-9.-]+$' -or $entry.path -notmatch '^/[a-zA-Z0-9._/-]+$' -or $entry.user -like 'YOUR_*' -or $entry.host -like 'YOUR_*' -or $entry.path -eq '/path/to/existing/project')) {
        Write-Host "Enter the missing $name deployment details."
        $user = Read-Host 'Hosting account username'
        $hostName = Read-Host "Hosting hostname or IP (Enter for $($entry.host))"
        if ([string]::IsNullOrWhiteSpace($hostName)) { $hostName = [string]$entry.host }
        $path = Read-Host 'Absolute project directory on the server'
        $keyFile = Read-Host 'SSH key file path (optional, Enter to use your default SSH identity)'
        $portText = Read-Host 'SSH port (Enter for 22)'
        $port = if ([string]::IsNullOrWhiteSpace($portText)) { 22 } else { [int]$portText }
        if ($port -lt 1 -or $port -gt 65535) { throw 'Invalid SSH port.' }
        $entry.user = $user.Trim()
        $entry.host = $hostName.Trim()
        $entry.path = $path.Trim()
        $entry.keyFile = $keyFile.Trim()
        $entry.port = $port
        $configChanged = $true
    }
    if (-not $entry -or $entry.user -notmatch '^[a-zA-Z0-9._-]+$' -or $entry.host -notmatch '^[a-zA-Z0-9.-]+$' -or $entry.path -notmatch '^/[a-zA-Z0-9._/-]+$' -or $entry.user -like 'YOUR_*' -or $entry.host -like 'YOUR_*' -or $entry.path -eq '/path/to/existing/project') {
        throw "Complete the $name user, host and absolute project path in deploy.local.json."
    }
    $targets += $entry
}
if ($configChanged) {
    $config | ConvertTo-Json -Depth 5 | Set-Content -LiteralPath $configPath -Encoding UTF8
    Write-Host 'Deployment details saved to deploy.local.json.'
}
$branch = [string]$config.branch
if ($branch -notmatch '^[a-zA-Z0-9._/-]+$' -or $branch.StartsWith('-')) { throw 'Invalid Git branch.' }
$current = git branch --show-current
if ($LASTEXITCODE -ne 0 -or $current -ne $branch) { throw "Switch to the configured branch ($branch) before deploying." }

$sshExe = Join-Path $env:WINDIR 'System32\OpenSSH\ssh.exe'
if (-not (Test-Path -LiteralPath $sshExe)) { $sshExe = 'ssh' }

function Get-SshArgs($entry) {
    $a = @('-o', 'BatchMode=yes', '-o', 'ConnectTimeout=20', '-o', 'StrictHostKeyChecking=accept-new')
    if ($entry.keyFile) {
        $key = [Environment]::ExpandEnvironmentVariables([string]$entry.keyFile)
        $a += @('-i', $key, '-o', 'IdentitiesOnly=yes')
    }
    if ($entry.port) { $a += @('-p', [string]$entry.port) }
    return $a
}

# Check every server BEFORE committing or pushing, so a bad login does not
# leave GitHub ahead of the servers.
Write-Host 'Checking server access first...'
for ($i = 0; $i -lt $targets.Count; $i++) {
    $entry = $targets[$i]
    $name = $names[$i]
    $sshArgs = Get-SshArgs $entry
    $checkCmd = "echo __LOGIN_OK__; command -v git >/dev/null 2>&1 && echo __GIT_OK__ || echo __GIT_MISSING__; test -d '$($entry.path)' && echo __PATH_OK__ || echo __PATH_MISSING__; test -w '$($entry.path)' && echo __PATH_WRITABLE__ || echo __PATH_NOT_WRITABLE__; git -c safe.directory='$($entry.path)' -C '$($entry.path)' rev-parse --abbrev-ref HEAD >/dev/null 2>&1 && echo __REPO_OK__ || echo __REPO_MISSING__"
    $oldEap = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    $out = & $sshExe @sshArgs "$($entry.user)@$($entry.host)" $checkCmd 2>&1
    $code = $LASTEXITCODE
    $ErrorActionPreference = $oldEap
    $text = ($out | ForEach-Object { $_.ToString() }) -join "`n"
    if ($code -ne 0 -or $text -notmatch '__LOGIN_OK__') {
        $hint = ''
        if ($text -match 'timed out') {
            $hint = "`nThe server did not answer on the SSH port. The firewall or fail2ban on the server may block this PC. Log in to the server control panel, open Security > Fail2ban and Security > Firewall, then unban or allow the IP of this PC."
        }
        throw "Cannot log in to $name ($($entry.user)@$($entry.host)). Nothing was committed, pushed or deployed. Check the SSH user, host, port and key in deploy.local.json.`n$text$hint"
    }
    if ($text -match '__GIT_MISSING__') { throw "Git is not installed on $name. Nothing was committed, pushed or deployed." }
    if ($text -match '__PATH_MISSING__') { throw "The $name project folder does not exist: $($entry.path). Nothing was committed, pushed or deployed." }
    if ($text -match '__PATH_NOT_WRITABLE__') { throw "The $name project folder is not writable by $($entry.user): $($entry.path). Nothing was committed, pushed or deployed." }
    if ($text -match '__REPO_MISSING__') { throw "The $name project folder is not a Git checkout: $($entry.path). Nothing was committed, pushed or deployed." }
    Write-Host "  $name login OK."
}

git status --short
if ($LASTEXITCODE -ne 0) { throw 'Could not read Git status.' }
Write-Host "Targets: $($names -join ', ')"
if ((Read-Host 'Commit, push and deploy these changes? [y/N]') -ne 'y') { Write-Host 'Cancelled.'; exit 0 }
$message = Read-Host 'Commit message (Enter for Update project)'
if ([string]::IsNullOrWhiteSpace($message)) { $message = 'Update project' }
git add -A
if ($LASTEXITCODE -ne 0) { throw 'Git staging failed.' }
git diff --cached --quiet
if ($LASTEXITCODE -eq 1) {
    git commit -m $message
    if ($LASTEXITCODE -ne 0) { throw 'Git commit failed.' }
} elseif ($LASTEXITCODE -ne 0) { throw 'Could not inspect staged changes.' }
git push origin $branch
if ($LASTEXITCODE -ne 0) { throw 'Git push failed. No deployment was started.' }
$failed = @()
for ($i = 0; $i -lt $targets.Count; $i++) {
    $entry = $targets[$i]
    $name = $names[$i]
    Write-Host "Deploying to $name..."
    $sshArgs = Get-SshArgs $entry
    $dir = $entry.path
    # If the SSH user is root but the folder has another owner (for example
    # www-data), run git as that owner so Git does not stop on "dubious ownership".
    # Keep double quotes out of this command: Windows PowerShell removes them
    # when it passes the command to ssh.
    $deployCmd = 'D=__DIR__; O=$(stat -c %U $D); R=; if [ $(id -u) = 0 ] && [ $O != root ]; then R=''runuser -u ''$O'' --''; fi; $R git -c safe.directory=$D -C $D fetch origin __BRANCH__ && $R git -c safe.directory=$D -C $D checkout -f -B __BRANCH__ origin/__BRANCH__ && $R git -c safe.directory=$D -C $D log -1 --oneline'
    $deployCmd = $deployCmd.Replace('__DIR__', $dir).Replace('__BRANCH__', $branch)
    & $sshExe @sshArgs "$($entry.user)@$($entry.host)" $deployCmd
    if ($LASTEXITCODE -ne 0) { $failed += $name } else { Write-Host "$name deployment complete." }
}
if ($failed.Count) { throw "Deployment failed for $($failed -join ', '). GitHub was already updated." }
