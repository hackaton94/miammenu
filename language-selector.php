<?php
/**
 * Page de sélection de langue - MiamMenu v2.0
 * Permet de choisir la langue avant connexion/inscription
 */

require_once 'includes/language.php';

// Traitement de la sélection de langue
if (isset($_GET['lang'])) {
    $selected_lang = $_GET['lang'];
    if (setLanguage($selected_lang)) {
        // Redirection vers la page demandée ou vers la connexion par défaut
        $redirect_page = isset($_GET['redirect']) ? $_GET['redirect'] : 'admin/login.php';
        header('Location: ' . $redirect_page);
        exit;
    }
}

// Si une langue est déjà sélectionnée, rediriger vers la page demandée
if (isset($_GET['redirect'])) {
    $redirect_page = $_GET['redirect'];
    if (isset($_SESSION['language'])) {
        header('Location: ' . $redirect_page);
        exit;
    }
}

$current_lang = getCurrentLanguage();
?>

<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MiamMenu - Choose Language / Choisir la langue</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
    
    <!-- CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --primary-hover: #5b5bf6;
            --secondary-color: #f1f5f9;
            --accent-color: #10b981;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --border-color: #e2e8f0;
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --radius-lg: 12px;
            --gradient-primary: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-primary);
        }
        
        .language-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--radius-lg);
            padding: 3rem;
            box-shadow: var(--shadow-lg);
            text-align: center;
            max-width: 500px;
            width: 90%;
            animation: fadeInUp 0.6s ease;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .logo {
            font-size: 2.5rem;
            font-weight: 700;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
        }
        
        .subtitle {
            color: var(--text-secondary);
            font-size: 1.1rem;
            margin-bottom: 3rem;
            line-height: 1.6;
        }
        
        .language-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .language-option {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 2rem 1.5rem;
            background: white;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-lg);
            text-decoration: none;
            color: var(--text-primary);
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        
        .language-option::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(99, 102, 241, 0.1), transparent);
            transition: left 0.5s;
        }
        
        .language-option:hover::before {
            left: 100%;
        }
        
        .language-option:hover {
            border-color: var(--primary-color);
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .language-flag {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .language-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .language-native {
            font-size: 0.9rem;
            color: var(--text-secondary);
        }
        
        .continue-info {
            background: var(--secondary-color);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            margin-top: 2rem;
            border-left: 4px solid var(--primary-color);
        }
        
        .continue-info i {
            color: var(--primary-color);
            margin-right: 0.5rem;
        }
        
        .continue-info p {
            margin: 0;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .language-container {
                padding: 2rem;
                margin: 1rem;
            }
            
            .language-options {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .language-option {
                padding: 1.5rem;
            }
            
            .language-flag {
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="language-container">
        <div class="logo">
            <i class="fas fa-utensils"></i>
            MiamMenu
        </div>
        
        <p class="subtitle">
            Welcome! Please choose your preferred language.<br>
            Bienvenue ! Veuillez choisir votre langue préférée.
        </p>
        
        <div class="language-options">
            <a href="?lang=fr<?php echo isset($_GET['redirect']) ? '&redirect=' . urlencode($_GET['redirect']) : ''; ?>" 
               class="language-option" 
               onclick="setLanguageAndRedirect('fr')">
                <div class="language-flag">🇫🇷</div>
                <div class="language-name">Français</div>
                <div class="language-native">French</div>
            </a>
            
            <a href="?lang=en<?php echo isset($_GET['redirect']) ? '&redirect=' . urlencode($_GET['redirect']) : ''; ?>" 
               class="language-option"
               onclick="setLanguageAndRedirect('en')">
                <div class="language-flag">🇺🇸</div>
                <div class="language-name">English</div>
                <div class="language-native">Anglais</div>
            </a>
        </div>
        
        <div class="continue-info">
            <p>
                <i class="fas fa-info-circle"></i>
                You can change the language later in your account settings.<br>
                Vous pourrez changer la langue plus tard dans les paramètres de votre compte.
            </p>
        </div>
    </div>
    
    <script>
        function setLanguageAndRedirect(lang) {
            // Stocker la langue dans localStorage pour persistance
            localStorage.setItem('preferred_language', lang);
            
            // Animation de confirmation
            const option = event.currentTarget;
            option.style.transform = 'scale(0.95)';
            option.style.background = 'var(--primary-color)';
            option.style.color = 'white';
            
            setTimeout(() => {
                option.style.transform = 'scale(1.05)';
            }, 100);
            
            // Redirection après animation
            setTimeout(() => {
                window.location.href = option.href;
            }, 300);
            
            return false;
        }
        
        // Animation d'entrée pour les options
        document.addEventListener('DOMContentLoaded', function() {
            const options = document.querySelectorAll('.language-option');
            options.forEach((option, index) => {
                option.style.opacity = '0';
                option.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    option.style.transition = 'all 0.5s ease';
                    option.style.opacity = '1';
                    option.style.transform = 'translateY(0)';
                }, index * 200 + 300);
            });
        });
    </script>
</body>
</html>
