/**
 * Menu Management JavaScript
 * Gestion des catégories et plats - Interface moderne
 */

// Variables globales
let currentCategoryId = null;
let currentDishId = null;

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    initializeMenuManagement();
});

function initializeMenuManagement() {
    // Initialiser les gestionnaires d'événements
    initializeModals();
    initializeForms();
    initializeNotifications();
}

// === GESTION DES MODALES ===

function initializeModals() {
    // Fermer les modals en cliquant à l'extérieur
    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            closeAllModals();
        }
    });
    
    // Fermer les modals avec la touche Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });
}

function openCategoryModal(categoryId = null) {
    const modal = document.getElementById('categoryModal');
    const title = document.getElementById('categoryModalTitle');
    const form = document.getElementById('categoryForm');
    
    if (categoryId) {
        title.textContent = 'Modifier la catégorie';
        currentCategoryId = categoryId;
        // Charger les données de la catégorie si nécessaire
        loadCategoryData(categoryId);
    } else {
        title.textContent = 'Ajouter une catégorie';
        form.reset();
        currentCategoryId = null;
    }
    
    modal.classList.add('show');
    document.body.classList.add('modal-open');
}

function closeCategoryModal() {
    const modal = document.getElementById('categoryModal');
    const form = document.getElementById('categoryForm');
    
    modal.classList.remove('show');
    document.body.classList.remove('modal-open');
    form.reset();
    currentCategoryId = null;
}

function openDishModal(categoryId, dishId = null) {
    const modal = document.getElementById('dishModal');
    const title = document.getElementById('dishModalTitle');
    const form = document.getElementById('dishForm');
    
    document.getElementById('dishCategoryId').value = categoryId;
    
    if (dishId) {
        title.textContent = 'Modifier le plat';
        currentDishId = dishId;
        // Charger les données du plat si nécessaire
        loadDishData(dishId);
    } else {
        title.textContent = 'Ajouter un plat';
        form.reset();
        document.getElementById('dishCategoryId').value = categoryId;
        document.getElementById('dishAvailable').value = '1';
        currentDishId = null;
    }
    
    modal.classList.add('show');
    document.body.classList.add('modal-open');
}

function closeDishModal() {
    const modal = document.getElementById('dishModal');
    const form = document.getElementById('dishForm');
    
    modal.classList.remove('show');
    document.body.classList.remove('modal-open');
    form.reset();
    currentDishId = null;
}

function closeAllModals() {
    document.querySelectorAll('.modal.show').forEach(modal => {
        modal.classList.remove('show');
    });
    document.body.classList.remove('modal-open');
}

// === GESTION DES FORMULAIRES ===

function initializeForms() {
    // Formulaire catégorie
    const categoryForm = document.getElementById('categoryForm');
    if (categoryForm) {
        categoryForm.addEventListener('submit', handleCategorySubmit);
    }
    
    // Formulaire plat
    const dishForm = document.getElementById('dishForm');
    if (dishForm) {
        dishForm.addEventListener('submit', handleDishSubmit);
    }
}

function handleCategorySubmit(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    formData.append('action', currentCategoryId ? 'update_category' : 'add_category');
    
    if (currentCategoryId) {
        formData.append('category_id', currentCategoryId);
    }
    
    // Désactiver le bouton de soumission
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Enregistrement...</span>';
    
    fetch(window.location.pathname, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            closeCategoryModal();
            setTimeout(() => location.reload(), 1000);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur de communication avec le serveur', 'error');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function handleDishSubmit(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    formData.append('action', currentDishId ? 'update_dish' : 'add_dish');
    
    if (currentDishId) {
        formData.append('dish_id', currentDishId);
    }
    
    // Désactiver le bouton de soumission
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Enregistrement...</span>';
    
    fetch(window.location.pathname, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            closeDishModal();
            setTimeout(() => location.reload(), 1000);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur de communication avec le serveur', 'error');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

// === FONCTIONS D'ÉDITION ===

function editCategory(categoryId) {
    // Récupérer les données de la catégorie depuis le DOM
    const categoryCard = document.querySelector(`[data-category-id="${categoryId}"]`);
    if (!categoryCard) return;
    
    const name = categoryCard.querySelector('.category-title').textContent.trim();
    const descriptionElement = categoryCard.querySelector('.category-description');
    const description = descriptionElement ? descriptionElement.textContent.trim() : '';
    
    // Pré-remplir le formulaire
    document.getElementById('categoryName').value = name;
    document.getElementById('categoryDescription').value = description;
    
    openCategoryModal(categoryId);
}

function editDish(dishId) {
    // Récupérer les données du plat depuis le DOM
    const dishItem = document.querySelector(`[data-dish-id="${dishId}"]`);
    if (!dishItem) return;
    
    const name = dishItem.querySelector('.dish-name').textContent.trim();
    const descriptionElement = dishItem.querySelector('.dish-description');
    const description = descriptionElement ? descriptionElement.textContent.trim() : '';
    const priceText = dishItem.querySelector('.dish-price').textContent.trim();
    const price = priceText.replace(/[^\d]/g, ''); // Extraire les chiffres
    const isAvailable = dishItem.querySelector('input[type="checkbox"]').checked;
    const categoryId = dishItem.closest('[data-category-id]').getAttribute('data-category-id');
    
    // Pré-remplir le formulaire
    document.getElementById('dishName').value = name;
    document.getElementById('dishDescription').value = description;
    document.getElementById('dishPrice').value = price;
    document.getElementById('dishAvailable').value = isAvailable ? '1' : '0';
    
    openDishModal(categoryId, dishId);
}

// === FONCTIONS DE SUPPRESSION ===

function deleteCategory(categoryId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cette catégorie ? Cette action est irréversible.')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete_category');
    formData.append('category_id', categoryId);
    
    fetch(window.location.pathname, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            // Supprimer visuellement la catégorie
            const categoryCard = document.querySelector(`[data-category-id="${categoryId}"]`);
            if (categoryCard) {
                categoryCard.style.animation = 'fadeOut 0.3s ease';
                setTimeout(() => {
                    categoryCard.remove();
                    // Vérifier s'il reste des catégories
                    if (document.querySelectorAll('[data-category-id]').length === 0) {
                        location.reload();
                    }
                }, 300);
            }
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur de communication avec le serveur', 'error');
    });
}

function deleteDish(dishId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer ce plat ? Cette action est irréversible.')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete_dish');
    formData.append('dish_id', dishId);
    
    fetch(window.location.pathname, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            // Supprimer visuellement le plat
            const dishItem = document.querySelector(`[data-dish-id="${dishId}"]`);
            if (dishItem) {
                dishItem.style.animation = 'fadeOut 0.3s ease';
                setTimeout(() => dishItem.remove(), 300);
            }
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur de communication avec le serveur', 'error');
    });
}

