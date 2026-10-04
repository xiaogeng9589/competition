param(
    [Parameter(ValueFromRemainingArguments = $true)]
    [string[]]$ComposeArguments,
    [Alias('d')]
    [switch]$Detach
)

$ErrorActionPreference = 'Stop'
if (-not $ComposeArguments -or $ComposeArguments -notcontains 'up') {
    throw 'Pass Docker Compose arguments, for example: .\scripts\docker-compose.ps1 -f compose.yaml -f compose.dev.yaml up -d --build --watch'
}

$repoRoot = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $repoRoot '.env'
$preferredPort = 3306
if (Test-Path -LiteralPath $envFile -PathType Leaf) {
    $portSetting = Get-Content -LiteralPath $envFile | Where-Object { $_ -match '^\s*MYSQL_HOST_PORT\s*=' } | Select-Object -Last 1
    if ($portSetting -match '^\s*MYSQL_HOST_PORT\s*=\s*(\d+)\s*$') {
        $preferredPort = [int]$Matches[1]
    }
}
if ($preferredPort -lt 1 -or $preferredPort -gt 65535) {
    throw 'MYSQL_HOST_PORT in .env must be between 1 and 65535.'
}

function Test-PortAvailable([int]$Port) {
    $socket = [System.Net.Sockets.Socket]::new(
        [System.Net.Sockets.AddressFamily]::InterNetwork,
        [System.Net.Sockets.SocketType]::Stream,
        [System.Net.Sockets.ProtocolType]::Tcp
    )
    try {
        $socket.Bind([System.Net.IPEndPoint]::new([System.Net.IPAddress]::Loopback, $Port))
        return $true
    } catch [System.Net.Sockets.SocketException] {
        return $false
    } finally {
        $socket.Dispose()
    }
}

$previousPortOverride = $env:MYSQL_HOST_PORT
$hadPortOverride = Test-Path Env:MYSQL_HOST_PORT
$previousMysqlPort = $null
$existingPort = & docker port clinic_mysql 3306/tcp 2>$null
if ($LASTEXITCODE -eq 0 -and $existingPort -match ':(\d+)\s*$') {
    $previousMysqlPort = [int]$Matches[1]
}

try {
    $mysqlHostPort = $preferredPort
    while ($mysqlHostPort -ne $previousMysqlPort -and -not (Test-PortAvailable $mysqlHostPort)) {
        if ($mysqlHostPort -ge 65535) {
            throw 'No available local TCP port remains for MySQL.'
        }
        $mysqlHostPort++
    }

    $env:MYSQL_HOST_PORT = [string]$mysqlHostPort
    Write-Output "Docker MySQL will be available at 127.0.0.1:$mysqlHostPort."
    Push-Location $repoRoot
    try {
        if ($Detach) {
            $upIndex = [Array]::IndexOf($ComposeArguments, 'up')
            if ($upIndex -lt 0) {
                throw 'The -d option can only be used with the up command.'
            }
            $remainingArguments = @($ComposeArguments[0..$upIndex]) + @('-d')
            if ($upIndex + 1 -lt $ComposeArguments.Length) {
                $remainingArguments += $ComposeArguments[($upIndex + 1)..($ComposeArguments.Length - 1)]
            }
            $ComposeArguments = $remainingArguments
        }
        & docker compose @ComposeArguments
        if ($LASTEXITCODE -ne 0) {
            throw "Docker Compose failed with exit code $LASTEXITCODE."
        }
    } finally {
        Pop-Location
    }
} finally {
    if ($hadPortOverride) {
        $env:MYSQL_HOST_PORT = $previousPortOverride
    } else {
        Remove-Item Env:MYSQL_HOST_PORT -ErrorAction SilentlyContinue
    }
}
