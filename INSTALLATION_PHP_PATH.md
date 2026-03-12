# 🔧 Installation de PHP dans le PATH système Windows

## 📋 **Problème rencontré**
```
php : Le terme 'php' n'est pas reconnu comme nom d'applet de commande, fonction, fichier de script ou programme exécutable.
```

Cette erreur indique que PHP n'est pas accessible depuis la ligne de commande car il n'est pas dans le PATH système.

## 🚀 **Solution 1 : Ajouter PHP au PATH système (Recommandé)**

### **Étape 1 : Localiser PHP dans WampServer**
1. Ouvrez l'Explorateur Windows
2. Naviguez vers votre installation WampServer : `C:\wamp64\`
3. Allez dans le dossier `bin\php\`
4. Vous verrez plusieurs versions de PHP (ex: `php8.1.0`, `php8.2.0`)
5. Choisissez la version que vous utilisez (généralement la plus récente)
6. Copiez le chemin complet, par exemple : `C:\wamp64\bin\php\php8.2.0`

### **Étape 2 : Ajouter au PATH système**

#### **Méthode A : Interface graphique (Plus facile)**
1. **Ouvrir les Paramètres système :**
   - Clic droit sur "Ce PC" → "Propriétés"
   - Ou tapez `sysdm.cpl` dans la barre de recherche Windows

2. **Accéder aux Variables d'environnement :**
   - Cliquez sur "Paramètres système avancés"
   - Cliquez sur "Variables d'environnement..."

3. **Modifier la variable PATH :**
   - Dans "Variables système", trouvez "Path" et cliquez "Modifier..."
   - Cliquez "Nouveau"
   - Ajoutez le chemin PHP : `C:\wamp64\bin\php\php8.2.0`
   - Cliquez "OK" sur toutes les fenêtres

#### **Méthode B : PowerShell (Plus rapide)**
```powershell
# Ouvrir PowerShell en tant qu'administrateur
# Ajouter PHP au PATH (remplacez par votre version)
$phpPath = "C:\wamp64\bin\php\php8.2.0"
$currentPath = [Environment]::GetEnvironmentVariable("Path", "Machine")
[Environment]::SetEnvironmentVariable("Path", "$currentPath;$phpPath", "Machine")
```

### **Étape 3 : Vérifier l'installation**
1. **Fermer tous les terminaux/PowerShell ouverts**
2. **Ouvrir un nouveau PowerShell**
3. **Tester PHP :**
```powershell
php --version
```

Vous devriez voir quelque chose comme :
```
PHP 8.2.0 (cli) (built: Dec  7 2022 17:12:19) (ZTS Visual C++ 2019 x64)
```

## 🚀 **Solution 2 : Utiliser le chemin complet (Temporaire)**

Si vous ne voulez pas modifier le PATH, utilisez le chemin complet :

```powershell
# Au lieu de :
php -S localhost:8080

# Utilisez :
C:\wamp64\bin\php\php8.2.0\php.exe -S localhost:8080
```

## 🚀 **Solution 3 : Créer un alias PowerShell**

Créez un profil PowerShell avec un alias :

```powershell
# Créer/éditer le profil PowerShell
notepad $PROFILE

# Ajouter cette ligne dans le fichier :
Set-Alias -Name php -Value "C:\wamp64\bin\php\php8.2.0\php.exe"

# Sauvegarder et recharger le profil
. $PROFILE
```

## 🛠️ **Résolution des erreurs courantes**

### **Erreur : "php.exe n'est pas reconnu"**
- Vérifiez que le chemin est correct
- Redémarrez votre terminal après modification du PATH
- Vérifiez que `php.exe` existe dans le dossier

### **Erreur : "Access denied" lors de la modification du PATH**
- Ouvrez PowerShell en tant qu'administrateur
- Ou utilisez l'interface graphique avec des droits admin

### **Erreur : "Multiple PHP versions"**
- Choisissez une seule version dans le PATH
- Ou créez des alias pour chaque version :
```powershell
Set-Alias -Name php81 -Value "C:\wamp64\bin\php\php8.1.0\php.exe"
Set-Alias -Name php82 -Value "C:\wamp64\bin\php\php8.2.0\php.exe"
```

## 🎯 **Test complet de l'installation**

Une fois PHP installé dans le PATH, testez :

```powershell
# Vérifier la version
php --version

# Tester un serveur local
cd C:\wamp64\www\MiamMenu
php -S localhost:8080

# Tester l'exécution d'un script
php -r "echo 'PHP fonctionne !'"
```

## 📝 **Script automatique d'installation**

Créez un fichier `install_php_path.bat` :

```batch
@echo off
echo Installation de PHP dans le PATH...

REM Détecter la version PHP la plus récente
for /f "delims=" %%i in ('dir "C:\wamp64\bin\php\php*" /b /ad-h /o-n') do (
    set "LATEST_PHP=%%i"
    goto :found
)

:found
set "PHP_PATH=C:\wamp64\bin\php\%LATEST_PHP%"
echo Version détectée: %LATEST_PHP%
echo Chemin: %PHP_PATH%

REM Ajouter au PATH
setx PATH "%PATH%;%PHP_PATH%" /M

echo PHP ajouté au PATH système !
echo Redémarrez votre terminal pour utiliser 'php'
pause
```

## 🔍 **Vérification finale**

Après installation, vous devriez pouvoir :

1. **Utiliser PHP en ligne de commande :**
```powershell
php --version
php -m  # Voir les modules installés
```

2. **Lancer un serveur de développement :**
```powershell
cd C:\wamp64\www\MiamMenu
php -S localhost:8080
```

3. **Exécuter des scripts PHP :**
```powershell
php admin/diagnostic.php
```

## 🎉 **Avantages après installation**

✅ **Commandes PHP disponibles partout**
✅ **Serveur de développement intégré**
✅ **Outils Composer accessibles**
✅ **Scripts d'automatisation possibles**
✅ **Débogage plus facile**

## 🚨 **Important**

- **Redémarrez toujours** votre terminal après modification du PATH
- **Choisissez une seule version** PHP pour éviter les conflits
- **Testez immédiatement** après installation
- **Sauvegardez** votre PATH avant modification

---

💡 **Astuce :** Une fois PHP installé dans le PATH, vous pourrez utiliser tous les outils PHP modernes comme Composer, PHPUnit, etc., directement depuis n'importe quel dossier !
