<?php
require_once '../config/database.php';
session_start();


$message = '';
$messageType = '';

// Traitement du retour de livre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'retour_livre') {
    $emprunt_id = $_POST['emprunt_id'] ?? '';
    
    if (!empty($emprunt_id)) {
        try {
            $pdo->beginTransaction();
            
            // Récupérer les informations de l'emprunt
            $stmt = $pdo->prepare("
                SELECT e.*, l.id as livre_id, l.quantite_disponible 
                FROM emprunts e 
                JOIN livres l ON e.livre_id = l.id 
                WHERE e.id = ?
            ");
            $stmt->execute([$emprunt_id]);
            $emprunt = $stmt->fetch();
            
            if ($emprunt) {
                // Marquer l'emprunt comme retourné (utilisation de 'retour' au lieu de 'retourne')
                $stmt = $pdo->prepare("
                    UPDATE emprunts 
                    SET statut = 'retour', date_retour_effective = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$emprunt_id]);
                
                // Mettre à jour la quantité disponible du livre
                $new_quantity = $emprunt['quantite_disponible'] + 1;
                $stmt = $pdo->prepare("
                    UPDATE livres 
                    SET quantite_disponible = ?, disponible = ? 
                    WHERE id = ?
                ");
                $stmt->execute([
                    $new_quantity,
                    $new_quantity > 0 ? 1 : 0,
                    $emprunt['livre_id']
                ]);
                
                $pdo->commit();
                
                $messageType = 'success';
                $message = '✅ Livre retourné avec succès !';
            } else {
                $messageType = 'error';
                $message = '❌ Emprunt non trouvé.';
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $messageType = 'error';
            $message = '❌ Erreur lors du retour du livre: ' . $e->getMessage();
            error_log("Erreur retour livre: " . $e->getMessage());
        }
    }
}

// Déterminer le filtre actif
$filter = $_GET['filter'] ?? 'all';

// Récupérer les emprunts selon le filtre
try {
    $sql = "
        SELECT 
            e.id as emprunt_id,
            e.date_emprunt,
            e.date_retour_prevue,
            e.date_retour_effective,
            e.statut,
            l.id as livre_id,
            l.titre,
            l.auteur,
            l.isbn,
            u.id as utilisateur_id,
            u.matricule,
            u.nom,
            u.prenom,
            u.contact,
            u.adresse,
            DATEDIFF(CURDATE(), e.date_retour_prevue) as jours_retard,
            DATEDIFF(e.date_retour_prevue, CURDATE()) as jours_restants
        FROM emprunts e
        JOIN livres l ON e.livre_id = l.id
        JOIN utilisateurs u ON e.utilisateur_id = u.id
        WHERE 1=1
    ";
    
    $params = [];
    
    switch ($filter) {
        case 'en_retard':
            $sql .= " AND e.statut = 'en_cours' AND e.date_retour_prevue < CURDATE()";
            break;
        case 'en_cours':
            $sql .= " AND e.statut = 'en_cours' AND e.date_retour_prevue >= CURDATE()";
            break;
        case 'a_venir':
            $sql .= " AND e.statut = 'en_cours' AND e.date_emprunt > CURDATE()";
            break;
        case 'retournes':
            $sql .= " AND e.statut = 'retour'"; // Changé de 'retourne' à 'retour'
            break;
        default: // 'all'
            $sql .= " AND e.statut = 'en_cours'";
            break;
    }
    
    $sql .= " ORDER BY e.date_retour_prevue ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $emprunts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log('Erreur lors du chargement des emprunts: ' . $e->getMessage());
    $emprunts = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📊 Gestion des Emprunts - Bibliothèque</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/favicon-16x16.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* [Garder tout le CSS précédent identique] */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }
        
       .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .header h1 {
            margin: 0;
            font-size: 2.5rem;
            font-weight: 700;
        }
        
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .filters-section {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .filter-btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .filter-btn.active {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .filter-btn.all {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .filter-btn.en_retard {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }
        
        .filter-btn.en_cours {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .filter-btn.a_venir {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }
        
        .filter-btn.retournes {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 5px solid;
        }
        
        .stat-card.all {
            border-left-color: #667eea;
        }
        
        .stat-card.en_retard {
            border-left-color: #ef4444;
        }
        
        .stat-card.en_cours {
            border-left-color: #10b981;
        }
        
        .stat-card.a_venir {
            border-left-color: #f59e0b;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .emprunts-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .emprunts-table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .emprunts-table td {
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .emprunts-table tr:hover {
            background: #f9fafb;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-en_retard {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .status-en_cours {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .status-a_venir {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        
        .btn-retour {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-retour:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(16, 185, 129, 0.3);
        }
        
        .btn-retour:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }
        
        .empty-state h3 {
            margin-bottom: 10px;
            font-size: 1.5rem;
        }
        
        .nav-buttons {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .nav-btn {
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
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
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        .user-info {
            background: #f8fafc;
            border-radius: 8px;
            padding: 10px;
            margin: 5px 0;
        }
        
        .user-name {
            font-weight: 600;
            color: #1f2937;
        }
        
        .user-details {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 4px;
        }
        
        .text-red {
            color: #dc2626;
            font-weight: 600;
        }
        
        .text-green {
            color: #059669;
            font-weight: 600;
        }
        
        .text-orange {
            color: #d97706;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Gestion des Emprunts</h1>
            <p>Suivez et gérez tous les emprunts de livres - Délai d'emprunt : 15 jours</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="nav-buttons">
            <a href="../public/index.php" class="nav-btn primary">📝 Nouvel Emprunt</a>
            <a href="../public/livres.php" class="nav-btn secondary">📚 Catalogue</a>
            <a href="../index.php" class="nav-btn secondary">🏠 Accueil</a>
        </div>

        <!-- Filtres -->
        <div class="filters-section">
            <a href="?filter=all" class="filter-btn all <?php echo $filter === 'all' ? 'active' : ''; ?>">
                📋 Tous les emprunts
            </a>
            <a href="?filter=en_retard" class="filter-btn en_retard <?php echo $filter === 'en_retard' ? 'active' : ''; ?>">
                ⚠️ En retard
            </a>
            <a href="?filter=en_cours" class="filter-btn en_cours <?php echo $filter === 'en_cours' ? 'active' : ''; ?>">
                📖 En cours
            </a>
            <a href="?filter=a_venir" class="filter-btn a_venir <?php echo $filter === 'a_venir' ? 'active' : ''; ?>">
                📅 À venir
            </a>
            <a href="?filter=retournes" class="filter-btn retournes <?php echo $filter === 'retournes' ? 'active' : ''; ?>">
                ✅ Retournés
            </a>
        </div>

        <!-- Tableau des emprunts -->
        <div class="table-container">
            <?php if (count($emprunts) > 0): ?>
                <table class="emprunts-table">
                    <thead>
                        <tr>
                            <th>📖 Livre</th>
                            <th>👤 Emprunteur</th>
                            <th>📅 Date d'emprunt</th>
                            <th>📅 Date de retour</th>
                            <th>⏱️ Statut</th>
                            <th>🛠️ Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($emprunts as $emprunt): ?>
                            <?php
                            // Déterminer le statut et la couleur
                            $status_class = '';
                            $status_text = '';
                            $jours_info = '';
                            
                            if ($emprunt['statut'] === 'retour') { // Changé de 'retourne' à 'retour'
                                $status_class = 'status-en_cours';
                                $status_text = 'RETOURNÉ';
                            } elseif ($emprunt['jours_retard'] > 0) {
                                $status_class = 'status-en_retard';
                                $status_text = 'EN RETARD';
                                $jours_info = '<span class="text-red">' . $emprunt['jours_retard'] . ' jour(s) de retard</span>';
                            } elseif ($emprunt['jours_restants'] >= 0) {
                                $status_class = 'status-en_cours';
                                $status_text = 'EN COURS';
                                $jours_info = '<span class="text-green">' . $emprunt['jours_restants'] . ' jour(s) restant(s)</span>';
                            } else {
                                $status_class = 'status-a_venir';
                                $status_text = 'À VENIR';
                                $jours_info = '<span class="text-orange">Démarre bientôt</span>';
                            }
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($emprunt['titre']); ?></strong><br>
                                    <small style="color: #6b7280;">
                                        ✍️ <?php echo htmlspecialchars($emprunt['auteur']); ?> 
                                        | 📚 ISBN: <?php echo htmlspecialchars($emprunt['isbn']); ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-name">
                                            <?php echo htmlspecialchars($emprunt['prenom'] . ' ' . $emprunt['nom']); ?>
                                        </div>
                                        <div class="user-details">
                                            📋 Matricule: <?php echo htmlspecialchars($emprunt['matricule']); ?><br>
                                            📞 Contact: <?php echo htmlspecialchars($emprunt['contact']); ?><br>
                                            📍 Adresse: <?php echo htmlspecialchars($emprunt['adresse']); ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y', strtotime($emprunt['date_emprunt'])); ?>
                                </td>
                                <td>
                                    <strong><?php echo date('d/m/Y', strtotime($emprunt['date_retour_prevue'])); ?></strong>
                                    <?php if ($jours_info): ?>
                                        <br><small><?php echo $jours_info; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($emprunt['statut'] === 'en_cours'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="retour_livre">
                                            <input type="hidden" name="emprunt_id" value="<?php echo $emprunt['emprunt_id']; ?>">
                                            <button type="submit" class="btn-retour" 
                                                    onclick="return confirm('Êtes-vous sûr de vouloir marquer ce livre comme retourné ?')">
                                                ✅ Retourner
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn-retour" disabled>
                                            ✅ Retourné
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <h3>📭 Aucun emprunt trouvé</h3>
                    <p>Aucun emprunt ne correspond aux critères sélectionnés.</p>
                    <a href="?filter=all" class="nav-btn primary">Voir tous les emprunts</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-hide les messages après 5 secondes
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>