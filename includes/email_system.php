<?php
/**
 * Système de notifications par email
 * MiamMenu v2.0 - Sécurité Avancée
 */

/**
 * Configuration email par défaut
 */
define('EMAIL_FROM_NAME', 'MiamMenu');
define('EMAIL_FROM_ADDRESS', 'noreply@miammenu.com');
define('EMAIL_SUPPORT', 'support@miammenu.com');

/**
 * Envoyer un email (version basique avec mail() PHP)
 * Pour la production, utilisez PHPMailer ou un service comme SendGrid
 */
function send_email($to, $subject, $message, $headers = []) {
    try {
        // Headers par défaut
        $default_headers = [
            'From' => EMAIL_FROM_NAME . ' <' . EMAIL_FROM_ADDRESS . '>',
            'Reply-To' => EMAIL_SUPPORT,
            'X-Mailer' => 'MiamMenu v2.0',
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/html; charset=UTF-8'
        ];
        
        $headers = array_merge($default_headers, $headers);
        
        // Convertir les headers en string
        $header_string = '';
        foreach ($headers as $key => $value) {
            $header_string .= "$key: $value\r\n";
        }
        
        // Envoyer l'email
        $result = mail($to, $subject, $message, $header_string);
        
        // Log de l'envoi
        error_log("Email envoyé à $to - Sujet: $subject - Résultat: " . ($result ? 'Succès' : 'Échec'));
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Erreur envoi email: " . $e->getMessage());
        return false;
    }
}

/**
 * Template HTML de base pour les emails
 */
