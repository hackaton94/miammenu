<?php
/**
 * Page d'inscription pour les nouveaux restaurateurs
 * 
 * Cette page permet aux restaurateurs de créer un compte
 * pour accéder à l'espace d'administration MiamMenu.
 * 
 * @version 1.0
 * @author MiamMenu Team
 */

// Inclure la configuration
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/superadmin_auth.php';

// Rediriger si déjà connecté
if (is_restaurant_logged_in()) {
    redirect(ADMIN_URL . '/index.php');
}

// Variables pour le formulaire
$form_data = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'address' => ''
];
$errors = [];
$success_message = '';

// Traitement du formulaire d'inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifier le token CSRF
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Token de sécurité invalide. Veuillez réessayer.";
    } else {
        // Récupérer et nettoyer les données
        $form_data = [
            'name' => sanitize_input($_POST['name'] ?? ''),
            'email' => sanitize_input($_POST['email'] ?? ''),
            'phone' => sanitize_input($_POST['phone'] ?? ''),
            'address' => sanitize_input($_POST['address'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'confirm_password' => $_POST['confirm_password'] ?? ''
        ];
        
        // Validation côté serveur
        if (empty($form_data['name'])) {
            $errors[] = "Le nom du restaurant est obligatoire.";
        }
        
        if (empty($form_data['email']) || !validate_email($form_data['email'])) {
            $errors[] = "Une adresse email valide est obligatoire.";
        }
        
        if (!empty($form_data['phone']) && !validate_phone($form_data['phone'])) {
            $errors[] = "Le numéro de téléphone n'est pas valide.";
        }
        
        if (empty($form_data['password'])) {
            $errors[] = "Le mot de passe est obligatoire.";
        } else {
            $password_validation = validate_password($form_data['password']);
            if (!$password_validation['valid']) {
                $errors = array_merge($errors, $password_validation['errors']);
            }
        }
        
        if ($form_data['password'] !== $form_data['confirm_password']) {
            $errors[] = "Les mots de passe ne correspondent pas.";
        }
        
        // Vérifier les conditions d'utilisation
        if (!isset($_POST['terms_accepted'])) {
            $errors[] = "Vous devez accepter les conditions d'utilisation.";
        }
        
        // Si pas d'erreurs, procéder à l'inscription
        if (empty($errors)) {
            $registration_result = register_restaurant($form_data);
            
            if ($registration_result['success']) {
                // Inscription réussie
                $_SESSION['success_message'] = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
                redirect(ADMIN_URL . '/login.php');
            } else {
                $errors = $registration_result['errors'];
            }
        }
    }
}

// Titre de la page
$page_title = "Inscription - " . APP_NAME;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($page_title); ?></title>
    
    <!-- Styles CSS -->
    <link rel="stylesheet" href="<?php echo asset_url('css/variables.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/components.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/admin.css'); ?>">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo asset('images/favicon.ico'); ?>">
    
    <!-- Meta tags pour SEO -->
    <meta name="description" content="Créez votre compte restaurateur MiamMenu">
    <meta name="robots" content="noindex, nofollow">
</head>
<body class="auth-body">
    <!-- Container principal -->
    <div class="auth-container register-container">
        <!-- Logo et titre -->
        <div class="auth-header">
            <div class="auth-logo">
                <h1><?php echo APP_NAME; ?></h1>
                <p class="auth-tagline">Créez votre menu numérique</p>
            </div>
        </div>
        
        <!-- Formulaire d'inscription -->
        <div class="auth-card">
            <div class="auth-card-header">
                <h2>Inscription Restaurateur</h2>
                <p class="text-muted">Rejoignez la révolution numérique</p>
            </div>
            
            <div class="auth-card-body">
                <!-- Messages d'erreur -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <strong>Erreurs :</strong>
                        <ul class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo escape($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <!-- Formulaire -->
                <form method="POST" action="" class="auth-form" novalidate>
                    <!-- Token CSRF -->
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <!-- Nom du restaurant -->
                    <div class="form-group">
                        <label for="name" class="form-label required">Nom du restaurant</label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            class="form-input" 
                            value="<?php echo escape($form_data['name']); ?>"
                            placeholder="Ex: Restaurant Chez Marie"
                            required
                            autocomplete="organization"
                            autofocus
                        >
                    </div>
                    
                    <!-- Email -->
                    <div class="form-group">
                        <label for="email" class="form-label required">Adresse email</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-input" 
                            value="<?php echo escape($form_data['email']); ?>"
                            placeholder="votre@email.com"
                            required
                            autocomplete="email"
                        >
                        <div class="form-help">Cette adresse sera utilisée pour vous connecter</div>
                    </div>
                    
                    <!-- Téléphone -->
                    <div class="form-group">
                        <label for="phone" class="form-label">Téléphone</label>
                        <input 
                            type="tel" 
                            id="phone" 
                            name="phone" 
                            class="form-input" 
                            value="<?php echo escape($form_data['phone']); ?>"
                            placeholder="+225 01 02 03 04 05"
                            autocomplete="tel"
                        >
                        <div class="form-help">Optionnel - pour contact client</div>
                    </div>
                    
                    <!-- Adresse -->
                    <div class="form-group">
                        <label for="address" class="form-label">Adresse</label>
                        <textarea 
                            id="address" 
                            name="address" 
                            class="form-textarea" 
                            placeholder="Adresse complète de votre restaurant"
                            rows="3"
                            autocomplete="street-address"
                        ><?php echo escape($form_data['address']); ?></textarea>
                        <div class="form-help">Optionnel - sera affichée sur votre menu</div>
                    </div>
                    
                    <!-- Mot de passe -->
                    <div class="form-group">
                        <label for="password" class="form-label required">Mot de passe</label>
                        <div class="password-input-container">
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                class="form-input" 
                                placeholder="Créez un mot de passe sécurisé"
                                required
                                autocomplete="new-password"
                            >
                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                <span class="password-toggle-icon">👁️</span>
                            </button>
                        </div>
                        <div class="password-strength" id="password-strength"></div>
                        <div class="form-help">
                            Minimum 6 caractères avec majuscule, minuscule et chiffre
                        </div>
                    </div>
                    
                    <!-- Confirmation mot de passe -->
                    <div class="form-group">
                        <label for="confirm_password" class="form-label required">Confirmer le mot de passe</label>
                        <div class="password-input-container">
                            <input 
                                type="password" 
                                id="confirm_password" 
                                name="confirm_password" 
                                class="form-input" 
                                placeholder="Confirmez votre mot de passe"
                                required
                                autocomplete="new-password"
                            >
                            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                <span class="password-toggle-icon">👁️</span>
                            </button>
                        </div>
                        <div class="password-match" id="password-match"></div>
                    </div>
                    
                    <!-- Conditions d'utilisation -->
                    <div class="form-group">
                        <div class="form-check">
                            <input 
                                type="checkbox" 
                                id="terms_accepted" 
                                name="terms_accepted" 
                                class="form-check-input" 
                                required
                            >
                            <label for="terms_accepted" class="form-check-label">
                                J'accepte les 
                                <a href="#" onclick="showTerms()" class="auth-link">conditions d'utilisation</a>
                                et la 
                                <a href="#" onclick="showPrivacy()" class="auth-link">politique de confidentialité</a>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Bouton d'inscription -->
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Créer mon compte
                    </button>
                </form>
            </div>
            
            <!-- Pied de formulaire -->
            <div class="auth-card-footer">
                <p class="text-center text-muted">
                    Déjà un compte ?
                    <a href="login.php" class="auth-link">Se connecter</a>
                </p>
            </div>
        </div>
        
        <!-- Avantages -->
        <div class="auth-info">
            <div class="auth-benefits">
                <h3>Vos avantages MiamMenu</h3>
                <div class="benefits-grid">
                    <div class="benefit-item">
                        <div class="benefit-icon">📱</div>
                        <h4>Menu Digital</h4>
                        <p>QR code pour accès instantané</p>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon">⚡</div>
                        <h4>Commandes Rapides</h4>
                        <p>Réception en temps réel</p>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon">🌍</div>
                        <h4>Multilingue</h4>
                        <p>Français et Anglais</p>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon">📊</div>
                        <h4>Statistiques</h4>
                        <p>Analyses de ventes</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal pour les conditions d'utilisation -->
    <div id="termsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Conditions d'utilisation</h3>
                <button type="button" class="modal-close" onclick="closeModal('termsModal')">&times;</button>
            </div>
            <div class="modal-body">
                <h4>1. Acceptation des conditions</h4>
                <p>En utilisant MiamMenu, vous acceptez ces conditions d'utilisation.</p>
                
                <h4>2. Description du service</h4>
                <p>MiamMenu est une plateforme de gestion de menus numériques pour restaurants.</p>
                
                <h4>3. Responsabilités</h4>
                <p>Vous êtes responsable du contenu que vous publiez sur votre menu.</p>
                
                <h4>4. Données personnelles</h4>
                <p>Nous respectons votre vie privée selon notre politique de confidentialité.</p>
                
                <h4>5. Modification du service</h4>
                <p>Nous nous réservons le droit de modifier le service avec préavis.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" onclick="closeModal('termsModal')">
                    J'ai compris
                </button>
            </div>
        </div>
    </div>
    
    <!-- Scripts JavaScript -->
    <script>
        /**
         * Fonction pour basculer la visibilité du mot de passe
         */
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling.querySelector('.password-toggle-icon');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.textContent = '🙈';
            } else {
                input.type = 'password';
                icon.textContent = '👁️';
            }
        }
        
        /**
         * Afficher les conditions d'utilisation
         */
        function showTerms() {
            document.getElementById('termsModal').classList.add('active');
        }
        
        /**
         * Afficher la politique de confidentialité
         */
        function showPrivacy() {
            alert('Politique de confidentialité : Nous respectons votre vie privée et ne partageons pas vos données avec des tiers.');
        }
        
        /**
         * Fermer une modal
         */
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        // Validation en temps réel
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('.auth-form');
            const nameInput = document.getElementById('name');
            const emailInput = document.getElementById('email');
            const phoneInput = document.getElementById('phone');
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            
            // Validation du nom
            nameInput.addEventListener('blur', function() {
                validateName(this);
            });
            
            // Validation de l'email
            emailInput.addEventListener('blur', function() {
                validateEmail(this);
            });
            
            // Validation du téléphone
            phoneInput.addEventListener('blur', function() {
                validatePhone(this);
            });
            
            // Validation du mot de passe avec indicateur de force
            passwordInput.addEventListener('input', function() {
                checkPasswordStrength(this);
            });
            
            passwordInput.addEventListener('blur', function() {
                validatePassword(this);
            });
            
            // Validation de la confirmation du mot de passe
            confirmPasswordInput.addEventListener('input', function() {
                checkPasswordMatch();
            });
            
            confirmPasswordInput.addEventListener('blur', function() {
                validatePasswordConfirm(this);
            });
            
            // Validation à la soumission
            form.addEventListener('submit', function(e) {
                let isValid = true;
                
                if (!validateName(nameInput)) isValid = false;
                if (!validateEmail(emailInput)) isValid = false;
                if (phoneInput.value && !validatePhone(phoneInput)) isValid = false;
                if (!validatePassword(passwordInput)) isValid = false;
                if (!validatePasswordConfirm(confirmPasswordInput)) isValid = false;
                
                if (!isValid) {
                    e.preventDefault();
                }
            });
        });
        
        /**
         * Valider le nom du restaurant
         */
        function validateName(input) {
            const name = input.value.trim();
            
            removeFieldError(input);
            
            if (!name) {
                showFieldError(input, 'Le nom du restaurant est obligatoire.');
                return false;
            }
            
            if (name.length < 2) {
                showFieldError(input, 'Le nom doit contenir au moins 2 caractères.');
                return false;
            }
            
            return true;
        }
        
        /**
         * Valider l'email
         */
        function validateEmail(input) {
            const email = input.value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            removeFieldError(input);
            
            if (!email) {
                showFieldError(input, 'L\'adresse email est obligatoire.');
                return false;
            }
            
            if (!emailRegex.test(email)) {
                showFieldError(input, 'Veuillez saisir une adresse email valide.');
                return false;
            }
            
            return true;
        }
        
        /**
         * Valider le téléphone
         */
        function validatePhone(input) {
            const phone = input.value.trim();
            
            removeFieldError(input);
            
            if (phone && phone.length < 8) {
                showFieldError(input, 'Le numéro de téléphone doit contenir au moins 8 chiffres.');
                return false;
            }
            
            return true;
        }
        
        /**
         * Valider le mot de passe
         */
        function validatePassword(input) {
            const password = input.value;
            
            removeFieldError(input);
            
            if (!password) {
                showFieldError(input, 'Le mot de passe est obligatoire.');
                return false;
            }
            
            if (password.length < 6) {
                showFieldError(input, 'Le mot de passe doit contenir au moins 6 caractères.');
                return false;
            }
            
            if (!/[A-Z]/.test(password)) {
                showFieldError(input, 'Le mot de passe doit contenir au moins une majuscule.');
                return false;
            }
            
            if (!/[a-z]/.test(password)) {
                showFieldError(input, 'Le mot de passe doit contenir au moins une minuscule.');
                return false;
            }
            
            if (!/[0-9]/.test(password)) {
                showFieldError(input, 'Le mot de passe doit contenir au moins un chiffre.');
                return false;
            }
            
            return true;
        }
        
        /**
         * Valider la confirmation du mot de passe
         */
        function validatePasswordConfirm(input) {
            const password = document.getElementById('password').value;
            const confirmPassword = input.value;
            
            removeFieldError(input);
            
            if (!confirmPassword) {
                showFieldError(input, 'Veuillez confirmer votre mot de passe.');
                return false;
            }
            
            if (password !== confirmPassword) {
                showFieldError(input, 'Les mots de passe ne correspondent pas.');
                return false;
            }
            
            return true;
        }
        
        /**
         * Vérifier la force du mot de passe
         */
        function checkPasswordStrength(input) {
            const password = input.value;
            const strengthDiv = document.getElementById('password-strength');
            
            let score = 0;
            let feedback = [];
            
            if (password.length >= 6) score++;
            if (password.length >= 8) score++;
            if (/[A-Z]/.test(password)) score++;
            if (/[a-z]/.test(password)) score++;
            if (/[0-9]/.test(password)) score++;
            if (/[^A-Za-z0-9]/.test(password)) score++;
            
            let strength = '';
            let className = '';
            
            if (score < 3) {
                strength = 'Faible';
                className = 'weak';
            } else if (score < 5) {
                strength = 'Moyen';
                className = 'medium';
            } else {
                strength = 'Fort';
                className = 'strong';
            }
            
            if (password.length > 0) {
                strengthDiv.innerHTML = `<span class="strength-${className}">Force: ${strength}</span>`;
            } else {
                strengthDiv.innerHTML = '';
            }
        }
        
        /**
         * Vérifier la correspondance des mots de passe
         */
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchDiv = document.getElementById('password-match');
            
            if (confirmPassword.length > 0) {
                if (password === confirmPassword) {
                    matchDiv.innerHTML = '<span class="match-success">✓ Les mots de passe correspondent</span>';
                } else {
                    matchDiv.innerHTML = '<span class="match-error">✗ Les mots de passe ne correspondent pas</span>';
                }
            } else {
                matchDiv.innerHTML = '';
            }
        }
        
        /**
         * Afficher une erreur de champ
         */
        function showFieldError(input, message) {
            input.classList.add('error');
            
            let errorDiv = input.parentNode.querySelector('.form-error');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.className = 'form-error';
                input.parentNode.appendChild(errorDiv);
            }
            
            errorDiv.textContent = message;
        }
        
        /**
         * Supprimer l'erreur d'un champ
         */
        function removeFieldError(input) {
            input.classList.remove('error');
            
            const errorDiv = input.parentNode.querySelector('.form-error');
            if (errorDiv) {
                errorDiv.remove();
            }
        }
        
        // Fermer les modals en cliquant à l'extérieur
        window.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('active');
            }
        });
    </script>
    
    <!-- Styles CSS spécifiques -->
    <style>
        /* Styles pour la page d'inscription - Centré et responsive */
        .auth-body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .auth-container {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
        }
        
        .register-container {
            max-width: 500px;
            width: 100%;
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .auth-logo h1 {
            color: white;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .auth-tagline {
            color: rgba(255,255,255,0.9);
            font-size: 1.1rem;
            margin: 0;
        }
        
        .auth-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        
        .auth-card-header {
            background: #f8fafc;
            padding: 2rem 2rem 1rem;
            text-align: center;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .auth-card-header h2 {
            color: #1a202c;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .text-muted {
            color: #64748b;
            font-size: 0.95rem;
            margin: 0;
        }
        
        .auth-card-body {
            padding: 2rem;
        }
        
        .error-list {
            margin: var(--spacing-2) 0 0 var(--spacing-4);
            padding: 0;
        }
        
        .error-list li {
            margin-bottom: var(--spacing-1);
        }
        
        .password-strength {
            margin-top: var(--spacing-1);
            font-size: var(--font-size-sm);
        }
        
        .strength-weak { color: var(--error-color); }
        .strength-medium { color: var(--warning-color); }
        .strength-strong { color: var(--success-color); }
        
        .password-match {
            margin-top: var(--spacing-1);
            font-size: var(--font-size-sm);
        }
        
        .match-success { color: var(--success-color); }
        .match-error { color: var(--error-color); }
        
        .auth-benefits h3 {
            color: var(--white);
            font-size: var(--font-size-lg);
            margin-bottom: var(--spacing-4);
            text-align: center;
        }
        
        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: var(--spacing-4);
        }
        
        .benefit-item {
            text-align: center;
            color: var(--text-light);
        }
        
        .benefit-icon {
            font-size: var(--font-size-2xl);
            margin-bottom: var(--spacing-2);
        }
        
        .benefit-item h4 {
            color: var(--white);
            font-size: var(--font-size-sm);
            margin-bottom: var(--spacing-1);
        }
        
        .benefit-item p {
            font-size: var(--font-size-xs);
            margin: 0;
        }
        
        /* Styles pour les formulaires */
        .auth-form {
            margin: 0;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }
        
        .form-label.required::after {
            content: ' *';
            color: #ef4444;
        }
        
        .form-input, .form-textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.2s ease;
            background: white;
        }
        
        .form-input:focus, .form-textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .form-input.error {
            border-color: #ef4444;
        }
        
        .form-help {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }
        
        .form-error {
            color: #ef4444;
            font-size: 0.85rem;
            margin-top: 0.25rem;
        }
        
        .password-input-container {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6b7280;
            cursor: pointer;
            padding: 0.25rem;
        }
        
        .password-toggle:hover {
            color: #374151;
        }
        
        /* Alertes */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        
        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }
        
        /* Boutons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            font-weight: 500;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: #3b82f6;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .btn-outline {
            background: transparent;
            color: #3b82f6;
            border: 2px solid #3b82f6;
        }
        
        .btn-outline:hover {
            background: #3b82f6;
            color: white;
        }
        
        .btn-full {
            width: 100%;
        }
        
        /* Checkbox et termes */
        .form-checkbox {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            margin: 1.5rem 0;
        }
        
        .form-checkbox input[type="checkbox"] {
            margin-top: 0.25rem;
            width: 1.25rem;
            height: 1.25rem;
            accent-color: #3b82f6;
        }
        
        .form-checkbox label {
            font-size: 0.9rem;
            line-height: 1.4;
            color: #374151;
        }
        
        .form-checkbox a {
            color: #3b82f6;
            text-decoration: none;
        }
        
        .form-checkbox a:hover {
            text-decoration: underline;
        }
        
        /* Liens d'authentification */
        .auth-links {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e5e7eb;
        }
        
        .auth-links a {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 500;
        }
        
        .auth-links a:hover {
            text-decoration: underline;
        }
        
        /* Responsive design */
        @media (max-width: 768px) {
            .auth-body {
                padding: 0.5rem;
            }
            
            .auth-logo h1 {
                font-size: 2rem;
            }
            
            .auth-card-header,
            .auth-card-body {
                padding: 1.5rem;
            }
            
            .benefits-grid {
                grid-template-columns: 1fr;
                gap: var(--spacing-3);
            }
        }
        
        @media (max-width: 480px) {
            .auth-body {
                padding: 0.25rem;
            }
            
            .auth-logo h1 {
                font-size: 1.75rem;
            }
            
            .auth-card-header,
            .auth-card-body {
                padding: 1rem;
            }
            
            .form-group {
                margin-bottom: 1.25rem;
            }
        }
    </style>
</body>
</html>
