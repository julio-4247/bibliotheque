<?php

// Inclure la configuration de la base de données
require_once '../config/database.php';

// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté (optionnel)
if (!isset($_SESSION['user_id'])) {
    // Rediriger vers la page de connexion si nécessaire
    // header('Location: login.php');
    // exit;
}

// Traitement des actions PHP si nécessaire
$message = '';
$type_message = '';

// Récupérer les livres depuis la base de données
$livres = [];
try {
    $stmt = $pdo->query("SELECT * FROM livres ORDER BY id DESC");
    $livres = $stmt->fetchAll();
} catch (PDOException $e) {
    $message = "Erreur lors de la récupération des livres: " . $e->getMessage();
    $type_message = 'danger';
}

// Traitement de la suppression
if (isset($_POST['delete_livre'])) {
    $livre_id = $_POST['livre_id'];
    
    try {
        // Vérifier d'abord si le livre est disponible
        $stmt = $pdo->prepare("SELECT disponible FROM livres WHERE id = ?");
        $stmt->execute([$livre_id]);
        $livre = $stmt->fetch();
        
        if ($livre && $livre['disponible']) {
            // Supprimer le livre
            $stmt = $pdo->prepare("DELETE FROM livres WHERE id = ?");
            $stmt->execute([$livre_id]);
            
            $message = "Livre supprimé avec succès !";
            $type_message = 'success';
            
            // Recharger la liste des livres
            $stmt = $pdo->query("SELECT * FROM livres ORDER BY id DESC");
            $livres = $stmt->fetchAll();
        } else {
            $message = "Ce livre est marqué comme indisponible et ne peut pas être supprimé.";
            $type_message = 'warning';
        }
    } catch (PDOException $e) {
        $message = "Erreur lors de la suppression: " . $e->getMessage();
        $type_message = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion de Bibliothèque</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/livre.css">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/favicon-16x16.png">
    <link rel="stylesheet" href="Chargement.css">
    <style>
        /* ========================================
   VARIABLES & RESET
   ======================================== */
:root {
    --primary-color: #1e90ff;
    --secondary-color: #4169e1;
    --accent-color: #00bfff;
    --success-color: #28a745;
    --warning-color: #ffc107;
    --danger-color: #dc3545;
    --dark-bg: rgba(15, 23, 42, 0.95);
    --card-bg: rgba(30, 41, 59, 0.9);
    --text-light: #e2e8f0;
    --text-muted: #94a3b8;
    --border-color: rgba(148, 163, 184, 0.2);
    --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.1);
    --shadow-md: 0 4px 20px rgba(0, 0, 0, 0.15);
    --shadow-lg: 0 10px 40px rgba(0, 0, 0, 0.25);
    --transition-base: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    line-height: 1.6;
    color: var(--text-light);
    overflow-x: hidden;
    background: #0f172a;
}

/* ========================================
   VIDEO BACKGROUND
   ======================================== */
.background-video {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    object-fit: cover;
    z-index: -2;
    filter: brightness(0.3) blur(2px);
}

body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, 
        rgba(30, 144, 255, 0.1) 0%, 
        rgba(0, 0, 0, 0.8) 100%);
    z-index: -1;
    pointer-events: none;
}

/* ========================================
   HEADER STYLING
   ======================================== */
header {
    background: var(--dark-bg);
    backdrop-filter: blur(10px);
    border-bottom: 1px solid var(--border-color);
    padding: 1.5rem 0;
    box-shadow: var(--shadow-md);
    position: sticky;
    top: 0;
    z-index: 1000;
    animation: slideDown 0.5s ease-out;
}

