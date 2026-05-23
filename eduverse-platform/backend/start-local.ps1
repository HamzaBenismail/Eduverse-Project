param(
    [string]$HostName = "127.0.0.1",
    [int]$Port = 8000
)

Set-Location $PSScriptRoot

php `
    -d upload_max_filesize=25M `
    -d post_max_size=30M `
    -d memory_limit=512M `
    -d max_execution_time=240 `
    artisan serve --host=$HostName --port=$Port
