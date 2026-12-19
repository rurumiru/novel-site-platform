$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$pg = 'C:\Program Files\PostgreSQL\17\bin\pg_ctl.exe'
& $pg -D .local/pg status | Out-Null
if ($LASTEXITCODE -ne 0) {
    & $pg -D .local/pg -l .local/pg.log -o "-p 55439 -h 127.0.0.1" start
    if ($LASTEXITCODE -ne 0) { throw 'PostgreSQL startup failed' }
}
$php = (Get-Command php).Source
foreach ($task in 'serve --host=127.0.0.1 --port=8137 --tries=1','queue:work --sleep=3 --tries=3','schedule:work') {
    $name = $task.Split(' ')[0].Split(':')[0]
    $file = ".local/$name.pid"
    if (Test-Path $file) {
        $old = [int](Get-Content $file)
        $process = Get-CimInstance Win32_Process -Filter "ProcessId=$old"
        if ($process.Name -eq 'php.exe' -and $process.CommandLine.Contains("artisan $task")) { continue }
    }
    $proc = Start-Process $php -ArgumentList "artisan $task" -WindowStyle Hidden -RedirectStandardOutput ".local/$name.log" -RedirectStandardError ".local/$name.err.log" -PassThru
    $proc.Id | Set-Content $file
}
Start-Sleep -Seconds 2
Invoke-WebRequest http://127.0.0.1:8137/up -UseBasicParsing | Select-Object StatusCode