// === TOGGLE DISPONIBILITÉ ===

function toggleDishAvailability(dishId, isAvailable) {
    const formData = new FormData();
    formData.append('action', 'toggle_availability');
    formData.append('dish_id', dishId);
    formData.append('is_available', isAvailable ? 1 : 0);
    
    // Trouver le toggle et le désactiver temporairement
    const dishItem = document.querySelector(`[data-dish-id="${dishId}"]`);
    const toggle = dishItem ? dishItem.querySelector('input[type="checkbox"]') : null;
    const label = dishItem ? dishItem.querySelector('.availability-label') : null;
    
    if (toggle) {
        toggle.disabled = true;
    }
    
    fetch(window.location.pathname, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            // Mettre à jour le label
            if (label) {
                label.textContent = isAvailable ? 'Disponible' : 'Indisponible';
            }
        } else {
            showNotification(data.message, 'error');
            // Remettre le toggle dans l'état précédent
            if (toggle) {
                toggle.checked = !isAvailable;
            }
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur de communication avec le serveur', 'error');
        // Remettre le toggle dans l'état précédent
        if (toggle) {
            toggle.checked = !isAvailable;
        }
    })
    .finally(() => {
        if (toggle) {
            toggle.disabled = false;
        }
    });
}

// === SYSTÈME DE NOTIFICATIONS ===

function initializeNotifications() {
    // Créer le conteneur de notifications s'il n'existe pas
    if (!document.getElementById('notifications')) {
        const container = document.createElement('div');
        container.id = 'notifications';
        container.className = 'notifications-container';
        document.body.appendChild(container);
    }
}

function showNotification(message, type = 'info', duration = 4000) {
    const container = document.getElementById('notifications');
    if (!container) return;
    
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    
    const icon = getNotificationIcon(type);
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas ${icon}"></i>
            <span class="notification-message">${message}</span>
        </div>
        <button class="notification-close" onclick="closeNotification(this)">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    container.appendChild(notification);
    
    // Animation d'entrée
    setTimeout(() => notification.classList.add('show'), 100);
    
    // Auto-suppression
    setTimeout(() => {
        closeNotification(notification.querySelector('.notification-close'));
    }, duration);
}

function getNotificationIcon(type) {
    switch (type) {
        case 'success': return 'fa-check-circle';
        case 'error': return 'fa-exclamation-circle';
        case 'warning': return 'fa-exclamation-triangle';
        default: return 'fa-info-circle';
    }
}

function closeNotification(closeBtn) {
    const notification = closeBtn.closest('.notification');
    if (notification) {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }
}

// === FONCTIONS UTILITAIRES ===

function loadCategoryData(categoryId) {
    // Cette fonction pourrait être étendue pour charger les données via AJAX
    // Pour l'instant, les données sont extraites du DOM dans editCategory()
}

function loadDishData(dishId) {
    // Cette fonction pourrait être étendue pour charger les données via AJAX
    // Pour l'instant, les données sont extraites du DOM dans editDish()
}

// === ANIMATIONS CSS ===

// Ajouter les styles d'animation si nécessaire
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeOut {
        from {
            opacity: 1;
            transform: translateY(0);
        }
        to {
            opacity: 0;
            transform: translateY(-20px);
        }
    }
    
    .modal-open {
        overflow: hidden;
    }
`;
document.head.appendChild(style);
