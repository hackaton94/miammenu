# Script PowerShell pour installer PHP dans le PATH système
# MiamMenu - Installation automatique PHP PATH
# Exécuter en tant qu'administrateur

Write-Host "🔧 Installation de PHP dans le PATH système Windows" -ForegroundColor Cyan
Write-Host "=" * 60 -ForegroundColor Gray

# Vérifier les droits administrateur
if (-NOT ([Security.Principal.WindowsPrincipal] [Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole] "Administrator")) {
    Write-Host "❌ Ce script doit être exécuté en tant qu'administrateur !" -ForegroundColor Red
    Write-Host "Clic droit sur PowerShell → 'Exécuter en tant qu'administrateur'" -ForegroundColor Yellow
    pause
    exit 1
}

# Détecter WampServer
$wampPath = "C:\wamp64"
if (-not (Test-Path $wampPath)) {
    Write-Host "❌ WampServer non trouvé dans $wampPath" -ForegroundColor Red
    $wampPath = Read-Host "Entrez le chemin de votre installation WampServer"
    if (-not (Test-Path $wampPath)) {
        Write-Host "❌ Chemin invalide !" -ForegroundColor Red
        pause
        exit 1
    }
}

Write-Host "✅ WampServer trouvé : $wampPath" -ForegroundColor Green

# Détecter les versions PHP disponibles
$phpBinPath = Join-Path $wampPath "bin\php"
if (-not (Test-Path $phpBinPath)) {
    Write-Host "❌ Dossier PHP non trouvé : $phpBinPath" -ForegroundColor Red
    pause
    exit 1
}

$phpVersions = Get-ChildItem $phpBinPath -Directory | Where-Object { $_.Name -like "php*" } | Sort-Object Name -Descending

if ($phpVersions.Count -eq 0) {
    Write-Host "❌ Aucune version PHP trouvée !" -ForegroundColor Red
    pause
    exit 1
}

Write-Host "📋 Versions PHP disponibles :" -ForegroundColor Cyan
for ($i = 0; $i -lt $phpVersions.Count; $i++) {
    $version = $phpVersions[$i].Name
    $phpExe = Join-Path $phpVersions[$i].FullName "php.exe"
    $status = if (Test-Path $phpExe) { "✅" } else { "❌" }
    Write-Host "  [$i] $status $version" -ForegroundColor White
}

# Sélection de la version
Write-Host ""
$selection = Read-Host "Choisissez une version (0-$($phpVersions.Count-1)) ou appuyez sur Entrée pour la plus récente"

if ([string]::IsNullOrEmpty($selection)) {
    $selectedVersion = $phpVersions[0]
} else {
    try {
        $index = [int]$selection
        if ($index -ge 0 -and $index -lt $phpVersions.Count) {
            $selectedVersion = $phpVersions[$index]
        } else {
            throw "Index invalide"
        }
    } catch {
        Write-Host "❌ Sélection invalide, utilisation de la version la plus récente" -ForegroundColor Yellow
        $selectedVersion = $phpVersions[0]
    }
}

$phpPath = $selectedVersion.FullName
$phpExe = Join-Path $phpPath "php.exe"

Write-Host "🎯 Version sélectionnée : $($selectedVersion.Name)" -ForegroundColor Green
Write-Host "📁 Chemin : $phpPath" -ForegroundColor White

# Vérifier que php.exe existe
if (-not (Test-Path $phpExe)) {
    Write-Host "❌ php.exe non trouvé dans $phpPath" -ForegroundColor Red
    pause
    exit 1
}

# Vérifier si PHP est déjà dans le PATH
$currentPath = [Environment]::GetEnvironmentVariable("Path", "Machine")
if ($currentPath -like "*$phpPath*") {
    Write-Host "⚠️  PHP semble déjà être dans le PATH" -ForegroundColor Yellow
    $overwrite = Read-Host "Voulez-vous continuer quand même ? (o/N)"
    if ($overwrite -ne "o" -and $overwrite -ne "O") {
        Write-Host "❌ Installation annulée" -ForegroundColor Red
        pause
        exit 0
    }
}

# Sauvegarder le PATH actuel
$backupFile = Join-Path $env:TEMP "path_backup_$(Get-Date -Format 'yyyyMMdd_HHmmss').txt"
$currentPath | Out-File -FilePath $backupFile -Encoding UTF8
Write-Host "💾 PATH sauvegardé dans : $backupFile" -ForegroundColor Blue

# Ajouter PHP au PATH
try {
    Write-Host "🔄 Ajout de PHP au PATH système..." -ForegroundColor Yellow
    
    # Nettoyer les anciens chemins PHP de WampServer
    $cleanPath = $currentPath -split ";" | Where-Object { 
        $_ -notlike "*wamp*php*" -and $_ -ne "" 
    } | Select-Object -Unique
    
    # Ajouter le nouveau chemin PHP
    $newPath = ($cleanPath + $phpPath) -join ";"
    
    [Environment]::SetEnvironmentVariable("Path", $newPath, "Machine")
    
    Write-Host "✅ PHP ajouté au PATH avec succès !" -ForegroundColor Green
    
} catch {
    Write-Host "❌ Erreur lors de l'ajout au PATH : $($_.Exception.Message)" -ForegroundColor Red
    Write-Host "📄 PATH sauvegardé dans : $backupFile" -ForegroundColor Blue
    pause
    exit 1
}

# Test de l'installation
Write-Host ""
Write-Host "🧪 Test de l'installation..." -ForegroundColor Cyan

# Créer un nouveau processus pour tester PHP
$testResult = Start-Process -FilePath "php" -ArgumentList "--version" -Wait -PassThru -NoNewWindow -RedirectStandardOutput "$env:TEMP\php_test.txt" -RedirectStandardError "$env:TEMP\php_error.txt" 2>$null

if ($testResult.ExitCode -eq 0) {
    $phpVersion = Get-Content "$env:TEMP\php_test.txt" -First 1
    Write-Host "✅ PHP installé avec succès !" -ForegroundColor Green
    Write-Host "📋 Version : $phpVersion" -ForegroundColor White
} else {
    Write-Host "⚠️  Test automatique échoué, mais PHP devrait fonctionner après redémarrage du terminal" -ForegroundColor Yellow
}

# Nettoyage
Remove-Item "$env:TEMP\php_test.txt" -ErrorAction SilentlyContinue
Remove-Item "$env:TEMP\php_error.txt" -ErrorAction SilentlyContinue

# Instructions finales
Write-Host ""
Write-Host "🎉 Installation terminée !" -ForegroundColor Green
Write-Host "=" * 60 -ForegroundColor Gray
Write-Host "📝 Instructions importantes :" -ForegroundColor Cyan
Write-Host "  1. Fermez TOUS les terminaux/PowerShell ouverts" -ForegroundColor White
Write-Host "  2. Ouvrez un nouveau PowerShell" -ForegroundColor White
Write-Host "  3. Testez avec : php --version" -ForegroundColor White
Write-Host "  4. Lancez votre serveur : php -S localhost:8080" -ForegroundColor White
Write-Host ""
Write-Host "🔧 Commandes utiles :" -ForegroundColor Cyan
Write-Host "  php --version          # Voir la version PHP" -ForegroundColor Gray
Write-Host "  php -m                 # Voir les modules installés" -ForegroundColor Gray
Write-Host "  php -S localhost:8080  # Lancer un serveur de dev" -ForegroundColor Gray
Write-Host ""
Write-Host "💾 Sauvegarde PATH : $backupFile" -ForegroundColor Blue
Write-Host ""

pause
