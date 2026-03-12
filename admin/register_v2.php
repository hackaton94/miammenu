<?php
/**
 * Inscription Restaurateur avec Code de Validation
 * MiamMenu v2.0 - Sécurité Avancée
 */

session_start();
require_once '../config/config.php';
require_once '../includes/functions.php';
require_once '../includes/superadmin_auth.php';

// Redirection si déjà connecté
if (isset($_SESSION['restaurant_id'])) {
    header('Location: index.php');
    exit;
}

$error_message = '';
$success_message = '';
$step = 1; // Étape 1: Validation du code, Étape 2: Formulaire d'inscription

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['validate_code'])) {
        // Étape 1: Validation du code
        $code = trim($_POST['registration_code'] ?? '');
        
        if (empty($code)) {
            $error_message = 'Veuillez entrer votre code d\'accès.';
        } else {
            $validation = validate_restaurant_code($code);
            if ($validation['valid']) {
                $step = 2;
                $_SESSION['temp_registration_code'] = $code;
            } else {
                $error_message = $validation['message'];
            }
        }
    } elseif (isset($_POST['register'])) {
        // Étape 2: Inscription complète
        $data = [
            'registration_code' => $_SESSION['temp_registration_code'] ?? '',
            'name' => trim($_POST['name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'city' => trim($_POST['city'] ?? ''),
            'country' => trim($_POST['country'] ?? 'Côte d\'Ivoire'),
            'password' => $_POST['password'] ?? '',
            'confirm_password' => $_POST['confirm_password'] ?? ''
        ];
        
        // Validation des données
        $validation_errors = [];
        
        if (empty($data['name'])) {
            $validation_errors[] = 'Le nom du restaurant est requis.';
        }
        
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $validation_errors[] = 'Une adresse email valide est requise.';
        }
        
        if (empty($data['password']) || strlen($data['password']) < 6) {
            $validation_errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
        }
        
        if ($data['password'] !== $data['confirm_password']) {
            $validation_errors[] = 'Les mots de passe ne correspondent pas.';
        }
        
        if (empty($validation_errors)) {
            $result = register_restaurant_with_code($data);
            if ($result['success']) {
                $success_message = $result['message'];
                unset($_SESSION['temp_registration_code']);
                $step = 3; // Étape de confirmation
            } else {
                $error_message = $result['message'];
            }
        } else {
            $error_message = implode('<br>', $validation_errors);
        }
    }
}

