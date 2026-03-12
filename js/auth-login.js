/**
 * JavaScript pour la page de connexion des restaurateurs
 * MiamMenu v2.0 - Séparation JS/PHP
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Gestion du toggle du mot de passe
    const passwordToggle = document.querySelector('.password-toggle');
    const passwordInput = document.querySelector('#password');
    
    if (passwordToggle && passwordInput) {
        passwordToggle.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Changer l'icône
            const icon = this.querySelector('i');
            if (icon) {
                if (type === 'text') {
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            }
        });
    }
    
    // Gestion du dropdown de langue
    const languageToggle = document.querySelector('.language-toggle');
    const languageDropdown = document.querySelector('.language-dropdown-menu');
    
    if (languageToggle && languageDropdown) {
        languageToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            languageDropdown.classList.toggle('show');
        });
        
        // Fermer le dropdown en cliquant ailleurs
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.language-dropdown')) {
                languageDropdown.classList.remove('show');
            }
        });
        
        // Gestion des options de langue
        const languageOptions = document.querySelectorAll('.language-option');
        languageOptions.forEach(option => {
            option.addEventListener('click', function(e) {
                e.preventDefault();
                const lang = this.getAttribute('data-lang');
                if (lang) {
                    // Rediriger avec le paramètre de langue
                    window.location.href = window.location.pathname + '?lang=' + lang;
                }
            });
        });
    }
    
    // Validation du formulaire en temps réel
    const loginForm = document.querySelector('.auth-form');
    const emailInput = document.querySelector('#email');
    const submitButton = document.querySelector('.btn-primary');
    
    if (loginForm && emailInput && passwordInput) {
        
        // Validation de l'email
        emailInput.addEventListener('blur', function() {
            const email = this.value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (email && !emailRegex.test(email)) {
                this.classList.add('error');
                showFieldError(this, 'Veuillez saisir une adresse email valide.');
            } else {
                this.classList.remove('error');
                hideFieldError(this);
            }
        });
        
        // Validation du mot de passe
        passwordInput.addEventListener('blur', function() {
            const password = this.value;
            
            if (password && password.length < 6) {
                this.classList.add('error');
                showFieldError(this, 'Le mot de passe doit contenir au moins 6 caractères.');
            } else {
                this.classList.remove('error');
                hideFieldError(this);
            }
        });
        
        // Validation avant soumission
        loginForm.addEventListener('submit', function(e) {
            let isValid = true;
            
            // Vérifier l'email
            const email = emailInput.value.trim();
            if (!email) {
                emailInput.classList.add('error');
                showFieldError(emailInput, 'L\'adresse email est requise.');
                isValid = false;
            }
            
            // Vérifier le mot de passe
            const password = passwordInput.value;
            if (!password) {
                passwordInput.classList.add('error');
                showFieldError(passwordInput, 'Le mot de passe est requis.');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                return false;
            }
            
            // Désactiver le bouton pendant la soumission
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connexion...';
            }
        });
    }
    
    // Auto-dismiss des alertes après 5 secondes
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.parentNode.removeChild(alert);
                }
            }, 300);
        }, 5000);
    });
    
    // Animation d'entrée pour la carte
    const authCard = document.querySelector('.auth-card');
    if (authCard) {
        authCard.style.opacity = '0';
        authCard.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            authCard.style.transition = 'all 0.5s ease';
            authCard.style.opacity = '1';
            authCard.style.transform = 'translateY(0)';
        }, 100);
    }
    
    // Focus automatique sur le premier champ
    if (emailInput && !emailInput.value) {
        emailInput.focus();
    }
});

/**
 * Afficher une erreur sous un champ
 */
function showFieldError(field, message) {
    hideFieldError(field); // Supprimer l'erreur existante
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.style.color = '#dc2626';
    errorDiv.style.fontSize = '0.75rem';
    errorDiv.style.marginTop = '0.25rem';
    errorDiv.textContent = message;
    
    field.parentNode.appendChild(errorDiv);
}

/**
 * Masquer l'erreur d'un champ
 */
function hideFieldError(field) {
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
}

/**
 * Fonction utilitaire pour afficher des notifications
 */
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '9999';
    notification.style.minWidth = '300px';
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Auto-remove après 4 secondes
    setTimeout(() => {
        notification.style.opacity = '0';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 4000);
}
