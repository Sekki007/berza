# 1-klik Google Play Store Release AAB build za native Android aplikaciju (android-app/)
# Pokreni iz C:\Projekti\berza:
#   .\android-app\build-play-bundle.ps1

$ErrorActionPreference = 'Stop'
$androidApp = $PSScriptRoot
$repoRoot = Split-Path -Parent $androidApp
$legacyAndroid = Join-Path $repoRoot 'mobile\android'
$distDir = Join-Path $androidApp 'dist'

Write-Host '=== KupiTelefon Native Android — Google Play AAB Build ===' -ForegroundColor Green

# 1. Automatski preuzmi postojeci Google Play keystore iz mobile\android ako vec nije u android-app
$targetProps = Join-Path $androidApp 'keystore.properties'
$legacyProps = Join-Path $legacyAndroid 'keystore.properties'

if (-not (Test-Path $targetProps)) {
    if (Test-Path $legacyProps) {
        Write-Host 'Pronadjen postojeci keystore.properties u mobile\android — kopiram...' -ForegroundColor Cyan
        Copy-Item $legacyProps $targetProps -Force

        # Ako je storeFile relativna putanja (npr. keystore/kupitelefon-release.jks), kopiraj i fajl
        $propsLines = Get-Content $targetProps
        foreach ($line in $propsLines) {
            if ($line -match '^\s*storeFile\s*=\s*(.+)$') {
                $storeRel = $Matches[1].Trim()
                $legacyKeystorePath = if ([System.IO.Path]::IsPathRooted($storeRel)) {
                    $storeRel
                } else {
                    Join-Path $legacyAndroid $storeRel
                }
                $targetKeystorePath = if ([System.IO.Path]::IsPathRooted($storeRel)) {
                    $storeRel
                } else {
                    Join-Path $androidApp $storeRel
                }
                if ((Test-Path $legacyKeystorePath) -and (-not (Test-Path $targetKeystorePath))) {
                    $targetKeystoreDir = Split-Path -Parent $targetKeystorePath
                    if (-not (Test-Path $targetKeystoreDir)) {
                        New-Item -ItemType Directory -Path $targetKeystoreDir -Force | Out-Null
                    }
                    Copy-Item $legacyKeystorePath $targetKeystorePath -Force
                    Write-Host "Kopiran release keystore: $targetKeystorePath" -ForegroundColor Cyan
                }
            }
        }
    } else {
        Write-Error @"
Nema keystore.properties ni u android-app\ ni u mobile\android\!
Kopiraj svoj Google Play keystore (.jks) i keystore.properties u:
  $androidApp
"@
        exit 1
    }
}

# 2. Ako postoji Firebase google-services.json u mobile\android\app, kopiraj ga za Push notifikacije
$targetGoogleServices = Join-Path $androidApp 'app\google-services.json'
$legacyGoogleServices = Join-Path $legacyAndroid 'app\google-services.json'
if ((-not (Test-Path $targetGoogleServices)) -and (Test-Path $legacyGoogleServices)) {
    Copy-Item $legacyGoogleServices $targetGoogleServices -Force
    Write-Host 'Kopiran Firebase google-services.json za Push notifikacije.' -ForegroundColor Cyan
}

# 3. Podesi putanje bez '!' u Windows korisnickom imenu (npr. daki!)
$env:JAVA_HOME = if ($env:JAVA_HOME) { $env:JAVA_HOME } else { 'C:\Program Files\Android\Android Studio\jbr' }
$env:GRADLE_USER_HOME = if ($env:GRADLE_USER_HOME) { $env:GRADLE_USER_HOME } else { 'C:\gradle-home' }
$env:ANDROID_HOME = if ($env:ANDROID_HOME) { $env:ANDROID_HOME } else { 'C:\Android\Sdk' }
$env:ANDROID_SDK_ROOT = $env:ANDROID_HOME

if (-not (Test-Path $env:JAVA_HOME)) {
    Write-Warning "JAVA_HOME ($env:JAVA_HOME) nije pronadjen — proverite putanju do Android Studio JDK-a."
}

# Izvuci versionName iz app/build.gradle.kts za lepo ime fajla
$gradleText = Get-Content (Join-Path $androidApp 'app\build.gradle.kts') -Raw
$versionName = 'release'
if ($gradleText -match 'versionName\s*=\s*"([^"]+)"') {
    $versionName = $Matches[1]
}

# 4. Izgradi potpisan Google Play App Bundle (.aab)
Push-Location $androidApp
try {
    Write-Host "Gradim potpisan Release AAB (v$versionName)..." -ForegroundColor Yellow
    .\gradlew.bat bundleRelease --no-daemon
    if ($LASTEXITCODE -ne 0) {
        throw "Gradle bundleRelease je pao sa exit code $LASTEXITCODE"
    }
} finally {
    Pop-Location
}

$sourceBundle = Join-Path $androidApp 'app\build\outputs\bundle\release\app-release.aab'
if (-not (Test-Path $sourceBundle)) {
    Write-Error "Nije pronadjen izlazni AAB fajl: $sourceBundle"
    exit 1
}

if (-not (Test-Path $distDir)) {
    New-Item -ItemType Directory -Path $distDir -Force | Out-Null
}

$outName = "KupiTelefon-v$versionName.aab"
$outPath = Join-Path $distDir $outName
Copy-Item $sourceBundle $outPath -Force

$sizeMb = [Math]::Round((Get-Item $outPath).Length / 1MB, 2)
Write-Host ''
Write-Host '======================================================' -ForegroundColor Green
Write-Host "SPREMNO ZA GOOGLE PLAY CONSOLE!" -ForegroundColor Green
Write-Host "Fajl: $outPath ($sizeMb MB)" -ForegroundColor White
Write-Host 'U Google Play Console -> Production -> Create new release' -ForegroundColor Cyan
Write-Host 'prevuci ovaj .aab fajl i klikni Submit!' -ForegroundColor Cyan
Write-Host '======================================================' -ForegroundColor Green

# Otvori folder sa gotovim .aab fajlom u Windows Explorer-u
Start-Process explorer.exe -ArgumentList "/select,`"$outPath`""
