<?php
/**
 * Interface d'administration - Liste des livres
 * Fichier: admin/livres/liste.php
 */

session_start();
require_once '../../config/database.php';
// require_once '../../classes/Livre.php';

// $livreObj = new Livre($pdo);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Recherche
$recherche = isset($_GET['recherche']) ? trim($_GET['recherche']) : '';
$categorieFiltre = isset($_GET['categorie']) ? (int)$_GET['categorie'] : 0;

// Requête pour compter le total
$sqlCount = "SELECT COUNT(*) as total FROM livres l WHERE 1=1";
$params = [];

if ($recherche) {
    $sqlCount .= " AND (l.titre LIKE :recherche OR l.auteur LIKE :recherche)";
    $params['recherche'] = "%$recherche%";
}

if ($categorieFiltre > 0) {
    $sqlCount .= " AND l.categorie_id = :categorie";
    $params['categorie'] = $categorieFiltre;
}

$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($params);
$totalLivres = $stmtCount->fetch()['total'];
$totalPages = ceil($totalLivres / $perPage);

// Requête pour récupérer les livres
$sql = "SELECT l.*, c.nom as categorie_nom 
        FROM livres l 
        INNER JOIN categories c ON l.categorie_id = c.id 
        WHERE 1=1";

if ($recherche) {
    $sql .= " AND (l.titre LIKE :recherche OR l.auteur LIKE :recherche)";
}

if ($categorieFiltre > 0) {
    $sql .= " AND l.categorie_id = :categorie";
}

$sql .= " ORDER BY l.created_at DESC LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(":$key", $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$livres = $stmt->fetchAll();

// Récupérer les catégories pour le filtre
$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des livres - Administration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-small {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .filters {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        
        .filters form {
            display: grid;
            grid-template-columns: 1fr 200px auto;
            gap: 15px;
            align-items: end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .form-group label {
            font-size: 13px;
            color: #666;
            font-weight: 500;
        }
        
        input[type="text"],
        select {
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .stat-card h3 {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: #f8f9fa;
        }
        
        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e0e0e0;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        tbody tr:hover {
            background: #f8f9fa;
        }
        
        .livre-info {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .livre-cover {
            width: 50px;
            height: 70px;
            object-fit: cover;
            border-radius: 5px;
        }
        
        .livre-details h4 {
            font-size: 14px;
            color: #333;
            margin-bottom: 3px;
        }
        
        .livre-details p {
            font-size: 12px;
            color: #666;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
        }
        
        .badge-disponible {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-indisponible {
            background: #f8d7da;
            color: #721c24;
        }
        
        .actions {
            display: flex;
            gap: 5px;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
            padding: 20px;
        }
        
        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border-radius: 5px;
            text-decoration: none;
            color: #667eea;
            border: 1px solid #e0e0e0;
        }
        
        .pagination .active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        @media (max-width: 768px) {
            .filters form {
                grid-template-columns: 1fr;
            }
            
            .table-container {
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-books"></i>
                Gestion des livres
            </h1>
            <a href="ajouter.php" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                Ajouter un livre
            </a>
        </div>
        
        <div class="stats">
            <div class="stat-card">
                <h3>Total des livres</h3>
                <div class="number"><?php echo $totalLivres; ?></div>
            </div>
            <div class="stat-card">
                <h3>Livres disponibles</h3>
                <div class="number">
                    <?php 
                    $sqlDispo = "SELECT COUNT(*) as total FROM livres WHERE quantite_disponible > 0";
                    echo $pdo->query($sqlDispo)->fetch()['total'];
                    ?>
                </div>
            </div>
            <div class="stat-card">
                <h3>Catégories</h3>
                <div class="number"><?php echo count($categories); ?></div>
            </div>
        </div>
        
        <div class="filters">
            <form method="GET">
                <div class="form-group">
                    <label for="recherche">Rechercher</label>
                    <input type="text" id="recherche" name="recherche" 
                           placeholder="Titre ou auteur..." 
                           value="<?php echo htmlspecialchars($recherche); ?>">
                </div>
                
                <div class="form-group">
                    <label for="categorie">Catégorie</label>
                    <select id="categorie" name="categorie">
                        <option value="0">Toutes</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"
                                <?php echo $categorieFiltre == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['nom']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                    Filtrer
                </button>
            </form>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Catégorie</th>
                        <th>ISBN</th>
                        <th>Quantité</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($livres)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: #999;">
                                Aucun livre trouvé
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($livres as $livre): ?>
                            <tr>
                                <td>
                                    <div class="livre-info">
                                        <img src="<?php echo htmlspecialchars($livre['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($livre['titre']); ?>" 
                                             class="livre-cover">
                                        <div class="livre-details">
                                            <h4><?php echo htmlspecialchars($livre['titre']); ?></h4>
                                            <p><?php echo htmlspecialchars($livre['auteur']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($livre['categorie_nom']); ?></td>
                                <td><?php echo htmlspecialchars($livre['isbn'] ?? '-'); ?></td>
                                <td>
                                    <?php echo $livre['quantite_disponible']; ?> / <?php echo $livre['quantite_totale']; ?>
                                </td>
                                <td>
                                    <?php if ($livre['quantite_disponible'] > 0): ?>
                                        <span class="badge badge-disponible">Disponible</span>
                                    <?php else: ?>
                                        <span class="badge badge-indisponible">Emprunté</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="modifier.php?id=<?php echo $livre['id']; ?>" 
                                           class="btn btn-warning btn-small">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="supprimer.php?id=<?php echo $livre['id']; ?>" 
                                           class="btn btn-danger btn-small"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce livre ?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&recherche=<?php echo urlencode($recherche); ?>&categorie=<?php echo $categorieFiltre; ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&recherche=<?php echo urlencode($recherche); ?>&categorie=<?php echo $categorieFiltre; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&recherche=<?php echo urlencode($recherche); ?>&categorie=<?php echo $categorieFiltre; ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>