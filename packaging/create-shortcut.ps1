$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$desktop = [Environment]::GetFolderPath('Desktop')
$shell = New-Object -ComObject WScript.Shell
$link = $shell.CreateShortcut((Join-Path $desktop 'Glamour Stitch.lnk'))

$link.TargetPath = Join-Path $root 'GlamourStitch.vbs'
$link.WorkingDirectory = $root

$icon = Join-Path $root 'icon.ico'
if (Test-Path $icon) {
	$link.IconLocation = "$icon,0"
}

$link.Save()