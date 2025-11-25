<?php
/**
 * Page de détails d'un livre
 * Emplacement : public/details-livre.php
 */

session_start();
require_once '../config/database.php';

// Récupération de l'ID du livre
$livre_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$livre_id) {
    header('Location: livres.php');
    exit;
}

try {
    // Récupération des informations du livre
    $stmt = $pdo->prepare("
        SELECT l.*, c.nom as categorie_nom, c.slug as categorie_slug 
        FROM livres l 
        INNER JOIN categories c ON l.categorie_id = c.id 
        WHERE l.id = :id
    ");
    $stmt->execute([':id' => $livre_id]);
    $livre = $stmt->fetch();
    
    if (!$livre) {
        header('Location: livres.php');
        exit;
    }
    
    // Livres similaires (même catégorie)
    $stmt_similar = $pdo->prepare("
        SELECT l.*, c.nom as categorie_nom 
        FROM livres l 
        INNER JOIN categories c ON l.categorie_id = c.id 
        WHERE l.categorie_id = :cat_id AND l.id != :livre_id 
        ORDER BY RAND() 
        LIMIT 4
    ");
    $stmt_similar->execute([
        ':cat_id' => $livre['categorie_id'],
        ':livre_id' => $livre_id
    ]);
    $livres_similaires = $stmt_similar->fetchAll();
    
} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($livre['titre']); ?> - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/details.css">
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
                    <a href="disponibles.php" class="nav-link">Disponibles</a>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="mes-emprunts.php" class="nav-link">Mes emprunts</a>
                        <a href="../auth/logout.php" class="nav-link btn-logout">Déconnexion</a>
                    <?php else: ?>
                        <a href="../auth/login.php" class="nav-link btn-login">Connexion</a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
    </header>

    <!-- Fil d'Ariane -->
    <div class="breadcrumb">
        <div class="container">
            <a href="index.php">Accueil</a>
            <span>›</span>
            <a href="livres.php">Catalogue</a>
            <span>›</span>
            <a href="livres.php?categorie=<?php echo $livre['categorie_id']; ?>">
                <?php echo htmlspecialchars($livre['categorie_nom']); ?>
            </a>
            <span>›</span>
            <span class="current"><?php echo htmlspecialchars($livre['titre']); ?></span>
        </div>
    </div>

    <!-- Détails du livre -->
    <main class="main-content">
        <div class="container">
            <div class="book-details">
                <!-- Image du livre -->
                <div class="book-image-section">
                    <div class="book-image-wrapper">
                        <img src="../<?php echo htmlspecialchars($livre['image_url']); ?>" 
                             alt="<?php echo htmlspecialchars($livre['titre']); ?>"
                             onerror="this.src='../assets/images/default-book.jpg'">
                    </div>
                    
                    <div class="book-status">
                        <?php if ($livre['quantite_disponible'] > 0): ?>
                            <div class="status-badge success">
                                <span class="status-icon">✓</span>
                                <span class="status-text">Disponible</span>
                            </div>
                            <p class="status-info">
                                <?php echo $livre['quantite_disponible']; ?> exemplaire<?php echo $livre['quantite_disponible'] > 1 ? 's' : ''; ?> disponible<?php echo $livre['quantite_disponible'] > 1 ? 's' : ''; ?>
                                sur <?php echo $livre['quantite_totale']; ?>
                            </p>
                        <?php else: ?>
                            <div class="status-badge danger">
                                <span class="status-icon">✗</span>
                                <span class="status-text">Non disponible</span>
                            </div>
                            <p class="status-info">Tous les exemplaires sont empruntés</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Informations du livre -->
                <div class="book-info-section">
                    <span class="book-category-badge">
                        <?php echo htmlspecialchars($livre['categorie_nom']); ?>
                    </span>
                    
                    <h1 class="book-title"><?php echo htmlspecialchars($livre['titre']); ?></h1>
                    
                    <p class="book-author">
                        <span class="author-label">Par</span>
                        <strong><?php echo htmlspecialchars($livre['auteur']); ?></strong>
                    </p>
                    
                    <div class="book-description">
                        <h3>Description</h3>
                        <p><?php echo nl2br(htmlspecialchars($livre['description'])); ?></p>
                    </div>
                    
                    <div class="book-metadata">
                        <h3>Informations</h3>
                        <div class="metadata-grid">
                            <?php if ($livre['isbn']): ?>
                                <div class="metadata-item">
                                    <span class="metadata-label">📖 ISBN</span>
                                    <span class="metadata-value"><?php echo htmlspecialchars($livre['isbn']); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($livre['date_publication']): ?>
                                <div class="metadata-item">
                                    <span class="metadata-label">📅 Publication</span>
                                    <span class="metadata-value"><?php echo date('d/m/Y', strtotime($livre['date_publication'])); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="metadata-item">
                                <span class="metadata-label">📚 Catégorie</span>
                                <span class="metadata-value"><?php echo htmlspecialchars($livre['categorie_nom']); ?></span>
                            </div>
                            
                            <div class="metadata-item">
                                <span class="metadata-label">📊 Statut</span>
                                <span class="metadata-value">
                                    <?php echo $livre['quantite_disponible'] > 0 ? '✓ Disponible' : '✗ Emprunté'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="book-actions">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <?php if ($livre['quantite_disponible'] > 0): ?>
                                <a href="#" class="btn btn-primary btn-large" onclick="alert('Fonctionnalité d\'emprunt à venir !'); return false;">
                                    📖 Emprunter ce livre
                                </a>
                            <?php else: ?>
                                <button class="btn btn-disabled btn-large" disabled>
                                    Non disponible
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="../auth/login.php" class="btn btn-primary btn-large">
                                Se connecter pour emprunter
                            </a>
                        <?php endif; ?>
                        
                        <a href="livres.php" class="btn btn-secondary">
                            ← Retour au catalogue
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Livres similaires -->
    <?php if (!empty($livres_similaires)): ?>
        <section class="similar-books">
            <div class="container">
                <h2 class="section-title">Livres similaires</h2>
                <div class="books-grid">
                    <?php foreach ($livres_similaires as $similar): ?>
                        <div class="book-card">
                            <div class="book-image">
                                <img src="../<?php echo htmlspecialchars($similar['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($similar['titre']); ?>"
                                     onerror="this.src='../assets/images/default-book.jpg'">
                                <?php if ($similar['quantite_disponible'] > 0): ?>
                                    <span class="badge-available">Disponible</span>
                                <?php else: ?>
                                    <span class="badge-unavailable">Emprunté</span>
                                <?php endif; ?>
                            </div>
                            <div class="book-info">
                                <h3 class="book-card-title"><?php echo htmlspecialchars($similar['titre']); ?></h3>
                                <p class="book-card-author"><?php echo htmlspecialchars($similar['auteur']); ?></p>
                                <a href="details-livre.php?id=<?php echo $similar['id']; ?>" class="btn-details">
                                    Voir détails
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. Tous droits réservés.</p>
        </div>
    </footer>
</body>
</html>