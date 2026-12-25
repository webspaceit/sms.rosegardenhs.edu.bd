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
$names = if ($Target -eq 'both') { @('shared', 'vps') } else { @($Target) }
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
    $sshArgs = @()
    if ($entry.keyFile) { $sshArgs += @('-i', [Environment]::ExpandEnvironmentVariables([string]$entry.keyFile)) }
    if ($entry.port) { $sshArgs += @('-p', [string]$entry.port) }
    $sshArgs += "$($entry.user)@$($entry.host)"
    $sshArgs += "cd '$($entry.path)' && git pull --ff-only origin '$branch'"
    & ssh @sshArgs
    if ($LASTEXITCODE -ne 0) { $failed += $name } else { Write-Host "$name deployment complete." }
}
if ($failed.Count) { throw "Deployment failed for $($failed -join ', '). GitHub was already updated." }
