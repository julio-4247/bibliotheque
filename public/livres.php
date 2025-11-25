<?php
require_once '../config/database.php';

$message = '';
$messageType = 'success';
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
    if (strpos($message, 'succès') === false && strpos($message, 'Succès') === false) {
        $messageType = 'error';
    }
}

// Gérer la suppression de livre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_livre') {
    $password = $_POST['password'] ?? '';
    $livre_id = $_POST['livre_id'] ?? '';
    
    if ($password === '2025') {
        try {
            $stmt = $pdo->prepare("DELETE FROM livres WHERE id = ?");
            $stmt->execute([$livre_id]);
            
            if ($stmt->rowCount() > 0) {
                header("Location: livres.php?message=Livre supprimé avec succès");
                exit;
            }
        } catch (PDOException $e) {
            $message = "Erreur: " . $e->getMessage();
            $messageType = 'error';
        }
    } else {
        $message = "Mot de passe incorrect";
        $messageType = 'error';
    }
}

// Gérer le changement de catégorie par glisser-déposer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_category') {
    $livre_id = $_POST['livre_id'] ?? '';
    $categorie_id = $_POST['categorie_id'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if ($password === '2025') {
        try {
            $stmt = $pdo->prepare("UPDATE livres SET categorie_id = ? WHERE id = ?");
            $stmt->execute([$categorie_id, $livre_id]);
            
            echo json_encode(['success' => true, 'message' => 'Catégorie mise à jour avec succès']);
            exit;
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Mot de passe incorrect']);
        exit;
    }
}

$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_statut = isset($_GET['statut']) ? $_GET['statut'] : 'all';
$filter_categorie = isset($_GET['categorie']) ? $_GET['categorie'] : '';

// Récupérer toutes les catégories pour la liste
function getAllCategories($pdo) {
    try {
        $stmt = $pdo->query("SELECT id, nom FROM categories ORDER BY nom");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

$all_categories = getAllCategories($pdo);

// Récupération des livres avec informations d'emprunt
try {
    $sql = "
        SELECT 
            l.id, 
            l.id_materiel,
            l.titre, 
            l.auteur, 
            l.description, 
            c.nom AS categorie,
            c.id AS categorie_id,
            l.isbn, 
            l.annee_publication,
            l.quantite_totale, 
            l.quantite_disponible, 
            l.image_url,
            l.disponible,
            l.disponibilite,
            l.duree_emprunt,
            l.statut,
            -- Informations d'emprunt
            GROUP_CONCAT(
                CONCAT(u.prenom, ' ', u.nom) 
                ORDER BY e.date_emprunt DESC 
                SEPARATOR ' | '
            ) as emprunteurs,
            GROUP_CONCAT(
                u.matricule 
                ORDER BY e.date_emprunt DESC 
                SEPARATOR ' | '
            ) as matricules,
            GROUP_CONCAT(
                DATE_FORMAT(e.date_retour_prevue, '%d/%m/%Y')
                ORDER BY e.date_emprunt DESC 
                SEPARATOR ' | '
            ) as dates_retour
        FROM livres l
        LEFT JOIN categories c ON l.categorie_id = c.id
        LEFT JOIN emprunts e ON l.id = e.livre_id AND e.statut = 'en_cours'
        LEFT JOIN utilisateurs u ON e.utilisateur_id = u.id
        WHERE 1=1
    ";
    
    $params = [];
    
    if (!empty($search_query)) {
        $sql .= " AND (l.titre LIKE ? OR l.auteur LIKE ? OR l.isbn LIKE ? OR l.id LIKE ? OR l.id_materiel LIKE ?)";
        $search_param = '%' . $search_query . '%';
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    // Filtre par catégorie
    if (!empty($filter_categorie)) {
        $sql .= " AND l.categorie_id = ?";
        $params[] = $filter_categorie;
    }
    
    $sql .= " GROUP BY l.id";
    
    // Filtre selon le statut
    if ($filter_statut === 'emprunte') {
        $sql .= " HAVING l.quantite_disponible < l.quantite_totale";
    } elseif ($filter_statut === 'disponible') {
        $sql .= " HAVING l.quantite_disponible > 0";
    }
    
    $sql .= " ORDER BY l.titre ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $livres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Grouper les livres par catégorie
    $livres_par_categorie = [];
    foreach ($livres as $livre) {
        $cat_name = $livre['categorie'] ? $livre['categorie'] : 'Sans catégorie';
        if (!isset($livres_par_categorie[$cat_name])) {
            $livres_par_categorie[$cat_name] = [];
        }
        $livres_par_categorie[$cat_name][] = $livre;
    }
    
} catch (PDOException $e) {
    error_log('Erreur lors du chargement des livres: ' . $e->getMessage());
    $livres = [];
    $livres_par_categorie = [];
}

// Récupérer le nom de la catégorie filtrée
$categorie_filtre_nom = '';
if (!empty($filter_categorie)) {
    foreach ($all_categories as $cat) {
        if ($cat['id'] == $filter_categorie) {
            $categorie_filtre_nom = $cat['nom'];
            break;
        }
    }
}

// Statistiques
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM livres");
    $total_livres = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM livres WHERE quantite_disponible > 0");
    $livres_disponibles = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT livre_id) FROM emprunts WHERE statut = 'en_cours'");
    $livres_empruntes = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM categories");
    $total_categories = $stmt->fetchColumn() ?: 0;
    
} catch (PDOException $e) {
    $total_livres = $livres_disponibles = $livres_empruntes = $total_categories = 0;
}

function cleanDisplay($text) {
    if (empty($text)) return '';
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📚 Catalogue de la Bibliothèque</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/favicon-16x16.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }
        .page-header {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.9) 0%, rgba(118, 75, 162, 0.9) 100%);
            color: white;
            padding: 40px 0;
            text-align: center;
            backdrop-filter: blur(10px);
        }
        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: 700;
        }
        .page-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        .stats-section {
            margin: 30px 0;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
            border-color: #667eea;
        }
        .stat-card.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: translateY(-5px) scale(1.02);
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .stat-label {
            font-size: 1rem;
            opacity: 0.8;
            font-weight: 500;
        }
        .filters-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .filters-grid {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 20px;
            align-items: end;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        .filter-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #495057;
        }
        .filter-group input {
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        .filter-group input:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .btn-filter {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }
        .category-section {
            margin-bottom: 40px;
        }
        .category-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding: 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .category-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #2d3748;
        }
        .category-count {
            background: #667eea;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .livres-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        .livre-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
            border: 2px solid transparent;
        }
        .livre-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
            border-color: #667eea;
        }
        .livre-card.emprunte {
            border-color: #f97316;
            box-shadow: 0 8px 30px rgba(249, 115, 22, 0.2);
        }
        .livre-card.indisponible {
            opacity: 0.8;
            background: #f8f9fa;
        }
        .menu-dots {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255,255,255,0.9);
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1.2rem;
            font-weight: bold;
            z-index: 10;
            transition: all 0.3s;
        }
        .menu-dots:hover {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .dropdown-menu {
            position: absolute;
            top: 55px;
            right: 15px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            display: none;
            z-index: 100;
            overflow: hidden;
            min-width: 150px;
        }
        .dropdown-menu.show {
            display: block;
        }
        .dropdown-item {
            padding: 12px 15px;
            cursor: pointer;
            transition: all 0.3s;
            border-bottom: 1px solid #f1f3f4;
        }
        .dropdown-item:hover {
            background: #f8f9fa;
        }
        .dropdown-item.delete {
            color: #dc3545;
        }
        .dropdown-item.delete:hover {
            background: #dc3545;
            color: white;
        }
        .livre-image-container {
            position: relative;
            height: 200px;
            overflow: hidden;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .livre-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .image-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            font-size: 4rem;
            color: white;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .disponibilite-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .disponibilite-badge.disponible {
            background: #10b981;
            color: white;
        }
        .disponibilite-badge.indisponible {
            background: #ef4444;
            color: white;
        }
        .livre-content {
            padding: 25px;
        }
        .livre-content h3 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: #2d3748;
            line-height: 1.4;
        }
        .livre-info {
            display: flex;
            align-items: flex-start;
            margin-bottom: 12px;
            font-size: 0.95rem;
        }
        .livre-info strong {
            min-width: 100px;
            color: #495057;
            font-weight: 600;
        }
        .livre-info span {
            color: #6b7280;
            flex: 1;
        }
        .livre-id {
            font-family: monospace;
            background: #f3f4f6;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        .statut-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-align: center;
            margin-top: 5px;
        }
        .statut-bibliotheque {
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            color: #059669;
            border: 2px solid #059669;
        }
        .statut-chambre {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #2563eb;
            border: 2px solid #2563eb;
        }
        .duree-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            background: #f8fafc;
            border-radius: 8px;
            border-left: 4px solid #667eea;
            margin-top: 5px;
            font-weight: 600;
            color: #374151;
        }
        .quantite-indicator {
            font-weight: 600;
            color: #374151;
        }
        .emprunteurs-info {
            background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);
            border: 2px solid #f97316;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
        }
        .emprunteurs-info h4 {
            color: #f97316;
            font-size: 0.9rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
        }
        .emprunteur-item {
            background: white;
            padding: 10px;
            margin: 8px 0;
            border-radius: 8px;
            font-size: 0.85rem;
            border-left: 3px solid #f97316;
        }
        .emprunteur-nom {
            font-weight: 600;
            color: #1e293b;
            display: block;
        }
        .emprunteur-details {
            color: #64748b;
            font-size: 0.8rem;
            margin-top: 4px;
        }
        .livre-actions {
            padding: 20px 25px;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
        }
        .btn-emprunter {
            display: block;
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        .btn-emprunter:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .btn-emprunter:disabled {
            background: #6b7280;
            cursor: not-allowed;
            opacity: 0.6;
        }
        .message {
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            font-weight: 500;
            text-align: center;
        }
        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
        }
        .empty-state h2 {
            color: #6b7280;
            margin-bottom: 15px;
        }
        .nav-buttons {
            display: flex;
            gap: 15px;
            margin: 30px 0;
            flex-wrap: wrap;
        }
        .nav-btn {
            flex: 1;
            padding: 15px 25px;
            text-align: center;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            min-width: 200px;
        }
        .nav-btn.primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .nav-btn.secondary {
            background: #6b7280;
            color: white;
        }
        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.show {
            display: flex;
        }
        .modal-content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .modal h3 {
            margin-bottom: 15px;
            color: #2d3748;
        }
        .password-input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
            text-align: center;
            letter-spacing: 4px;
            margin: 15px 0;
            font-family: monospace;
        }
        .modal-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        .modal-btn {
            flex: 1;
            padding: 12px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-cancel {
            background: #6b7280;
            color: white;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        .btn-cancel:hover, .btn-delete:hover {
            transform: translateY(-2px);
        }

        /* Styles pour le glisser-déposer et les catégories */
        .categories-sidebar {
            position: fixed;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            max-height: 80vh;
            overflow-y: auto;
            min-width: 250px;
            z-index: 100;
        }
        
        .categories-sidebar h3 {
            margin-bottom: 15px;
            color: #2d3748;
            font-size: 1.1rem;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .category-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .category-item {
            padding: 10px 12px;
            background: #f8f9fa;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .category-item:hover {
            background: #e9ecef;
            border-color: #667eea;
        }
        
        .category-item.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .category-item.drag-over {
            background: #667eea;
            color: white;
            transform: scale(1.05);
        }
        
        .drag-handle {
            cursor: grab;
            padding: 8px;
            border-radius: 6px;
            background: #f1f3f4;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px;
            transition: all 0.3s;
        }
        
        .drag-handle:hover {
            background: #667eea;
            color: white;
        }
        
        .livre-card.dragging {
            opacity: 0.5;
            transform: rotate(5deg);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }
        
        .drag-instructions {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border: 2px solid #ffc107;
            border-radius: 10px;
            padding: 15px;
            margin: 20px 0;
            text-align: center;
        }
        
        .drag-instructions p {
            margin: 0;
            color: #856404;
            font-weight: 500;
        }

        .current-filter {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border: 2px solid #ffc107;
            border-radius: 10px;
            padding: 15px;
            margin: 15px 0;
            text-align: center;
        }
        
        @media (max-width: 1200px) {
            .categories-sidebar {
                position: static;
                transform: none;
                max-height: none;
                margin-bottom: 30px;
            }
            
            .container {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .filters-grid {
                grid-template-columns: 1fr;
            }
            .livres-grid {
                grid-template-columns: 1fr;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .nav-buttons {
                flex-direction: column;
            }
            .nav-btn {
                min-width: auto;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar des catégories -->
<div class="categories-sidebar">
    <h3>📂 Catégories</h3>
    <div class="category-list" id="categoryList">
        <div class="category-item <?= (empty($filter_categorie) ? 'active' : '') ?>" 
             data-category-id="" 
             onclick="filterByCategory('')">
            📚 Toutes les catégories
        </div>
        <?php foreach ($all_categories as $categorie): ?>
            <div class="category-item <?= ($filter_categorie == $categorie['id'] ? 'active' : '') ?>" 
                 data-category-id="<?= $categorie['id'] ?>" 
                 ondragover="allowDrop(event)" 
                 ondrop="dropOnCategory(event, <?= $categorie['id'] ?>)"
                 onclick="filterByCategory(<?= $categorie['id'] ?>)">
                <span class="drag-handle">↕️</span>
                <?= cleanDisplay($categorie['nom']) ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="page-header">
    <div class="container" style="margin-left: 300px;">
        <h1>📚 Catalogue de la Bibliothèque</h1>
        <p>Découvrez notre collection complète de livres - Délai d'emprunt : 15 jours</p>
        
        <div class="nav-buttons">
            <a href="../admin/categories.php" class="nav-btn secondary">📂 Gérer les catégories</a>
            <a href="../index.php" class="nav-btn secondary">🏠 Accueil</a>
            <a href="../public/index.php" class="nav-btn primary">📝 Formulaire d'Emprunt</a>
        </div>
    </div>
</div>

<div class="container" style="margin-left: 300px;">

    <!-- Statistiques cliquables -->
    <div class="stats-section">
        <div class="stats-grid">
            <div class="stat-card <?php echo ($filter_statut === 'all') ? 'active' : ''; ?>" onclick="filterByStatut('all')">
                <div class="stat-number"><?php echo $total_livres; ?></div>
                <div class="stat-label">📚 Total de livres</div>
            </div>
            <div class="stat-card <?php echo ($filter_statut === 'disponible') ? 'active' : ''; ?>" onclick="filterByStatut('disponible')">
                <div class="stat-number"><?php echo $livres_disponibles; ?></div>
                <div class="stat-label">✅ Disponibles</div>
            </div>
            <div class="stat-card <?php echo ($filter_statut === 'emprunte') ? 'active' : ''; ?>" onclick="filterByStatut('emprunte')">
                <div class="stat-number"><?php echo $livres_empruntes; ?></div>
                <div class="stat-label">📤 Empruntés</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_categories; ?></div>
                <div class="stat-label">📂 Catégories</div>
            </div>
        </div>
    </div>

    <!-- Filtres -->
    <div class="filters-section">
        <form method="GET" action="" id="filterForm">
            <input type="hidden" name="statut" id="statutInput" value="<?php echo cleanDisplay($filter_statut); ?>">
            <input type="hidden" name="categorie" id="categorieInput" value="<?php echo cleanDisplay($filter_categorie); ?>">
            
            <div class="filters-grid">
                <div class="filter-group">
                    <label for="search">🔍 Rechercher un livre</label>
                    <input 
                        type="text" 
                        id="search" 
                        name="search" 
                        placeholder="Titre, auteur, ID, ID matériel..."
                        value="<?php echo cleanDisplay($search_query); ?>"
                    >
                </div>
                
                <div class="filter-group">
                    <button type="submit" class="btn-filter">🔎 Rechercher</button>
                    <?php if ($search_query || $filter_statut !== 'all' || $filter_categorie): ?>
                        <a href="livres.php" class="nav-btn secondary" style="margin-top: 10px; display: block; text-align: center; padding: 10px; font-size: 14px;">
                            🔄 Réinitialiser
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <?php if (!empty($filter_categorie) && !empty($categorie_filtre_nom)): ?>
            <div class="current-filter">
                <strong>📂 Filtre actif :</strong> Catégorie "<?= cleanDisplay($categorie_filtre_nom) ?>"
                <a href="livres.php" style="margin-left: 10px; color: #dc3545; text-decoration: none;">❌ Supprimer le filtre</a>
            </div>
        <?php endif; ?>
    </div>
    
    <?php if ($message): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo $messageType === 'success' ? '✅' : '❌'; ?>
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <?php if ($filter_statut === 'emprunte'): ?>
        <div class="message" style="background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%); border-left: 4px solid #f97316; color: #9a3412;">
            📤 Affichage des livres actuellement empruntés avec les informations des emprunteurs
        </div>
    <?php endif; ?>

    <!-- Instructions glisser-déposer -->
    <div class="drag-instructions">
        <p>💡 <strong>Astuce :</strong> Vous pouvez glisser-déposer les livres sur les catégories pour les réorganiser !</p>
    </div>

    <!-- Livres groupés par catégorie -->
    <?php if (count($livres_par_categorie) > 0): ?>
        <?php foreach ($livres_par_categorie as $categorie_nom => $livres_categorie): ?>
            <div class="category-section">
                <div class="category-header">
                    <h2 class="category-title"><?php echo cleanDisplay($categorie_nom); ?></h2>
                    <span class="category-count"><?php echo count($livres_categorie); ?> livre(s)</span>
                </div>

                <div class="livres-grid">
                    <?php foreach ($livres_categorie as $livre): ?>
                        <?php 
                        $est_emprunte = !empty($livre['emprunteurs']);
                        $emprunteurs = $est_emprunte ? explode(' | ', $livre['emprunteurs']) : [];
                        $matricules = $est_emprunte ? explode(' | ', $livre['matricules']) : [];
                        $dates_retour = $est_emprunte ? explode(' | ', $livre['dates_retour']) : [];
                        ?>
                        <div class="livre-card <?php echo $est_emprunte ? 'emprunte' : ''; ?> <?php echo ($livre['quantite_disponible'] <= 0 && $livre['quantite_totale'] > 0) ? 'indisponible' : ''; ?>"
                             draggable="true"
                             ondragstart="dragStart(event, <?= $livre['id'] ?>)"
                             ondragend="dragEnd(event)">
                            
                            <!-- Menu trois points -->
                            <div class="menu-dots" onclick="toggleMenu('menu-<?php echo $livre['id']; ?>')">⋮</div>
                            <div class="dropdown-menu" id="menu-<?php echo $livre['id']; ?>">
                                <div class="dropdown-item delete" onclick="openDeleteModal('<?php echo $livre['id']; ?>', '<?php echo addslashes($livre['titre']); ?>')">
                                    🗑️ Supprimer
                                </div>
                            </div>
                            
                            <div class="livre-image-container">
                                <?php
                                $image_url = $livre['image_url'];
                                if (!empty($image_url) && file_exists('../' . $image_url)) {
                                    $image_src = '../' . $image_url;
                                } else {
                                    $image_src = false;
                                }
                                ?>
                                
                                <?php if ($image_src): ?>
                                    <img src="<?php echo cleanDisplay($image_src); ?>" 
                                        alt="<?php echo cleanDisplay($livre['titre']); ?>">
                                <?php else: ?>
                                    <div class="image-placeholder">📚</div>
                                <?php endif; ?>
                                
                                <span class="disponibilite-badge <?php echo ($livre['quantite_disponible'] > 0) ? 'disponible' : 'indisponible'; ?>">
                                    <?php 
                                    if ($livre['quantite_disponible'] > 0) {
                                        echo '✓ Disponible';
                                    } else {
                                        echo '✗ Emprunté';
                                    }
                                    ?>
                                </span>
                            </div>
                            
                            <div class="livre-content">
                                <!-- ID du livre -->
                                <div class="livre-info">
                                    <strong>🆔 ID:</strong>
                                    <span class="livre-id">
                                        <?php 
                                        if (!empty($livre['id_materiel'])) {
                                            echo cleanDisplay($livre['id_materiel']);
                                        } else {
                                            echo cleanDisplay($livre['id']);
                                        }
                                        ?>
                                    </span>
                                </div>

                                <h3><?php echo cleanDisplay($livre['titre']); ?></h3>
                                
                                <div class="livre-info">
                                    <strong>✍️ Auteur:</strong>
                                    <span><?php echo cleanDisplay($livre['auteur']); ?></span>
                                </div>
                                
                                <div class="livre-info">
                                    <strong>📂 Catégorie:</strong>
                                    <span><?php echo cleanDisplay($livre['categorie'] ?: 'Non catégorisé'); ?></span>
                                </div>

                                <!-- DURÉE D'EMPRUNT avec badge -->
                                <div class="livre-info">
                                    <strong>⏱️ Durée:</strong>
                                    <div class="duree-badge">
                                        <span>15 jours</span>
                                    </div>
                                </div>

                                <div class="livre-info">
                                    <strong>📦 Exemplaires:</strong>
                                    <span class="quantite-indicator">
                                        <?php echo $livre['quantite_disponible']; ?> / <?php echo $livre['quantite_totale']; ?> disponible(s)
                                    </span>
                                </div>

                                <!-- INFORMATIONS DES EMPRUNTEURS -->
                                <?php if ($est_emprunte): ?>
                                    <div class="emprunteurs-info">
                                        <h4>👤 Emprunté par :</h4>
                                        <?php for ($i = 0; $i < count($emprunteurs); $i++): ?>
                                            <div class="emprunteur-item">
                                                <span class="emprunteur-nom"><?php echo cleanDisplay($emprunteurs[$i]); ?></span>
                                                <div class="emprunteur-details">
                                                    📋 Matricule: <?php echo cleanDisplay($matricules[$i]); ?><br>
                                                    📅 Retour prévu: <?php echo cleanDisplay($dates_retour[$i]); ?>
                                                </div>
                                            </div>
                                        <?php endfor; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="livre-actions">
                                <?php if ($livre['quantite_disponible'] > 0 && $livre['quantite_totale'] > 0): ?>
                                    <a href="../public/index.php" class="btn-emprunter">📚 Emprunter (15 jours)</a>
                                <?php else: ?>
                                    <button class="btn-emprunter" disabled>🔒 Indisponible</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <h2>📭 Aucun livre trouvé</h2>
            <p>Aucun livre ne correspond à vos critères de recherche.</p>
            <a href="livres.php" class="nav-btn primary">Voir tous les livres</a>
        </div>
    <?php endif; ?>
</div>

<!-- Modal de suppression -->
<div class="modal" id="deleteModal">
    <div class="modal-content">
        <h3>🔒 Confirmation de suppression</h3>
        <p id="deleteMessage"></p>
        <input type="password" class="password-input" id="passwordInput" maxlength="4" placeholder="••••" inputmode="numeric">
        <div class="modal-buttons">
            <button class="modal-btn btn-cancel" onclick="closeDeleteModal()">Annuler</button>
            <button class="modal-btn btn-delete" onclick="deleteLivre()">Supprimer</button>
        </div>
    </div>
</div>

<script>
let currentLivreId = null;

function filterByStatut(statut) {
    document.getElementById('statutInput').value = statut;
    document.getElementById('filterForm').submit();
}

function filterByCategory(categoryId) {
    document.getElementById('categorieInput').value = categoryId;
    document.getElementById('filterForm').submit();
}

function toggleMenu(menuId) {
    const menus = document.querySelectorAll('.dropdown-menu');
    menus.forEach(menu => {
        if (menu.id !== menuId) menu.classList.remove('show');
    });
    document.getElementById(menuId).classList.toggle('show');
}

function openDeleteModal(livreId, titre) {
    currentLivreId = livreId;
    document.getElementById('passwordInput').value = '';
    document.getElementById('deleteMessage').innerHTML = 
        `Voulez-vous vraiment supprimer "<strong>${titre}</strong>" ?<br><br>Mot de passe administrateur :`;
    document.getElementById('deleteModal').classList.add('show');
    document.querySelectorAll('.dropdown-menu').forEach(menu => menu.classList.remove('show'));
    document.getElementById('passwordInput').focus();
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('show');
    currentLivreId = null;
}

async function deleteLivre() {
    const password = document.getElementById('passwordInput').value;
    
    if (password.length !== 4) {
        alert('Le mot de passe doit contenir 4 chiffres');
        return;
    }

    const formData = new FormData();
    formData.append('action', 'delete_livre');
    formData.append('livre_id', currentLivreId);
    formData.append('password', password);

    try {
        const response = await fetch(window.location.href, {
            method: 'POST',
            body: formData
        });

        if (response.redirected) {
            window.location.href = response.url;
        } else {
            window.location.reload();
        }
    } catch (error) {
        alert('Erreur lors de la suppression');
    }
}

// Fonctions de glisser-déposer
function allowDrop(ev) {
    ev.preventDefault();
    ev.currentTarget.classList.add('drag-over');
}

function dragLeave(ev) {
    ev.currentTarget.classList.remove('drag-over');
}

function dragStart(ev, livreId) {
    ev.dataTransfer.setData("text/plain", livreId);
    ev.currentTarget.classList.add('dragging');
}

function dragEnd(ev) {
    document.querySelectorAll('.livre-card').forEach(card => {
        card.classList.remove('dragging');
    });
    document.querySelectorAll('.category-item').forEach(item => {
        item.classList.remove('drag-over');
    });
}

async function dropOnCategory(ev, categorieId) {
    ev.preventDefault();
    ev.currentTarget.classList.remove('drag-over');
    
    const livreId = ev.dataTransfer.getData("text/plain");
    
    if (!livreId) return;
    
    // Demander le mot de passe administrateur
    const password = prompt('🔒 Mot de passe administrateur requis pour modifier la catégorie:');
    if (!password) return;
    
    try {
        const formData = new FormData();
        formData.append('action', 'update_category');
        formData.append('livre_id', livreId);
        formData.append('categorie_id', categorieId);
        formData.append('password', password);
        
        const response = await fetch(window.location.href, {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('✅ ' + result.message);
            window.location.reload();
        } else {
            alert('❌ ' + result.message);
        }
    } catch (error) {
        alert('❌ Erreur lors de la mise à jour de la catégorie');
    }
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.menu-dots') && !e.target.closest('.dropdown-menu')) {
        document.querySelectorAll('.dropdown-menu').forEach(menu => menu.classList.remove('show'));
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeDeleteModal();
});

document.getElementById('passwordInput').addEventListener('input', function(e) {
    this.value = this.value.replace(/[^0-9]/g, '');
});

document.getElementById('passwordInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') deleteLivre();
});

// Fermer les messages après 5 secondes
setTimeout(() => {
    const messages = document.querySelectorAll('.message');
    messages.forEach(msg => {
        msg.style.opacity = '0';
        msg.style.transition = 'opacity 0.5s';
        setTimeout(() => msg.remove(), 500);
    });
}, 5000);
</script>
</body>
</html>