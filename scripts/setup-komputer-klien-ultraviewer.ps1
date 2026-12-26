# =====================================================================
# Setup komputer klien: SELALU HIDUP + UltraViewer jalan otomatis
# Untuk Windows 10/11
#
# Cara pakai di komputer klien:
#   1. Salin file ini ke komputer klien (misal ke Desktop).
#   2. Klik kanan file -> "Run with PowerShell as administrator"
#      (atau buka PowerShell as admin lalu jalankan perintah di bawah).
#      Jendela UAC muncul -> pilih Yes.
#   3. Tunggu sampai muncul ringkasan "SELESAI".
#
# Skrip ini HANYA mengatur:
#   - Daya: PC tidak pernah sleep/hibernate, layar tidak pernah mati
#   - Service UltraViewer jadi Automatic + berjalan
#   - UltraViewer otomatis dibuka saat login
#   - Firewall izinkan UltraViewer (kalau aturannya belum ada)
# Tidak ada data yang dikirim keluar, tidak ada yang dihapus.
# =====================================================================

# --- 1. Minta izin Administrator (self-elevation) --------------------
$id = [Security.Principal.WindowsIdentity]::GetCurrent()
$isAdmin = (New-Object Security.Principal.WindowsPrincipal($id)).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) {
    Write-Host "Meminta izin administrator..." -ForegroundColor Yellow
    Start-Process powershell.exe -Verb RunAs -ArgumentList "-NoProfile -ExecutionPolicy Bypass -File `"$PSCommandPath`""
    exit
}

Write-Host "=== SETUP KOMPUTER KLIEN: SELALU HIDUP + ULTRAVIEWER ===" -ForegroundColor Cyan

# --- 2. Daya: tidak pernah tidur / layar tidak pernah mati -----------
Write-Host "[1/4] Mengatur daya (tidak pernah sleep/hibernate)..."
powercfg /change standby-timeout-ac 0
powercfg /change standby-timeout-dc 0
powercfg /change monitor-timeout-ac 0
powercfg /change monitor-timeout-dc 0
powercfg /change hibernate-timeout-ac 0
powercfg /change hibernate-timeout-dc 0
powercfg /change disk-timeout-ac 0
powercfg /change disk-timeout-dc 0
# Matikan "tidur terjadwal" bila skrip kebijakan pernah menyalakannya
powercfg /waketimers 2>$null | Out-Null

# --- 3. Service UltraViewer: Automatic + berjalan --------------------
Write-Host "[2/4] Menyiapkan service UltraViewer..."
$svc = Get-Service -Name "UltraViewService" -ErrorAction SilentlyContinue
if ($svc) {
    Set-Service -Name "UltraViewService" -StartupType Automatic
    Start-Service -Name "UltraViewService" -ErrorAction SilentlyContinue
    Write-Host "      Service UltraViewService -> Automatic + berjalan."
} else {
    Write-Host "      ! Service UltraViewService tidak ditemukan." -ForegroundColor Yellow
    Write-Host "        UltraViewer kemungkinan belum terpasang di komputer ini." -ForegroundColor Yellow
}

# --- 4. UltraViewer otomatis saat login ------------------------------
Write-Host "[3/4] Mendaftarkan UltraViewer ke startup login..."
$uvExe = @(
    "${env:ProgramFiles}\UltraViewer\ultraviewer_desktop.exe",
    "${env:ProgramFiles(x86)}\UltraViewer\ultraviewer_desktop.exe",
    "${env:LOCALAPPDATA}\Programs\UltraViewer\ultraviewer_desktop.exe"
) | Where-Object { Test-Path $_ } | Select-Object -First 1

if ($uvExe) {
    New-ItemProperty -Path "HKCU:\Software\Microsoft\Windows\CurrentVersion\Run" `
        -Name "UltraViewer" -Value "`"$uvExe`"" -PropertyType String -Force | Out-Null
    Write-Host "      Terdaftar: $uvExe"
} else {
    Write-Host "      ! File ultraviewer_desktop.exe tidak ditemukan." -ForegroundColor Yellow
}

# --- 5. Firewall: izinkan UltraViewer (kalau belum ada) --------------
Write-Host "[4/4] Memeriksa firewall..."
$uvRules = Get-NetFirewallApplicationFilter -ErrorAction SilentlyContinue |
    Where-Object { $_.Program -like "*UltraViewer*" }
if ($uvRules) {
    Write-Host "      Aturan firewall UltraViewer sudah ada."
} elseif ($uvExe) {
    New-NetFirewallRule -DisplayName "UltraViewer (remote klien)" -Direction Inbound -Action Allow `
        -Program $uvExe -Profile Any -Enabled True | Out-Null
    Write-Host "      Aturan firewall baru dibuat untuk UltraViewer."
} else {
    Write-Host "      ! Tidak ada exe UltraViewer, aturan firewall tidak dibuat." -ForegroundColor Yellow
}

# --- 6. Ringkasan / verifikasi ---------------------------------------
Write-Host ""
Write-Host "=== HASIL ===" -ForegroundColor Cyan
$scheme = powercfg /getactivescheme
Write-Host "Skema daya : $scheme"
Write-Host "Sleep      : AC=$(powercfg /query SCHEME_CURRENT SUB_SLEEP STANDBYIDLE | Select-String 'Current AC Power Setting Index' | ForEach-Object { $_.Line.Split(':')[1].Trim() })  (0 = tidak pernah)"
$svcNow = Get-Service -Name "UltraViewService" -ErrorAction SilentlyContinue
if ($svcNow) { Write-Host "Service    : $($svcNow.Status) / $($svcNow.StartType)" }
$runNow = (Get-ItemProperty "HKCU:\Software\Microsoft\Windows\CurrentVersion\Run" -ErrorAction SilentlyContinue).UltraViewer
if ($runNow) { Write-Host "Startup    : $runNow" }
$proc = Get-Process -Name "UltraViewer_Desktop" -ErrorAction SilentlyContinue
if (-not $proc) {
    Write-Host "UltraViewer belum berjalan -> membuka sekarang..." -ForegroundColor Yellow
    if ($uvExe) { Start-Process $uvExe }
}
Write-Host ""
Write-Host "SELESAI. Komputer klien kini selalu hidup dan UltraViewer siap diakses dari jauh." -ForegroundColor Green
Write-Host "Catatan: untuk akses tanpa orang di depan, buka UltraViewer -> Options -> Security -> isi Password, lalu centang opsi agar password diingat."
Write-Host "Tekan Enter untuk menutup..."
[void][System.Console]::ReadLine()
