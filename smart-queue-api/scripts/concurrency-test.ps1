param(
    [switch]$Naive,
    [int]$Customers = 20,
    [int]$Workers = 10
)

Set-Location (Split-Path $PSScriptRoot -Parent)

php artisan migrate:fresh --force | Out-Null
if ($LASTEXITCODE -ne 0) { Write-Host "migrate:fresh uğursuz oldu. DB işləyir? (docker compose up -d db)" -ForegroundColor Red; exit 1 }

php artisan queue:seed $Customers | Out-Null
if ($LASTEXITCODE -ne 0) { Write-Host "queue:seed uğursuz oldu." -ForegroundColor Red; exit 1 }

$tmp = Join-Path $env:TEMP 'queue-concurrency-test'
New-Item -ItemType Directory -Force $tmp | Out-Null
Remove-Item "$tmp\*" -Force -ErrorAction SilentlyContinue

# bütün proseslər bu vaxtda eyni anda başlayacaq
$at = [DateTimeOffset]::UtcNow.AddSeconds(10).ToUnixTimeMilliseconds()
$mode = if ($Naive) { 'NAIVE (kilidsiz)' } else { 'DÜZGÜN (lock + transaction)' }
Write-Host "$Workers paralel proses, $Customers müştəri, rejim: $mode"
Write-Host "Proseslər hazırlanır, ~10 saniyə gözləyin..."

$procs = 1..$Workers | ForEach-Object {
    $cmdArgs = @('artisan', 'queue:call-next', "--at=$at")
    if ($Naive) { $cmdArgs += '--naive' }

    Start-Process -FilePath 'php' -ArgumentList $cmdArgs -NoNewWindow -PassThru `
        -RedirectStandardOutput "$tmp\w$_.out" -RedirectStandardError "$tmp\w$_.err"
}
$procs | Wait-Process

$errors = Get-Content "$tmp\*.err" -ErrorAction SilentlyContinue | Where-Object { $_ }
if ($errors) {
    Write-Host "`nXətalar:" -ForegroundColor Red
    $errors | Select-Object -First 10
}

$called = Get-Content "$tmp\*.out" -ErrorAction SilentlyContinue | Where-Object { $_ -like 'CALLED:*' }
Write-Host "`nNəticə:"
$called | Group-Object | Sort-Object { [int]($_.Name -replace 'CALLED:', '') } | Format-Table Name, Count -AutoSize

$dups = @($called | Group-Object | Where-Object Count -gt 1)
Write-Host ("Çağırış sayı: {0} | Fərqli müştəri: {1} | Təkrar çağırılan: {2}" -f `
    @($called).Count, @($called | Select-Object -Unique).Count, $dups.Count)

if ($dups.Count -eq 0) { Write-Host "OK: heç bir müştəri iki dəfə çağırılmayıb" -ForegroundColor Green }
else { Write-Host "XƏTA: eyni müştəri bir neçə dəfə çağırılıb" -ForegroundColor Red }
