/**
 * JavaScript pour l'authentification - MiamMenu v2.0
 * Logique moderne et interactive pour login/register
 */

class AuthManager {
    constructor() {
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.setupPasswordToggle();
        this.setupLanguageDropdown();
        this.setupFormValidation();
        this.setupAnimations();
        this.autoFocusFirstField();
        this.setupKeyboardNavigation();
    }

    setupEventListeners() {
        document.addEventListener('DOMContentLoaded', () => {
            // Auto-dismiss des alertes
            this.setupAlertAutoDismiss();
            
            // Animation d'entrée
            this.animateCardEntrance();
            
            // Setup des tooltips si nécessaire
            this.setupTooltips();
        });
    }

    setupPasswordToggle() {
        const passwordToggles = document.querySelectorAll('.password-toggle');
        
        passwordToggles.forEach(toggle => {
            toggle.addEventListener('click', (e) => {
                e.preventDefault();
                const container = toggle.closest('.password-input-container');
                const input = container.querySelector('input[type="password"], input[type="text"]');
                const icon = toggle.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                    toggle.setAttribute('aria-label', 'Masquer le mot de passe');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                    toggle.setAttribute('aria-label', 'Afficher le mot de passe');
                }
            });
        });
    }

    setupLanguageDropdown() {
        const languageToggle = document.querySelector('.language-toggle');
        const languageDropdown = document.querySelector('.language-dropdown-menu');
        
        if (!languageToggle || !languageDropdown) return;

        // Toggle dropdown
        languageToggle.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            languageDropdown.classList.toggle('show');
            
            // Accessibility
            const isOpen = languageDropdown.classList.contains('show');
            languageToggle.setAttribute('aria-expanded', isOpen);
        });

        // Fermer dropdown en cliquant ailleurs
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.language-dropdown')) {
                languageDropdown.classList.remove('show');
                languageToggle.setAttribute('aria-expanded', 'false');
            }
        });

        // Gestion des options de langue
        const languageOptions = document.querySelectorAll('.language-option');
        languageOptions.forEach(option => {
            option.addEventListener('click', (e) => {
                e.preventDefault();
                const lang = option.getAttribute('data-lang');
                if (lang) {
                    this.changeLanguage(lang);
                }
            });
        });

        // Navigation clavier
        languageToggle.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                languageToggle.click();
            }
        });
    }

    changeLanguage(lang) {
        // Afficher un indicateur de chargement
        const currentLangText = document.querySelector('.language-toggle span');
        if (currentLangText) {
            currentLangText.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }

        // Rediriger avec le paramètre de langue
        const url = new URL(window.location.href);
        url.searchParams.set('lang', lang);
        window.location.href = url.toString();
    }

    setupFormValidation() {
        const forms = document.querySelectorAll('.auth-form');
        
        forms.forEach(form => {
            const emailInput = form.querySelector('input[type="email"]');
            const passwordInputs = form.querySelectorAll('input[type="password"]');
            const submitButton = form.querySelector('.btn-primary');

            // Validation en temps réel pour l'email
            if (emailInput) {
                emailInput.addEventListener('blur', () => this.validateEmail(emailInput));
                emailInput.addEventListener('input', () => this.clearFieldError(emailInput));
            }

            // Validation en temps réel pour les mots de passe
            passwordInputs.forEach(input => {
                input.addEventListener('blur', () => this.validatePassword(input));
                input.addEventListener('input', () => this.clearFieldError(input));
            });

            // Validation avant soumission
            form.addEventListener('submit', (e) => {
                if (!this.validateForm(form)) {
                    e.preventDefault();
                    return false;
                }

                // Désactiver le bouton pendant la soumission
                if (submitButton) {
                    this.setButtonLoading(submitButton, true);
                }
            });
        });
    }

    validateEmail(input) {
        const email = input.value.trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        this.clearFieldError(input);
        
        if (!email) {
            this.showFieldError(input, 'L\'adresse email est requise.');
            return false;
        }
        
        if (!emailRegex.test(email)) {
            this.showFieldError(input, 'Veuillez saisir une adresse email valide.');
            return false;
        }
        
        return true;
    }

    validatePassword(input) {
        const password = input.value;
        const minLength = input.getAttribute('data-min-length') || 6;
        
        this.clearFieldError(input);
        
        if (!password) {
            this.showFieldError(input, 'Le mot de passe est requis.');
            return false;
        }
        
        if (password.length < minLength) {
            this.showFieldError(input, `Le mot de passe doit contenir au moins ${minLength} caractères.`);
            return false;
        }
        
        // Validation pour la confirmation de mot de passe
        if (input.name === 'password_confirm') {
            const originalPassword = document.querySelector('input[name="password"]');
            if (originalPassword && password !== originalPassword.value) {
                this.showFieldError(input, 'Les mots de passe ne correspondent pas.');
                return false;
            }
        }
        
        return true;
    }

    validateForm(form) {
        let isValid = true;
        
        // Valider tous les champs requis
        const requiredFields = form.querySelectorAll('input[required]');
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                this.showFieldError(field, 'Ce champ est requis.');
                isValid = false;
            } else {
                // Validation spécifique par type
                if (field.type === 'email' && !this.validateEmail(field)) {
                    isValid = false;
                } else if (field.type === 'password' && !this.validatePassword(field)) {
                    isValid = false;
                }
            }
        });
        
        return isValid;
    }

    showFieldError(input, message) {
        input.classList.add('error');
        
        // Supprimer l'erreur existante
        this.clearFieldError(input);
        
        // Créer le message d'erreur
        const errorDiv = document.createElement('div');
        errorDiv.className = 'field-error';
        errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
        
        // Insérer après le champ ou son container
        const container = input.closest('.password-input-container') || input;
        container.parentNode.insertBefore(errorDiv, container.nextSibling);
        
        // Animation
        errorDiv.style.opacity = '0';
        errorDiv.style.transform = 'translateY(-5px)';
        requestAnimationFrame(() => {
            errorDiv.style.transition = 'all 0.3s ease';
            errorDiv.style.opacity = '1';
            errorDiv.style.transform = 'translateY(0)';
        });
    }

    clearFieldError(input) {
        input.classList.remove('error');
        
        const container = input.closest('.password-input-container') || input;
        const existingError = container.parentNode.querySelector('.field-error');
        if (existingError) {
            existingError.remove();
        }
    }

    setButtonLoading(button, loading) {
        if (loading) {
            button.disabled = true;
            button.classList.add('loading');
            const originalText = button.innerHTML;
            button.setAttribute('data-original-text', originalText);
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Chargement...';
        } else {
            button.disabled = false;
            button.classList.remove('loading');
            const originalText = button.getAttribute('data-original-text');
            if (originalText) {
                button.innerHTML = originalText;
            }
        }
    }

    setupAnimations() {
        // Animation des cartes au scroll (si nécessaire)
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, { threshold: 0.1 });

        const animatedElements = document.querySelectorAll('.auth-card, .auth-info');
        animatedElements.forEach(el => {
            observer.observe(el);
        });
    }

    animateCardEntrance() {
        const authCard = document.querySelector('.auth-card');
        if (authCard) {
            authCard.style.opacity = '0';
            authCard.style.transform = 'translateY(30px)';
            
            setTimeout(() => {
                authCard.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
                authCard.style.opacity = '1';
                authCard.style.transform = 'translateY(0)';
            }, 200);
        }
    }

    setupAlertAutoDismiss() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            // Ajouter un bouton de fermeture
            const closeButton = document.createElement('button');
            closeButton.innerHTML = '<i class="fas fa-times"></i>';
            closeButton.className = 'alert-close';
            closeButton.style.cssText = `
                background: none;
                border: none;
                color: inherit;
                cursor: pointer;
                padding: 0.25rem;
                margin-left: auto;
                border-radius: 4px;
                opacity: 0.7;
                transition: opacity 0.2s ease;
            `;
            
            closeButton.addEventListener('click', () => this.dismissAlert(alert));
            closeButton.addEventListener('mouseenter', () => closeButton.style.opacity = '1');
            closeButton.addEventListener('mouseleave', () => closeButton.style.opacity = '0.7');
            
            alert.appendChild(closeButton);
            
            // Auto-dismiss après 5 secondes
            setTimeout(() => this.dismissAlert(alert), 5000);
        });
    }

    dismissAlert(alert) {
        if (!alert || !alert.parentNode) return;
        
        alert.style.transition = 'all 0.3s ease';
        alert.style.opacity = '0';
        alert.style.transform = 'translateX(20px)';
        
        setTimeout(() => {
            if (alert.parentNode) {
                alert.parentNode.removeChild(alert);
            }
        }, 300);
    }

    autoFocusFirstField() {
        const firstInput = document.querySelector('.auth-form input:not([type="hidden"]):not([disabled])');
        if (firstInput && !firstInput.value) {
            setTimeout(() => firstInput.focus(), 300);
        }
    }

    setupKeyboardNavigation() {
        // Navigation avec Enter
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.matches('.auth-form input')) {
                const form = e.target.closest('.auth-form');
                const inputs = Array.from(form.querySelectorAll('input:not([type="hidden"])'));
                const currentIndex = inputs.indexOf(e.target);
                
                if (currentIndex < inputs.length - 1) {
                    // Passer au champ suivant
                    e.preventDefault();
                    inputs[currentIndex + 1].focus();
                } else {
                    // Soumettre le formulaire
                    const submitButton = form.querySelector('.btn-primary');
                    if (submitButton) {
                        submitButton.click();
                    }
                }
            }
        });
    }

    setupTooltips() {
        // Ajouter des tooltips pour les icônes d'aide si nécessaire
        const helpIcons = document.querySelectorAll('[data-tooltip]');
        helpIcons.forEach(icon => {
            icon.addEventListener('mouseenter', (e) => {
                this.showTooltip(e.target, e.target.getAttribute('data-tooltip'));
            });
            
            icon.addEventListener('mouseleave', () => {
                this.hideTooltip();
            });
        });
    }

    showTooltip(element, text) {
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = text;
        tooltip.style.cssText = `
            position: absolute;
            background: #1f2937;
            color: white;
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
            font-size: 0.75rem;
            z-index: 1000;
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.2s ease;
        `;
        
        document.body.appendChild(tooltip);
        
        const rect = element.getBoundingClientRect();
        tooltip.style.top = (rect.top - tooltip.offsetHeight - 8) + 'px';
        tooltip.style.left = (rect.left + rect.width / 2 - tooltip.offsetWidth / 2) + 'px';
        
        requestAnimationFrame(() => {
            tooltip.style.opacity = '1';
        });
        
        this.currentTooltip = tooltip;
    }

    hideTooltip() {
        if (this.currentTooltip) {
            this.currentTooltip.style.opacity = '0';
            setTimeout(() => {
                if (this.currentTooltip && this.currentTooltip.parentNode) {
                    this.currentTooltip.parentNode.removeChild(this.currentTooltip);
                }
                this.currentTooltip = null;
            }, 200);
        }
    }

    // Méthodes utilitaires
    showNotification(message, type = 'info', duration = 4000) {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type}`;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            max-width: 500px;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.3s ease;
        `;
        
        notification.innerHTML = `
            <i class="fas fa-${this.getIconForType(type)}"></i>
            ${message}
        `;
        
        document.body.appendChild(notification);
        
        // Animation d'entrée
        requestAnimationFrame(() => {
            notification.style.opacity = '1';
            notification.style.transform = 'translateX(0)';
        });
        
        // Auto-remove
        setTimeout(() => this.dismissAlert(notification), duration);
        
        return notification;
    }

    getIconForType(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-triangle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    }

    // API pour utilisation externe
    static getInstance() {
        if (!window.authManagerInstance) {
            window.authManagerInstance = new AuthManager();
        }
        return window.authManagerInstance;
    }
}

// Initialisation automatique
document.addEventListener('DOMContentLoaded', () => {
    AuthManager.getInstance();
});

// Export pour utilisation en module si nécessaire
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AuthManager;
}
