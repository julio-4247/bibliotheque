<?php
/**
 * Page des livres disponibles
 * Emplacement : public/disponibles.php
 */

require_once '../config/database.php';

// Récupération de la catégorie sélectionnée
$categorie_id = isset($_GET['categorie']) ? (int)$_GET['categorie'] : null;

// Construction de la requête - uniquement les livres disponibles
$sql = "SELECT l.*, c.nom as categorie_nom 
        FROM livres l 
        INNER JOIN categories c ON l.categorie_id = c.id 
        WHERE l.quantite_disponible > 0";

$params = [];

if ($categorie_id) {
    $sql .= " AND l.categorie_id = :categorie_id";
    $params[':categorie_id'] = $categorie_id;
}

$sql .= " ORDER BY l.quantite_disponible DESC, l.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $livres = $stmt->fetchAll();
    
    // Récupération des catégories
    $stmt_cat = $pdo->query("SELECT * FROM categories ORDER BY nom");
    $categories = $stmt_cat->fetchAll();
    
    // Statistiques
    $stmt_stats = $pdo->query("
        SELECT 
            COUNT(*) as total_disponibles,
            SUM(quantite_disponible) as exemplaires_disponibles
        FROM livres 
        WHERE quantite_disponible > 0
    ");
    $stats = $stmt_stats->fetch();
    
} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Livres Disponibles</title>
    <link rel="stylesheet" href="../assets/css/livres.css">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/favicon-16x16.png">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <a href="index.php" class="logo-link">
                    <img src="../assets/images/logo.png" alt="Logo" class="logo-img">
                    <h1><?php echo SITE_NAME; ?></h1>
                </a>
                
                <nav class="main-nav">
                    <a href="index.php" class="nav-link">Accueil</a>
                    <a href="livres.php" class="nav-link">Catalogue</a>
                    <a href="disponibles.php" class="nav-link active">Disponibles</a>
                    <a href="../auth/login.php" class="nav-link btn-login">Connexion</a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Bannière d'information -->
    <div class="info-banner">
        <div class="container">
            <div class="banner-content">
                <div class="banner-icon">✓</div>
                <div class="banner-text">
                    <h3>Livres disponibles à l'emprunt</h3>
                    <p><?php echo $stats['total_disponibles']; ?> titre<?php echo $stats['total_disponibles'] > 1 ? 's' : ''; ?> 
                       • <?php echo $stats['exemplaires_disponibles']; ?> exemplaire<?php echo $stats['exemplaires_disponibles'] > 1 ? 's' : ''; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtres par catégorie -->
    <section class="filters-section">
        <div class="container">
            <div class="filters-header">
                <h2>Filtrer par catégorie</h2>
            </div>
            
            <div class="filters-grid">
                <a href="disponibles.php" 
                   class="filter-btn <?php echo !$categorie_id ? 'active' : ''; ?>">
                    📚 Toutes les catégories
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="?categorie=<?php echo $cat['id']; ?>" 
                       class="filter-btn <?php echo $categorie_id == $cat['id'] ? 'active' : ''; ?>">
                        <?php 
                        $icons = ['Roman' => '📖', 'Science' => '🔬', 'Conte' => '🧚', 'Action' => '⚔️', 'Horreur' => '👻'];
                        echo $icons[$cat['nom']] ?? '📚'; 
                        ?>
                        <?php echo htmlspecialchars($cat['nom']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Liste des livres -->
    <main class="main-content">
        <div class="container">
            <div class="results-header">
                <h2 class="results-title">
                    <?php 
                    if ($categorie_id) {
                        $cat_name = array_filter($categories, fn($c) => $c['id'] == $categorie_id);
                        echo htmlspecialchars(reset($cat_name)['nom']) . " - Disponibles";
                    } else {
                        echo "Tous les livres disponibles";
                    }
                    ?>
                </h2>
                <span class="results-count">
                    <?php echo count($livres); ?> livre<?php echo count($livres) > 1 ? 's' : ''; ?>
                </span>
            </div>

            <?php if (empty($livres)): ?>
                <div class="no-results">
                    <div class="no-results-icon">📚</div>
                    <h3>Aucun livre disponible</h3>
                    <p>Tous les livres de cette catégorie sont actuellement empruntés</p>
                    <a href="disponibles.php" class="btn-primary">Voir tous les livres disponibles</a>
                </div>
            <?php else: ?>
                <div class="books-grid">
                    <?php foreach ($livres as $livre): ?>
                        <div class="book-card">
                            <div class="book-image-container">
                                <img src="../<?php echo htmlspecialchars($livre['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($livre['titre']); ?>"
                                     class="book-image"
                                     onerror="this.src='../assets/images/default-book.jpg'">
                                
                                <div class="book-overlay">
                                    <a href="details-livre.php?id=<?php echo $livre['id']; ?>" class="btn-view">
                                        👁️ Voir détails
                                    </a>
                                </div>
                                
                                <span class="badge badge-success">
                                    ✓ <?php echo $livre['quantite_disponible']; ?> disponible<?php echo $livre['quantite_disponible'] > 1 ? 's' : ''; ?>
                                </span>
                            </div>
                            
                            <div class="book-content">
                                <span class="book-category">
                                    <?php echo htmlspecialchars($livre['categorie_nom']); ?>
                                </span>
                                <h3 class="book-title">
                                    <?php echo htmlspecialchars($livre['titre']); ?>
                                </h3>
                                <p class="book-author">
                                    ✍️ <?php echo htmlspecialchars($livre['auteur']); ?>
                                </p>
                                
                                <?php if ($livre['description']): ?>
                                    <p class="book-description">
                                        <?php 
                                        $desc = htmlspecialchars($livre['description']);
                                        echo strlen($desc) > 100 ? substr($desc, 0, 100) . '...' : $desc;
                                        ?>
                                    </p>
                                <?php endif; ?>
                                
                                <div class="availability-info">
                                    <span class="availability-label">Disponibilité :</span>
                                    <div class="availability-bar">
                                        <div class="availability-fill" style="width: <?php echo ($livre['quantite_disponible'] / $livre['quantite_totale']) * 100; ?>%"></div>
                                    </div>
                                    <span class="availability-text">
                                        <?php echo $livre['quantite_disponible']; ?> / <?php echo $livre['quantite_totale']; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. Tous droits réservés.</p>
        </div>
    </footer>

    <style>
        /* Styles spécifiques pour la page disponibles */
        .info-banner {
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            color: white;
            padding: 25px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        }

        .banner-content {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .banner-icon {
            font-size: 3rem;
            background: rgba(255, 255, 255, 0.2);
            padding: 20px;
            border-radius: 50%;
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .banner-text h3 {
            font-size: 1.8rem;
            margin-bottom: 8px;
        }

        .banner-text p {
            font-size: 1.1rem;
            opacity: 0.95;
        }

        .availability-info {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e0e0e0;
        }

        .availability-label {
            font-size: 0.9rem;
            color: #666;
            font-weight: 600;
            display: block;
            margin-bottom: 8px;
        }

        .availability-bar {
            height: 8px;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 5px;
        }

        .availability-fill {
            height: 100%;
            background: linear-gradient(135deg, #4caf50, #45a049);
            transition: width 0.3s ease;
        }

        .availability-text {
            font-size: 0.85rem;
            color: #4caf50;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .banner-content {
                flex-direction: column;
                text-align: center;
            }

            .banner-icon {
                width: 60px;
                height: 60px;
                font-size: 2rem;
            }

            .banner-text h3 {
                font-size: 1.4rem;
            }

            .banner-text p {
                font-size: 1rem;
            }
        }
    </style>
</body>
</html>