// Si on a un code en session, passer à l'étape 2
if (isset($_SESSION['temp_registration_code']) && $step === 1) {
    $step = 2;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Restaurateur - MiamMenu</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #333;
        }
        
        .registration-container {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            width: 100%;
            max-width: 600px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            margin: 2rem;
        }
        
        .logo-section {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .logo-icon {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 1rem;
        }
        
        .app-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(45deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
        }
        
        .step {
            display: flex;
            align-items: center;
            margin: 0 1rem;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin-right: 0.5rem;
        }
        
        .step.active .step-number {
            background: #667eea;
            color: white;
        }
        
        .step.completed .step-number {
            background: #10b981;
            color: white;
        }
        
        .step.inactive .step-number {
            background: #e5e7eb;
            color: #9ca3af;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #374151;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 1rem 2rem;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }
        
        .btn-outline {
            background: transparent;
            color: #667eea;
            border: 2px solid #667eea;
        }
        
        .btn-outline:hover {
            background: #667eea;
            color: white;
        }
        
        .btn-full {
            width: 100%;
        }
        
        .error-message {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .success-message {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .info-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .back-link {
            text-align: center;
            margin-top: 2rem;
        }
        
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .registration-container {
                margin: 1rem;
                padding: 2rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .step {
                margin: 0 0.5rem;
            }
            
            .step-text {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="registration-container">
        <div class="logo-section">
            <div class="logo-icon">
                <i class="fas fa-utensils"></i>
            </div>
            <h1 class="app-title">MiamMenu</h1>
            <p>Inscription Restaurateur</p>
        </div>
        
        <div class="step-indicator">
            <div class="step <?php echo $step >= 1 ? ($step > 1 ? 'completed' : 'active') : 'inactive'; ?>">
                <div class="step-number">1</div>
                <span class="step-text">Code d'accès</span>
            </div>
            <div class="step <?php echo $step >= 2 ? ($step > 2 ? 'completed' : 'active') : 'inactive'; ?>">
                <div class="step-number">2</div>
                <span class="step-text">Informations</span>
            </div>
            <div class="step <?php echo $step >= 3 ? 'active' : 'inactive'; ?>">
                <div class="step-number">3</div>
                <span class="step-text">Confirmation</span>
            </div>
        </div>
        
        <?php if ($error_message): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($step === 1): ?>
            <!-- Étape 1: Validation du code -->
            <div class="info-box">
                <i class="fas fa-info-circle"></i>
                <strong>Code d'accès requis</strong><br>
                Vous devez disposer d'un code d'accès valide fourni par l'administration pour vous inscrire.
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="registration_code">
                        <i class="fas fa-key"></i>
                        Code d'accès
                    </label>
                    <input 
                        type="text" 
                        id="registration_code" 
                        name="registration_code" 
                        placeholder="Entrez votre code d'accès"
                        value="<?php echo escape($_POST['registration_code'] ?? ''); ?>"
                        required
                        style="text-transform: uppercase;"
                    >
                </div>
                
                <button type="submit" name="validate_code" class="btn btn-primary btn-full">
                    <i class="fas fa-arrow-right"></i>
                    Valider le code
                </button>
            </form>
            
        <?php elseif ($step === 2): ?>
            <!-- Étape 2: Formulaire d'inscription -->
            <div class="info-box">
                <i class="fas fa-check-circle"></i>
                <strong>Code validé :</strong> <?php echo escape($_SESSION['temp_registration_code']); ?>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">
                        <i class="fas fa-store"></i>
                        Nom du restaurant *
                    </label>
                    <input 
                        type="text" 
                        id="name" 
                        name="name" 
                        placeholder="Ex: Restaurant Chez Marie"
                        value="<?php echo escape($_POST['name'] ?? ''); ?>"
                        required
                    >
                </div>
                
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i>
                        Adresse email *
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        placeholder="contact@restaurant.com"
                        value="<?php echo escape($_POST['email'] ?? ''); ?>"
                        required
                    >
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">
                            <i class="fas fa-phone"></i>
                            Téléphone
                        </label>
                        <input 
                            type="tel" 
                            id="phone" 
                            name="phone" 
                            placeholder="+225 XX XX XX XX"
                            value="<?php echo escape($_POST['phone'] ?? ''); ?>"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="city">
                            <i class="fas fa-map-marker-alt"></i>
                            Ville
                        </label>
                        <input 
                            type="text" 
                            id="city" 
                            name="city" 
                            placeholder="Abidjan"
                            value="<?php echo escape($_POST['city'] ?? ''); ?>"
                        >
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">
                        <i class="fas fa-location-dot"></i>
                        Adresse complète
                    </label>
                    <textarea 
                        id="address" 
                        name="address" 
                        rows="3"
                        placeholder="Adresse complète du restaurant"
                    ><?php echo escape($_POST['address'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i>
                            Mot de passe *
                        </label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Minimum 6 caractères"
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i>
                            Confirmer le mot de passe *
                        </label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="Répétez le mot de passe"
                            required
                        >
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem;">
                    <button type="button" class="btn btn-outline" onclick="history.back()">
                        <i class="fas fa-arrow-left"></i>
                        Retour
                    </button>
                    <button type="submit" name="register" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-user-plus"></i>
                        S'inscrire
                    </button>
                </div>
            </form>
            
        <?php elseif ($step === 3): ?>
            <!-- Étape 3: Confirmation -->
            <div class="success-message" style="text-align: center; padding: 2rem;">
                <i class="fas fa-check-circle" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                <h3>Inscription réussie !</h3>
                <p>Votre demande d'inscription a été soumise avec succès.</p>
            </div>
            
            <div class="info-box">
                <h4><i class="fas fa-clock"></i> Prochaines étapes :</h4>
                <ol style="margin-left: 1rem; margin-top: 0.5rem;">
                    <li>Votre compte est en attente de validation par l'administration</li>
                    <li>Vous recevrez un email de confirmation une fois approuvé</li>
                    <li>Vous pourrez alors vous connecter et configurer votre restaurant</li>
                </ol>
            </div>
            
            <div style="text-align: center; margin-top: 2rem;">
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i>
                    Aller à la connexion
                </a>
            </div>
        <?php endif; ?>
        
        <div class="back-link">
            <a href="login.php">
                <i class="fas fa-arrow-left"></i>
                Retour à la connexion
            </a>
        </div>
    </div>
</body>
</html>
