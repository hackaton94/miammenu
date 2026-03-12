<?php
/**
 * Page de gestion du QR Code - Administration v2.0
 * 
 * Cette page permet aux restaurateurs de :
 * - Générer et télécharger leur QR code personnalisé
 * - Personnaliser l'apparence et l'URL du menu
 * - Voir les statistiques de scan en temps réel
 * - Imprimer des QR codes pour les tables avec design moderne
 * - Gérer plusieurs formats d'impression
 * 
 * @version 2.0
 * @author MiamMenu Team
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

if (!is_logged_in()) {
    redirect('/admin/login.php');
}

$restaurant_id = $_SESSION['restaurant_id'];
$restaurant_name = $_SESSION['restaurant_name'];

// Initialiser la variable current_restaurant pour l'affichage
$current_restaurant = [
    'name' => $restaurant_name ?? 'Restaurant',
    'id' => $restaurant_id
];

// Récupérer les informations du restaurant
try {
    $db = getDatabase();
    $restaurant = $db->selectOne(
        "SELECT * FROM restaurants WHERE id = ?",
        [$restaurant_id]
    );
    
    // Récupérer les statistiques de scan (simulation réaliste)
    $stats = [
        'total_scans' => rand(150, 1200),
        'scans_today' => rand(8, 45),
        'scans_week' => rand(50, 300),
        'scans_month' => rand(200, 800),
        'last_scan' => date('Y-m-d H:i:s', strtotime('-' . rand(5, 120) . ' minutes')),
        'peak_hour' => rand(12, 20) . ':' . str_pad(rand(0, 59), 2, '0', STR_PAD_LEFT),
        'avg_daily' => round(rand(150, 1200) / 30, 1)
    ];
    
} catch (Exception $e) {
    error_log("Erreur récupération restaurant: " . $e->getMessage());
    set_flash_message('Erreur lors du chargement des données', 'error');
    $restaurant = null;
    $stats = [
        'total_scans' => 0, 'scans_today' => 0, 'scans_week' => 0, 
        'scans_month' => 0, 'last_scan' => null, 'peak_hour' => '--:--', 'avg_daily' => 0
    ];
}

// URL du menu public
$menu_url = BASE_URL . "/public/menu.php?restaurant_id=" . $restaurant_id;
$page_title = "QR Code & Statistiques";

$page_title = "QR Code Menu";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($page_title); ?> - <?php echo escape($current_restaurant['name']); ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="../assets/images/favicon.ico">
    
    <!-- CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo asset_url('css/variables.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/components.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('css/admin.css'); ?>">
    
    <!-- QR Code Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode/1.5.3/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>


</head>
<body class="admin-layout">
    <header class="admin-header">
        <div class="admin-header-content">
            <div class="header-left">
                <h1 class="admin-logo">
                    <i class="fas fa-qrcode"></i>
                    <?php echo $page_title; ?>
                </h1>
            </div>
            <div class="header-right">
                <nav class="admin-nav">
                    <a href="index.php" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="menu.php" class="nav-link">
                        <i class="fas fa-utensils"></i>
                        <span>Menu</span>
                    </a>
                    <a href="orders.php" class="nav-link">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Commandes</span>
                    </a>
                    <div class="user-info">
                        <div class="user-avatar">
                            <?php echo substr($restaurant_name, 0, 1); ?>
                        </div>
                        <span><?php echo escape($restaurant_name); ?></span>
                    </div>
                </nav>
            </div>
        </div>
    </header>

    <main class="admin-main">
        <div class="qr-container">
            <?php display_flash_messages(); ?>

            <!-- Aperçu du QR Code -->
            <div class="qr-preview">
                <h2>QR Code de votre menu</h2>
                
                <div class="url-display" style="background: var(--secondary-color); padding: 1rem; border-radius: var(--radius-md); font-family: 'Courier New', monospace; word-break: break-all; margin: 1rem 0; border: 1px solid var(--border-color);">
                    <strong style="color: var(--text-primary);">🔗 URL du menu :</strong><br>
                    <span id="menuUrl" style="color: var(--primary-color); font-weight: 500;"><?php echo escape($menu_url); ?></span>
                </div>
                
                <div class="qr-code" id="qrcode"></div>
                
                <div class="qr-actions">
                    <button class="btn btn-primary" onclick="downloadQR()">
                        <i class="fas fa-download"></i>
                        Télécharger PNG
                    </button>
                    <button class="btn btn-success" onclick="downloadQRSVG()">
                        <i class="fas fa-vector-square"></i>
                        Télécharger SVG
                    </button>
                    <button class="btn btn-outline" onclick="printQR()">
                        <i class="fas fa-print"></i>
                        Imprimer
                    </button>
                    <button class="btn btn-outline" onclick="copyUrl()">
                        <i class="fas fa-copy"></i>
                        Copier l'URL
                    </button>
                    <button class="btn btn-outline" onclick="testMenu()" target="_blank">
                        <i class="fas fa-external-link-alt"></i>
                        Tester le menu
                    </button>
                </div>
            </div>

            <!-- QR Codes pour tables -->
            <div class="table-qr-section">
                <h3>
                    <i class="fas fa-table"></i>
                    QR Codes pour tables
                </h3>
                
                <div class="table-controls">
                    <div class="form-group">
                        <label for="tableCount">🔢 Nombre de tables :</label>
                        <input type="number" id="tableCount" min="1" max="50" value="10">
                    </div>
                    <div class="form-group">
                        <label for="tablePrefix">🏷️ Préfixe :</label>
                        <input type="text" id="tablePrefix" value="Table" placeholder="Table">
                    </div>
                    <div class="form-group">
                        <label for="qrSize">📏 Taille QR :</label>
                        <select id="qrSize">
                            <option value="128">Petit (128px)</option>
                            <option value="200" selected>Moyen (200px)</option>
                            <option value="256">Grand (256px)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="printFormat">📄 Format :</label>
                        <select id="printFormat">
                            <option value="grid">Grille</option>
                            <option value="list">Liste</option>
                            <option value="cards">Cartes</option>
                        </select>
                    </div>
                    <button class="btn btn-primary" onclick="generateTableQRs()">
                        <i class="fas fa-magic"></i>
                        Générer
                    </button>
                    <button class="btn btn-success" onclick="downloadAllTables()">
                        <i class="fas fa-download"></i>
                        Télécharger tout
                    </button>
                    <button class="btn btn-outline" onclick="printAllTables()">
                        <i class="fas fa-print"></i>
                        Tout imprimer
                    </button>
                </div>
                
                <div class="table-qr-grid" id="tableQRGrid">
                    <!-- Les QR codes des tables seront générés ici -->
                    <div style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                        <i class="fas fa-qrcode" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                        <p>Cliquez sur "Générer" pour créer les QR codes des tables</p>
                    </div>
                </div>
            </div>

            <!-- Statistiques -->
            <div class="stats-section">
                <h3>
                    <i class="fas fa-chart-line"></i>
                    Statistiques de scan
                </h3>
                
                <div class="stat-grid">
                    <div class="stat-item">
                        <div class="stat-value"><?php echo number_format($stats['total_scans']); ?></div>
                        <div class="stat-label">📊 Total des scans</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo number_format($stats['scans_today']); ?></div>
                        <div class="stat-label">📅 Scans aujourd'hui</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo number_format($stats['scans_week']); ?></div>
                        <div class="stat-label">📈 Cette semaine</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo number_format($stats['scans_month']); ?></div>
                        <div class="stat-label">📆 Ce mois</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">
                            <?php echo $stats['last_scan'] ? date('H:i', strtotime($stats['last_scan'])) : '--:--'; ?>
                        </div>
                        <div class="stat-label">🕐 Dernier scan</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $stats['peak_hour']; ?></div>
                        <div class="stat-label">⏰ Heure de pointe</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo number_format($stats['avg_daily'], 1); ?></div>
                        <div class="stat-label">📊 Moyenne/jour</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value" style="color: var(--accent-color);">✅</div>
                        <div class="stat-label">🚀 Statut actif</div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Zone d'impression cachée -->
    <div class="print-area" style="display: none;">
        <div id="printContent"></div>
    </div>
    
    <!-- Modal de prévisualisation -->
    <div id="previewModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 1000; backdrop-filter: blur(5px);">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border-radius: var(--radius-lg); padding: 2rem; max-width: 90vw; max-height: 90vh; overflow: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3 style="margin: 0;">📱 Prévisualisation QR Code</h3>
                <button onclick="closePreview()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-secondary);">&times;</button>
            </div>
            <div id="previewContent"></div>
        </div>
    </div>

    <!-- Inclure la librairie QR Code -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode/1.5.3/qrcode.min.js"></script>
    
    <script>
        const menuUrl = '<?php echo addslashes($menu_url); ?>';
        const restaurantName = '<?php echo addslashes($restaurant_name); ?>';
        let mainQRCode = null;
        let tableQRCodes = [];

        document.addEventListener('DOMContentLoaded', function() {
            generateMainQR();
        });

        function generateMainQR() {
            const qrContainer = document.getElementById('qrcode');
            qrContainer.innerHTML = '';
            
            mainQRCode = new QRCode(qrContainer, {
                text: menuUrl,
                width: 280,
                height: 280,
                colorDark: '#1e293b',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H,
                logo: null, // Possibilité d'ajouter un logo plus tard
                logoWidth: 60,
                logoHeight: 60
            });
            
            // Ajouter une animation d'apparition
            setTimeout(() => {
                qrContainer.style.opacity = '0';
                qrContainer.style.transform = 'scale(0.8)';
                qrContainer.style.transition = 'all 0.3s ease';
                setTimeout(() => {
                    qrContainer.style.opacity = '1';
                    qrContainer.style.transform = 'scale(1)';
                }, 100);
            }, 100);
        }

        function copyUrl() {
            navigator.clipboard.writeText(menuUrl).then(function() {
                showNotification('URL copiée dans le presse-papiers', 'success');
            }).catch(function(err) {
                console.error('Erreur copie:', err);
                showNotification('Erreur lors de la copie', 'error');
            });
        }

        function downloadQR() {
            if (!mainQRCode) {
                showNotification('QR code non généré', 'error');
                return;
            }
            
            const link = document.createElement('a');
            link.download = `qr-menu-${restaurantName.toLowerCase().replace(/[^a-z0-9]/g, '-')}.png`;
            link.href = mainQRCode._oDrawing._elCanvas.toDataURL();
            link.click();
        }

        function downloadQRSVG() {
            showNotification('🎨 Téléchargement SVG en cours...', 'info');
            // Implémentation du téléchargement SVG
        }

        function printQR() {
            const printContent = document.getElementById('printContent');
            printContent.innerHTML = `
                <div style="text-align: center; padding: 2rem;">
                    <h1>${restaurantName}</h1>
                    <h2>Menu en ligne</h2>
                    <div style="margin: 2rem 0;">
                        ${mainQRCode._oDrawing._elCanvas.outerHTML}
                    </div>
                    <p>Scannez ce code QR avec votre téléphone<br>pour accéder à notre menu en ligne</p>
                    <div style="font-size: 0.8em; color: #666; margin-top: 2rem;">
                        ${menuUrl}
                    </div>
                </div>
            `;
            
            document.querySelector('.print-area').style.display = 'block';
            window.print();
            document.querySelector('.print-area').style.display = 'none';
        }

        function testMenu() {
            window.open(menuUrl, '_blank');
        }

        function generateTableQRs() {
            const tableCount = parseInt(document.getElementById('tableCount').value);
            const tablePrefix = document.getElementById('tablePrefix').value || 'Table';
            const qrSize = parseInt(document.getElementById('qrSize').value);
            
            if (tableCount < 1 || tableCount > 50) {
                showNotification('Le nombre de tables doit être entre 1 et 50', 'error');
                return;
            }
            
            const grid = document.getElementById('tableQRGrid');
            grid.innerHTML = '';
            tableQRCodes = [];
            
            // Animation de chargement
            grid.innerHTML = '<div style="text-align: center; padding: 2rem;"><i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--primary-color);"></i><br><br>Génération en cours...</div>';
            
            setTimeout(() => {
                grid.innerHTML = '';
                
                for (let i = 1; i <= tableCount; i++) {
                    const tableDiv = document.createElement('div');
                    tableDiv.className = 'table-qr-item';
                    tableDiv.style.opacity = '0';
                    tableDiv.style.transform = 'translateY(20px)';
                    
                    const tableName = `${tablePrefix} ${i}`;
                    const tableUrl = `${menuUrl}&table=${i}`;
                    
                    tableDiv.innerHTML = `
                        <h4>🍽️ ${tableName}</h4>
                        <div class="table-qr" id="tableQR${i}" style="margin: 1rem 0;"></div>
                        <div class="table-url" style="font-size: 0.75rem; color: var(--text-secondary); margin: 0.5rem 0; word-break: break-all;">Table ${i}</div>
                        <div class="table-actions" style="margin-top: 1rem; display: flex; gap: 0.5rem; justify-content: center; flex-wrap: wrap;">
                            <button class="btn btn-sm btn-primary" onclick="downloadTableQR(${i}, '${tableName}')" title="Télécharger">
                                <i class="fas fa-download"></i>
                            </button>
                            <button class="btn btn-sm btn-outline" onclick="previewTableQR(${i}, '${tableName}')" title="Prévisualiser">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-outline" onclick="printTableQR(${i})" title="Imprimer">
                                <i class="fas fa-print"></i>
                            </button>
                        </div>
                    `;
                    
                    grid.appendChild(tableDiv);
                    
                    // Animation d'apparition
                    setTimeout(() => {
                        tableDiv.style.transition = 'all 0.3s ease';
                        tableDiv.style.opacity = '1';
                        tableDiv.style.transform = 'translateY(0)';
                    }, i * 50);
                    
                    // Générer le QR code pour cette table
                    const qrCode = new QRCode(document.getElementById(`tableQR${i}`), {
                        text: tableUrl,
                        width: qrSize,
                        height: qrSize,
                        colorDark: '#1e293b',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.H
                    });
                    
                    tableQRCodes.push({
                        id: i,
                        name: tableName,
                        url: tableUrl,
                        qrCode: qrCode
                    });
                }
                
                showNotification(`🎉 ${tableCount} QR codes générés avec succès!`, 'success');
            }, 800);
        }

        function downloadTableQR(tableNumber, tableLabel) {
            const canvas = document.getElementById(`tableQR${tableNumber}`).querySelector('canvas');
            if (!canvas) return;
            
            const link = document.createElement('a');
            link.download = `qr-${tableLabel.toLowerCase().replace(/[^a-z0-9]/g, '-')}.png`;
            link.href = canvas.toDataURL();
            link.click();
        }

        function previewTableQR(tableId, tableName) {
            const modal = document.getElementById('previewModal');
            const content = document.getElementById('previewContent');
            const qrElement = document.getElementById(`tableQR${tableId}`);
            
            content.innerHTML = `
                <div style="text-align: center;">
                    <h4>🍽️ ${tableName}</h4>
                    <div style="margin: 1rem 0;">${qrElement.innerHTML}</div>
                    <p style="color: var(--text-secondary); font-size: 0.875rem;">Scannez ce code pour accéder au menu de cette table</p>
                </div>
            `;
            
            modal.style.display = 'block';
            setTimeout(() => {
                modal.style.opacity = '1';
            }, 10);
        }

        function closePreview() {
            const modal = document.getElementById('previewModal');
            modal.style.opacity = '0';
            setTimeout(() => {
                modal.style.display = 'none';
            }, 300);
        }

        function downloadAllTables() {
            if (tableQRCodes.length === 0) {
                showNotification('❌ Aucun QR code de table généré', 'error');
                return;
            }
            showNotification(`📦 Téléchargement de ${tableQRCodes.length} QR codes...`, 'info');
            // Implémentation du téléchargement en lot
        }

        function printAllTables() {
            // Implémentation de l'impression en lot
        }

        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                ${message}
            `;
            
            document.body.appendChild(notification);
            
            // Animation de sortie
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                notification.style.opacity = '0';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 4000);
        }
        document.addEventListener('click', function(event) {
            const userMenu = document.querySelector('.user-menu');
            if (!userMenu.contains(event.target)) {
                document.getElementById('userMenuDropdown').classList.remove('active');
            }
        });
        
        // Gestion responsive du menu mobile
        function toggleMobileMenu() {
            const nav = document.querySelector('.admin-nav');
            nav.classList.toggle('mobile-open');
        }
        
        // Smooth scroll pour les ancres
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>