@keyframes slideDown {
    from {
        transform: translateY(-100%);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.logo img {
    width: 90px;
    height: auto;
    filter: drop-shadow(0 0 20px rgba(30, 144, 255, 0.6));
    transition: var(--transition-base);
}

.logo img:hover {
    transform: scale(1.1) rotate(5deg);
    filter: drop-shadow(0 0 30px rgba(30, 144, 255, 0.8));
}

.header-title {
    text-align: center;
    flex-grow: 1;
}

.header-title h1 {
    font-size: 2.5rem;
    font-weight: 700;
    background: linear-gradient(135deg, #1e90ff, #00bfff, #87ceeb);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-shadow: none;
    margin-bottom: 0.5rem;
    animation: glow 2s ease-in-out infinite alternate;
}

@keyframes glow {
    from {
        filter: drop-shadow(0 0 10px rgba(30, 144, 255, 0.5));
    }
    to {
        filter: drop-shadow(0 0 20px rgba(30, 144, 255, 0.8));
    }
}

.header-title p {
    font-size: 1.1rem;
    color: var(--text-muted);
    font-weight: 300;
}

.menu-icon {
    font-size: 30px;
    cursor: pointer;
    color: var(--accent-color);
    transition: var(--transition-base);
    padding: 10px;
    border-radius: 8px;
}

.menu-icon:hover {
    background: rgba(30, 144, 255, 0.1);
    transform: scale(1.1);
    color: #fff;
}

/* ========================================
   NAVIGATION
   ======================================== */
.navbar {
    background: var(--card-bg) !important;
    backdrop-filter: blur(10px);
    padding: 1rem 0;
    box-shadow: var(--shadow-sm);
    animation: fadeIn 0.5s ease-out;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.navbar .nav-link {
    color: var(--accent-color) !important;
    font-size: 1.1rem !important;
    font-weight: 500;
    padding: 0.75rem 1.5rem !important;
    border-radius: 8px;
    transition: var(--transition-base);
    position: relative;
    overflow: hidden;
}

.navbar .nav-link::before {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    width: 0;
    height: 2px;
    background: var(--primary-color);
    transition: var(--transition-base);
    transform: translateX(-50%);
}

.navbar .nav-link:hover::before {
    width: 80%;
}

.navbar .nav-link:hover {
    background: rgba(30, 144, 255, 0.1);
    color: #fff !important;
    transform: translateY(-2px);
}

/* ========================================
   ALERTS
   ======================================== */
.alert {
    border: none;
    border-radius: 12px;
    padding: 1rem 1.5rem;
    box-shadow: var(--shadow-md);
    backdrop-filter: blur(10px);
    animation: slideInRight 0.5s ease-out;
    position: relative;
    overflow: hidden;
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.alert::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: currentColor;
}

.alert-success {
    background: rgba(40, 167, 69, 0.15);
    color: #4ade80;
    border-left: 4px solid #4ade80;
}

.alert-danger {
    background: rgba(220, 53, 69, 0.15);
    color: #f87171;
    border-left: 4px solid #f87171;
}

.alert-warning {
    background: rgba(255, 193, 7, 0.15);
    color: #fbbf24;
    border-left: 4px solid #fbbf24;
}

/* ========================================
   CARDS
   ======================================== */
.card {
    background: var(--card-bg);
    backdrop-filter: blur(10px);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    box-shadow: var(--shadow-lg);
    transition: var(--transition-base);
    animation: fadeInUp 0.6s ease-out;
    overflow: hidden;
}

@keyframes fadeInUp {
    from {
        transform: translateY(30px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 50px rgba(30, 144, 255, 0.3);
    border-color: rgba(30, 144, 255, 0.4);
}

.card-header {
    background: linear-gradient(135deg, rgba(30, 144, 255, 0.2), rgba(65, 105, 225, 0.2));
    border-bottom: 1px solid var(--border-color);
    padding: 1.5rem;
    border-radius: 16px 16px 0 0;
}

.card-header h2 {
    font-size: 1.8rem;
    font-weight: 600;
    color: var(--accent-color);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.card-header h2::before {
    content: '📚';
    font-size: 1.5rem;
}

.card-body {
    padding: 2rem;
}

/* ========================================
   TABLE STYLING
   ======================================== */
.table {
    color: var(--text-light);
    margin-bottom: 0;
}

.table thead th {
    background: rgba(30, 144, 255, 0.1);
    color: var(--accent-color);
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.9rem;
    letter-spacing: 0.5px;
    padding: 1rem;
    border: none;
    position: sticky;
    top: 0;
    z-index: 10;
}

.table tbody tr {
    background: rgba(30, 41, 59, 0.5);
    border-bottom: 1px solid var(--border-color);
    transition: var(--transition-base);
}

.table tbody tr:hover {
    background: rgba(30, 144, 255, 0.1);
    transform: scale(1.01);
    box-shadow: var(--shadow-sm);
}

.table tbody td {
    padding: 1rem;
    vertical-align: middle;
    border: none;
}

.table tbody td img {
    border-radius: 8px;
    box-shadow: var(--shadow-sm);
    transition: var(--transition-base);
}

.table tbody td img:hover {
    transform: scale(1.5);
    box-shadow: var(--shadow-md);
    z-index: 100;
}

/* ========================================
   FORM STYLING
   ======================================== */
.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    font-weight: 600;
    color: var(--accent-color);
    margin-bottom: 0.5rem;
    font-size: 0.95rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.form-control {
    background: rgba(30, 41, 59, 0.6);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    padding: 0.75rem 1rem;
    color: var(--text-light);
    font-size: 1rem;
    transition: var(--transition-base);
    width: 100%;
}

.form-control:focus {
    background: rgba(30, 41, 59, 0.8);
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(30, 144, 255, 0.2);
    outline: none;
    transform: translateY(-2px);
}

.form-control::placeholder {
    color: var(--text-muted);
}

textarea.form-control {
    resize: vertical;
    min-height: 120px;
}

.form-text {
    color: var(--text-muted);
    font-size: 0.85rem;
    margin-top: 0.25rem;
}

/* ========================================
   BUTTONS
   ======================================== */
.btn {
    padding: 0.75rem 1.5rem;
    font-weight: 600;
    border-radius: 10px;
    border: none;
    cursor: pointer;
    transition: var(--transition-base);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-size: 0.9rem;
    position: relative;
    overflow: hidden;
}

.btn::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    transform: translate(-50%, -50%);
    transition: width 0.6s, height 0.6s;
}

.btn:hover::before {
    width: 300px;
    height: 300px;
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: #fff;
    box-shadow: 0 4px 15px rgba(30, 144, 255, 0.4);
}

.btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 25px rgba(30, 144, 255, 0.6);
}

.btn-secondary {
    background: rgba(148, 163, 184, 0.2);
    color: var(--text-light);
    border: 1px solid var(--border-color);
}

.btn-secondary:hover {
    background: rgba(148, 163, 184, 0.3);
    border-color: var(--text-muted);
    transform: translateY(-2px);
}

.btn-warning {
    background: linear-gradient(135deg, #fbbf24, #f59e0b);
    color: #000;
    box-shadow: 0 4px 15px rgba(251, 191, 36, 0.4);
}

.btn-warning:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 25px rgba(251, 191, 36, 0.6);
}

.btn-danger {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: #fff;
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.4);
}

.btn-danger:hover:not(:disabled) {
    transform: translateY(-3px);
    box-shadow: 0 6px 25px rgba(239, 68, 68, 0.6);
}

.btn-danger:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    background: linear-gradient(135deg, #6b7280, #4b5563);
}

.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.85rem;
}

/* ========================================
   IMAGE PREVIEW
   ======================================== */
#imagePreview {
    border-radius: 12px;
    box-shadow: var(--shadow-md);
    border: 3px solid var(--border-color);
    transition: var(--transition-base);
    animation: zoomIn 0.5s ease-out;
}

@keyframes zoomIn {
    from {
        transform: scale(0);
        opacity: 0;
    }
    to {
        transform: scale(1);
        opacity: 1;
    }
}

#imagePreview:hover {
    transform: scale(1.05);
    box-shadow: var(--shadow-lg);
    border-color: var(--primary-color);
}

/* ========================================
   LOADING SPINNER
   ======================================== */
.spinner {
    border: 6px solid rgba(30, 144, 255, 0.2);
    border-top: 6px solid var(--primary-color);
    border-radius: 50%;
    width: 70px;
    height: 70px;
    animation: spin 1s linear infinite;
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 9999;
    box-shadow: 0 0 30px rgba(30, 144, 255, 0.5);
}

@keyframes spin {
    0% { transform: translate(-50%, -50%) rotate(0deg); }
    100% { transform: translate(-50%, -50%) rotate(360deg); }
}

/* ========================================
   UTILITY CLASSES
   ======================================== */
.d-none {
    display: none !important;
}

.text-white {
    color: #fff !important;
}

/* ========================================
   SCROLLBAR STYLING
   ======================================== */
::-webkit-scrollbar {
    width: 12px;
}

::-webkit-scrollbar-track {
    background: rgba(15, 23, 42, 0.5);
}

::-webkit-scrollbar-thumb {
    background: linear-gradient(180deg, var(--primary-color), var(--secondary-color));
    border-radius: 6px;
    border: 2px solid rgba(15, 23, 42, 0.5);
}

::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(180deg, var(--secondary-color), var(--primary-color));
}