function get_email_template($title, $content, $footer = '') {
    $logo_url = 'https://via.placeholder.com/150x60/667eea/ffffff?text=MiamMenu';
    
    return "
    <!DOCTYPE html>
    <html lang='fr'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>$title</title>
        <style>
            body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; background-color: #f8fafc; }
            .container { max-width: 600px; margin: 0 auto; background: white; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 2rem; text-align: center; }
            .header img { max-width: 150px; height: auto; }
            .header h1 { color: white; margin: 1rem 0 0 0; font-size: 1.8rem; }
            .content { padding: 2rem; }
            .content h2 { color: #1a202c; margin-bottom: 1rem; }
            .content p { color: #4a5568; line-height: 1.6; margin-bottom: 1rem; }
            .button { display: inline-block; background: #667eea; color: white; padding: 1rem 2rem; text-decoration: none; border-radius: 8px; margin: 1rem 0; }
            .footer { background: #f7fafc; padding: 1.5rem; text-align: center; color: #718096; font-size: 0.9rem; }
            .footer a { color: #667eea; text-decoration: none; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🍽️ MiamMenu</h1>
                <p style='color: rgba(255,255,255,0.9); margin: 0;'>Plateforme de gestion de restaurants</p>
            </div>
            <div class='content'>
                <h2>$title</h2>
                $content
            </div>
            <div class='footer'>
                $footer
                <p>© " . date('Y') . " MiamMenu. Tous droits réservés.</p>
                <p>
                    <a href='mailto:" . EMAIL_SUPPORT . "'>Support</a> | 
                    <a href='#'>Politique de confidentialité</a>
                </p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Email de confirmation d'inscription
 */
function send_registration_confirmation_email($email, $restaurant_name) {
    $subject = "Inscription reçue - En attente de validation";
    
    $content = "
        <p>Bonjour,</p>
        <p>Nous avons bien reçu votre demande d'inscription pour le restaurant <strong>$restaurant_name</strong>.</p>
        <p><strong>Statut :</strong> En attente de validation par notre équipe</p>
        <p><strong>Prochaines étapes :</strong></p>
        <ul>
            <li>Notre équipe va examiner votre demande</li>
            <li>Vous recevrez un email de confirmation une fois votre compte approuvé</li>
            <li>Vous pourrez alors vous connecter et configurer votre restaurant</li>
        </ul>
        <p>Ce processus prend généralement 24 à 48 heures.</p>
        <p>Si vous avez des questions, n'hésitez pas à nous contacter.</p>
        <p>Cordialement,<br>L'équipe MiamMenu</p>
    ";
    
    $footer = "<p>Cette demande a été soumise le " . date('d/m/Y à H:i') . "</p>";
    
    $message = get_email_template($subject, $content, $footer);
    
    return send_email($email, $subject, $message);
}

/**
 * Email d'approbation de compte
 */
function send_approval_email($email, $restaurant_name) {
    $subject = "🎉 Votre compte a été approuvé !";
    
    $login_url = get_base_url() . '/admin/login.php';
    
    $content = "
        <p>Excellente nouvelle !</p>
        <p>Votre compte pour le restaurant <strong>$restaurant_name</strong> a été approuvé et activé.</p>
        <p><strong>Vous pouvez maintenant :</strong></p>
        <ul>
            <li>✅ Vous connecter à votre espace restaurateur</li>
            <li>✅ Configurer votre menu et vos plats</li>
            <li>✅ Générer vos QR codes</li>
            <li>✅ Gérer vos commandes</li>
        </ul>
        <p><strong>Période d'essai :</strong> 30 jours gratuits pour découvrir toutes les fonctionnalités</p>
        <p style='text-align: center;'>
            <a href='$login_url' class='button'>Se connecter maintenant</a>
        </p>
        <p>Bienvenue dans la famille MiamMenu ! 🚀</p>
        <p>Cordialement,<br>L'équipe MiamMenu</p>
    ";
    
    $footer = "<p>Compte approuvé le " . date('d/m/Y à H:i') . "</p>";
    
    $message = get_email_template($subject, $content, $footer);
    
    return send_email($email, $subject, $message);
}

/**
 * Email de rejet de compte
 */
function send_rejection_email($email, $restaurant_name, $reason) {
    $subject = "Demande d'inscription - Informations complémentaires requises";
    
    $content = "
        <p>Bonjour,</p>
        <p>Nous avons examiné votre demande d'inscription pour le restaurant <strong>$restaurant_name</strong>.</p>
        <p>Malheureusement, nous ne pouvons pas approuver votre compte pour le moment.</p>
        " . (!empty($reason) ? "<p><strong>Raison :</strong> $reason</p>" : "") . "
        <p><strong>Que faire maintenant ?</strong></p>
        <ul>
            <li>Vérifiez que toutes les informations fournies sont correctes</li>
            <li>Assurez-vous d'avoir un code d'accès valide</li>
            <li>Contactez notre support si vous pensez qu'il s'agit d'une erreur</li>
        </ul>
        <p>Vous pouvez soumettre une nouvelle demande à tout moment.</p>
        <p>Cordialement,<br>L'équipe MiamMenu</p>
    ";
    
    $footer = "<p>Pour toute question : <a href='mailto:" . EMAIL_SUPPORT . "'>" . EMAIL_SUPPORT . "</a></p>";
    
    $message = get_email_template($subject, $content, $footer);
    
    return send_email($email, $subject, $message);
}

/**
 * Email de suspension de compte
 */
function send_suspension_email($email, $restaurant_name, $reason = '') {
    $subject = "⚠️ Suspension temporaire de votre compte";
    
    $content = "
        <p>Bonjour,</p>
        <p>Nous vous informons que votre compte pour le restaurant <strong>$restaurant_name</strong> a été temporairement suspendu.</p>
        " . (!empty($reason) ? "<p><strong>Raison :</strong> $reason</p>" : "") . "
        <p><strong>Que signifie cette suspension ?</strong></p>
        <ul>
            <li>❌ Vous ne pouvez plus vous connecter à votre espace</li>
            <li>❌ Vos menus ne sont plus accessibles aux clients</li>
            <li>❌ Les nouvelles commandes sont bloquées</li>
        </ul>
        <p><strong>Comment réactiver votre compte ?</strong></p>
        <p>Contactez notre équipe support pour résoudre cette situation :</p>
        <p style='text-align: center;'>
            <a href='mailto:" . EMAIL_SUPPORT . "' class='button'>Contacter le support</a>
        </p>
        <p>Nous sommes là pour vous aider à résoudre ce problème rapidement.</p>
        <p>Cordialement,<br>L'équipe MiamMenu</p>
    ";
    
    $footer = "<p>Compte suspendu le " . date('d/m/Y à H:i') . "</p>";
    
    $message = get_email_template($subject, $content, $footer);
    
    return send_email($email, $subject, $message);
}

/**
 * Email de notification pour les superadmins
 */
function send_admin_notification($subject, $content) {
    $admin_emails = get_superadmin_emails();
    
    $message = get_email_template($subject, $content);
    
    $success = true;
    foreach ($admin_emails as $email) {
        if (!send_email($email, "[ADMIN] $subject", $message)) {
            $success = false;
        }
    }
    
    return $success;
}

/**
 * Obtenir les emails des superadmins
 */
function get_superadmin_emails() {
    try {
        /** @var PDO $db */
        $db = getDatabase();
        $stmt = $db->query("SELECT email FROM superadmins WHERE is_active = TRUE");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        error_log("Erreur récupération emails superadmins: " . $e->getMessage());
        return [EMAIL_SUPPORT]; // Fallback
    }
}

/**
 * Obtenir l'URL de base du site
 */
function get_base_url() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    return $protocol . '://' . $host . rtrim($path, '/');
}

/**
 * Test d'envoi d'email
 */
function test_email_system($test_email) {
    $subject = "Test du système d'email MiamMenu";
    $content = "
        <p>Ceci est un email de test pour vérifier le bon fonctionnement du système d'email.</p>
        <p><strong>Informations du test :</strong></p>
        <ul>
            <li>Date : " . date('d/m/Y H:i:s') . "</li>
            <li>Serveur : " . ($_SERVER['SERVER_NAME'] ?? 'localhost') . "</li>
            <li>IP : " . ($_SERVER['SERVER_ADDR'] ?? 'N/A') . "</li>
        </ul>
        <p>Si vous recevez cet email, le système fonctionne correctement ! ✅</p>
    ";
    
    $message = get_email_template($subject, $content);
    
    return send_email($test_email, $subject, $message);
}
?>