/* ========================================
   RESPONSIVE DESIGN
   ======================================== */
@media (max-width: 768px) {
    .header-title h1 {
        font-size: 1.8rem;
    }

    .header-title p {
        font-size: 0.9rem;
    }

    .logo img {
        width: 70px;
    }

    .card-header h2 {
        font-size: 1.4rem;
    }

    .table {
        font-size: 0.85rem;
    }

    .btn {
        padding: 0.6rem 1.2rem;
        font-size: 0.85rem;
    }

    .navbar .nav-link {
        font-size: 1rem !important;
        padding: 0.5rem 1rem !important;
    }
}

@media (max-width: 576px) {
    .header-title h1 {
        font-size: 1.5rem;
    }

    .card-body {
        padding: 1rem;
    }

    .table thead th,
    .table tbody td {
        padding: 0.75rem 0.5rem;
    }
}
    </style>
</head>

<body>
    <video autoplay muted loop class="background-video">
        <source src="..assets/videos/reading.mp4" type="video/mp4">
        Votre navigateur ne supporte pas les vidéos HTML5.
    </video>

    <header class="container mt-4">
        <div class="d-flex justify-content-between align-items-center">
            <div class="logo">
                <a href="./adminges.php">
                    <img src="../assets/images/logo.png" alt="logo" width="100">
                </a>
            </div>
            <div class="header-title text-white">
                <h1>Bienvenue à la Bibliothèque</h1>
                <p>Gérez vos livres avec simplicité et efficacité.</p>
            </div>
            <div class="menu-icon text-white" onclick="toggleMenu()" style="font-size: 30px; cursor: pointer;">
                &#9776;
            </div>
        </div>
    </header>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark" id="navbar" style="display: none;">
        <div class="container">
            <a class="nav-link" href="#" onclick="showSection('formSection')"
                style="color: #1e90ff; font-size:20px">Ajouter/Modifier un Livre</a>
            <a class="nav-link" href="#" onclick="showSection('livresSection')"
                style="color: #1e90ff; font-size:20px">Liste des Livres</a>
        </div>
    </nav>

    <div class="container mt-3">
        <?php if ($message): ?>
            <div id="alertMessage" class="alert alert-<?php echo $type_message; ?>" role="alert">
                <?php echo $message; ?>
            </div>
        <?php else: ?>
            <div id="alertMessage" class="alert d-none" role="alert"></div>
        <?php endif; ?>
    </div>

    <!-- La section Liste des Livres visible par défaut -->
    <div id="livresSection" class="container mt-4 section">
        <div class="card">
            <div class="card-header">
                <h2>Liste des Livres</h2>
            </div>
            <div class="card-body">
                <table class="table table-striped" id="livresTable">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Titre</th>
                            <th>ISBN</th>
                            <th>Auteur</th>
                            <th>Disponible</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($livres as $livre): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($livre['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($livre['image_url']); ?>" alt="Image" class="default-image" style="width: 60px; height: auto;">
                                    <?php else: ?>
                                        <img src="default-image.png" alt="Image par défaut" style="width: 60px; height: auto;">
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($livre['titre'] ?? 'Non spécifié'); ?></td>
                                <td><?php echo htmlspecialchars($livre['isbn'] ?? 'Non spécifié'); ?></td>
                                <td><?php echo htmlspecialchars($livre['auteur'] ?? 'Non spécifié'); ?></td>
                                <td><?php echo ($livre['disponible'] ?? false) ? 'Oui' : 'Non'; ?></td>
                                <td><?php echo htmlspecialchars($livre['description'] ?? 'Non spécifié'); ?></td>
                                <td>
                                    <button class="btn btn-warning btn-sm" onclick="editLivre(<?php echo $livre['id']; ?>)">Modifier</button>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce livre ?');">
                                        <input type="hidden" name="livre_id" value="<?php echo $livre['id']; ?>">
                                        <button type="submit" name="delete_livre" class="btn btn-danger btn-sm" 
                                                <?php echo (!$livre['disponible']) ? 'disabled title="Livre indisponible"' : ''; ?>>Supprimer</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Section Ajouter un Livre masquée par défaut -->
    <div id="formSection" class="container mt-4 section d-none">
        <div class="card">
            <div class="card-header">
                <h2 id="formTitle">Ajouter un Livre</h2>
            </div>
            <div class="card-body">
                <form id="livreForm" method="POST" action="livre.php" enctype="multipart/form-data">
                    <input type="hidden" id="livre_id" name="livre_id">
                    <div class="form-group">
                        <label for="titre">Titre :</label>
                        <input type="text" id="titre" name="titre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="isbn">ISBN :</label>
                        <input type="text" id="isbn" name="isbn" class="form-control" placeholder="Format: 978-3-16-148410-0" required>
                        <small id="isbnHelp" class="form-text text-muted">Veuillez entrer un ISBN valide. Format:
                            978-3-16-148410-0 (ISBN-13) ou 0-306-40615-2 (ISBN-10).</small>
                    </div>
                    <div class="form-group">
                        <label for="auteur">Auteur :</label>
                        <input type="text" id="auteur" name="auteur" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="disponible">Disponible :</label>
                        <select id="disponible" name="disponible" class="form-control" required>
                            <option value="1">Oui</option>
                            <option value="0">Non</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="description">Description :</label>
                        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="imageFile">Image :</label>
                        <input type="file" id="imageFile" name="imageFile" class="form-control" accept="image/*" onchange="previewImage(event)">
                        <img id="imagePreview" src="" alt="Image Preview" style="display: none; width: 100px; height: auto; margin-top: 10px;">
                    </div>
                    <button type="submit" id="submitBtn" class="btn btn-primary">Ajouter Livre</button>
                    <button type="button" class="btn btn-secondary" onclick="resetForm()">Annuler</button>
                </form>
            </div>
        </div>
    </div>

    <div id="loading" class="spinner" style="display:none;"></div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="chargement.js"></script>
    <script>
        const API_BASE_URL = "http://127.0.0.1:8080/api";
        let livreEnModification = null;

        function formatIsbn(isbn) {
            isbn = isbn.replace(/\D/g, '');
            if (isbn.length === 13) {
                return `${isbn.substring(0, 3)}-${isbn.substring(3, 4)}-${isbn.substring(4, 7)}-${isbn.substring(7, 12)}-${isbn.substring(12, 13)}`;
            } else if (isbn.length === 10) {
                return `${isbn.substring(0, 1)}-${isbn.substring(1, 4)}-${isbn.substring(4, 9)}-${isbn.substring(9)}`;
            }
            return isbn;
        }

        document.getElementById("isbn").addEventListener("input", function (event) {
            event.target.value = formatIsbn(event.target.value);
        });

        function toggleMenu() {
            const navbar = document.getElementById("navbar");
            navbar.style.display = navbar.style.display === "none" ? "flex" : "none";
        }

        function showSection(sectionId) {
            document.querySelectorAll(".section").forEach(section => {
                section.classList.add("d-none");
            });
            document.getElementById(sectionId).classList.remove("d-none");
        }

        function resetForm() {
            document.getElementById("livreForm").reset();
            document.getElementById("formTitle").innerText = "Ajouter un Livre";
            document.getElementById("submitBtn").innerText = "Ajouter Livre";
            livreEnModification = null;
            document.getElementById("imagePreview").style.display = 'none';
        }

        function previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const imagePreview = document.getElementById("imagePreview");
                    imagePreview.src = e.target.result;
                    imagePreview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                document.getElementById("imagePreview").style.display = 'none';
            }
        }

        function showAlert(type, message) {
            const alertMessage = document.getElementById("alertMessage");
            alertMessage.className = `alert alert-${type}`;
            alertMessage.innerText = message;
            alertMessage.classList.remove("d-none");
            setTimeout(() => {
                alertMessage.classList.add("d-none");
            }, 3000);
        }

        // Fonctions pour l'édition et suppression via API (conservées pour compatibilité)
        function editLivre(id) {
            // Implémentation de l'édition via API si nécessaire
            console.log("Édition du livre ID:", id);
            // À adapter selon votre besoin
        }

        function deleteLivre(id) {
            // Implémentation de la suppression via API si nécessaire
            console.log("Suppression du livre ID:", id);
            // À adapter selon votre besoin
        }

        document.addEventListener("DOMContentLoaded", function () {
            // Cacher l'alerte PHP après 3 secondes
            setTimeout(() => {
                const alertMessage = document.getElementById("alertMessage");
                if (alertMessage && !alertMessage.classList.contains('d-none')) {
                    alertMessage.classList.add('d-none');
                }
            }, 3000);
        });
    </script>
</body>
</html>