<?php

require_once '../config/database.php';

// Vérifier si une remise à zéro a été demandée
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_stats'])) {
    $pin_code = $_POST['pin_code'] ?? '';
    
    // Vérifier le code PIN (1234)
    if ($pin_code === '1234') {
        try {
            // Remise à zéro de tous les emprunts
            $sql_reset = "UPDATE emprunts SET statut = 'termine' WHERE statut = 'en_cours'";
            $stmt_reset = $pdo->prepare($sql_reset);
            $stmt_reset->execute();
            
            $reset_success = true;
            $reset_message = "✅ Statistiques remises à zéro avec succès !";
        } catch (PDOException $e) {
            $reset_error = true;
            $reset_message = "❌ Erreur lors de la remise à zéro : " . $e->getMessage();
        }
    } else {
        $reset_error = true;
        $reset_message = "❌ Code PIN incorrect !";
    }
}

// Récupérer les paramètres de filtre
$filtre_type = $_GET['filtre'] ?? 'semaine'; // semaine, mois, annee
$filtre_date = $_GET['date'] ?? date('Y-m-d');

// Déterminer les dates de début et fin selon le filtre
switch ($filtre_type) {
    case 'mois':
        $debut_periode = date('Y-m-01', strtotime($filtre_date));
        $fin_periode = date('Y-m-t', strtotime($filtre_date));
        $periode_label = date('F Y', strtotime($filtre_date));
        break;
    case 'annee':
        $debut_periode = date('Y-01-01', strtotime($filtre_date));
        $fin_periode = date('Y-12-31', strtotime($filtre_date));
        $periode_label = date('Y', strtotime($filtre_date));
        break;
    case 'semaine':
    default:
        $debut_periode = date('Y-m-d', strtotime('monday this week', strtotime($filtre_date)));
        $fin_periode = date('Y-m-d', strtotime('sunday this week', strtotime($filtre_date)));
        $periode_label = 'Semaine du ' . date('d/m/Y', strtotime($debut_periode)) . ' au ' . date('d/m/Y', strtotime($fin_periode));
        break;
}

// Récupérer les statistiques des élèves
try {
    // Statistiques générales (tous les temps)
    $sql_general = "
        SELECT 
            u.id,
            u.matricule,
            u.prenom,
            u.nom,
            COUNT(e.id) as total_livres_lus,
            GROUP_CONCAT(DISTINCT l.id ORDER BY e.date_emprunt DESC SEPARATOR ',') as livres_ids
        FROM utilisateurs u
        LEFT JOIN emprunts e ON u.id = e.utilisateur_id
        LEFT JOIN livres l ON e.livre_id = l.id
        WHERE e.statut = 'en_cours' OR e.statut IS NULL
        GROUP BY u.id, u.matricule, u.prenom, u.nom
        ORDER BY total_livres_lus DESC, u.prenom, u.nom
    ";
    
    $stmt_general = $pdo->query($sql_general);
    $stats_general = $stmt_general->fetchAll(PDO::FETCH_ASSOC);

    // Statistiques de la période sélectionnée
    $sql_periode = "
        SELECT 
            u.id,
            u.matricule,
            u.prenom,
            u.nom,
            COUNT(e.id) as livres_periode,
            GROUP_CONCAT(DISTINCT l.id ORDER BY e.date_emprunt DESC SEPARATOR ',') as livres_periode_ids
        FROM utilisateurs u
        LEFT JOIN emprunts e ON u.id = e.utilisateur_id
        LEFT JOIN livres l ON e.livre_id = l.id
        WHERE e.date_emprunt BETWEEN ? AND ?
        AND e.statut = 'en_cours'
        GROUP BY u.id, u.matricule, u.prenom, u.nom
        ORDER BY livres_periode DESC, u.prenom, u.nom
    ";
    
    $stmt_periode = $pdo->prepare($sql_periode);
    $stmt_periode->execute([$debut_periode, $fin_periode]);
    $stats_periode = $stmt_periode->fetchAll(PDO::FETCH_ASSOC);

    // Meilleur lecteur de la période
    $meilleur_periode = !empty($stats_periode) ? $stats_periode[0] : null;

    // Récupérer les années disponibles pour le filtre
    $sql_annees = "SELECT DISTINCT YEAR(date_emprunt) as annee FROM emprunts ORDER BY annee DESC";
    $stmt_annees = $pdo->query($sql_annees);
    $annees = $stmt_annees->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    error_log('Erreur statistiques élèves: ' . $e->getMessage());
    $stats_general = [];
    $stats_periode = [];
    $meilleur_periode = null;
    $annees = [];
}

// Fonction pour récupérer les détails des livres
function getLivresDetails($pdo, $livres_ids) {
    if (empty($livres_ids)) return [];
    
    $placeholders = str_repeat('?,', count(explode(',', $livres_ids)) - 1) . '?';
    $sql = "SELECT id, titre, auteur, isbn FROM livres WHERE id IN ($placeholders)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(explode(',', $livres_ids));
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📊 Statistiques des Élèves - Bibliothèque</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/favicon-16x16.png">
    <link rel="stylesheet" href="../assets/css/statistique.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --secondary: #3f37c9;
            --accent: #f72585;
            --success: #4cc9f0;
            --dark: #1e1e2c;
            --light: #f8f9fa;
            --gray: #6c757d;
            --gray-light: #adb5bd;
            --border-radius: 12px;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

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
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 2rem 0;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-header p {
            color: var(--gray);
            font-size: 1.1rem;
            margin-bottom: 2rem;
        }

        .nav-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .nav-btn {
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .nav-btn.primary {
            background: var(--primary);
            color: white;
        }

        .nav-btn.secondary {
            background: transparent;
            color: var(--primary);
            border-color: var(--primary);
        }

        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        /* Filtres */
        .filters-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }

        .filters-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .filters-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
        }

        .filter-controls {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .filter-label {
            font-weight: 500;
            color: var(--gray);
            font-size: 0.9rem;
        }

        .filter-select, .filter-input {
            padding: 0.75rem;
            border: 2px solid #e9ecef;
            border-radius: var(--border-radius);
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .filter-select:focus, .filter-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .filter-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            align-self: flex-end;
        }

        .filter-btn:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }

        .reset-section {
            margin-bottom: 2rem;
            text-align: center;
        }

        .reset-btn {
       
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .reset-btn:hover {
            background: #b5179e;
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        /* Meilleur lecteur */
        .best-reader-section {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
            box-shadow: var(--shadow);
        }

        .best-reader-section h2 {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            opacity: 0.9;
        }

        .best-reader-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            padding: 2rem;
            display: inline-block;
            min-width: 300px;
        }

        .reader-avatar {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: bold;
            margin: 0 auto 1rem;
        }

        .reader-name {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .reader-matricule {
            opacity: 0.8;
            margin-bottom: 1rem;
        }

        .stat-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 500;
        }

        .stat-badge.gold {
            background: linear-gradient(135deg, #FFD700, #FFA500);
            color: #333;
        }

        /* Sections de statistiques */
        .stats-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .section-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
        }

        .section-period {
            background: var(--primary-light);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            font-weight: 500;
        }

        /* Tableaux */
        .ranking-table {
            width: 100%;
            border-collapse: collapse;
        }

        .ranking-table th {
            background: #f8f9fa;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--gray);
            border-bottom: 2px solid #e9ecef;
        }

        .ranking-table td {
            padding: 1rem;
            border-bottom: 1px solid #e9ecef;
        }

        .ranking-table tr:hover {
            background: #f8f9fa;
        }

        .rank-cell {
            text-align: center;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .rank-1 { color: #FFD700; }
        .rank-2 { color: #C0C0C0; }
        .rank-3 { color: #CD7F32; }

        .student-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .student-avatar {
            width: 40px;
            height: 40px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .student-details .name {
            font-weight: 500;
            color: var(--dark);
        }

        .student-details .matricule {
            font-size: 0.9rem;
            color: var(--gray);
        }

        .count-badge {
            background: var(--success);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            min-width: 60px;
        }

        .toggle-btn {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .toggle-btn:hover {
            background: var(--primary);
            color: white;
        }

        .livres-list {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: #f8f9fa;
            border-radius: var(--border-radius);
        }

        .livres-list.expanded {
            max-height: 500px;
            padding: 1rem;
            margin: 0.5rem 0;
        }

        .livre-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            border-bottom: 1px solid #e9ecef;
        }

        .livre-item:last-child {
            border-bottom: none;
        }

        /* État vide */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--gray);
        }

        .empty-state .icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: var(--gray);
        }

        /* Modal */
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
        
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            max-width: 400px;
            width: 90%;
            text-align: center;
        }
        
        .pin-input {
            width: 100%;
            padding: 1rem;
            font-size: 1.5rem;
            text-align: center;
            letter-spacing: 0.5rem;
            border: 2px solid #e0e0e0;
            border-radius: var(--border-radius);
            margin: 1.5rem 0;
            font-weight: bold;
        }
        
        .pin-input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }
        
        .modal-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }
        
        .btn-confirm {
            background: var(--primary);
            color: white;
        }
        
        .btn-confirm:hover {
            background: var(--secondary);
        }
        
        .btn-cancel {
            background: #f8f9fa;
            color: var(--gray);
            border: 2px solid #e9ecef;
        }
        
        .btn-cancel:hover {
            background: #e9ecef;
        }
        
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin: 1rem 0;
            font-weight: 600;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 0 15px;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .nav-buttons {
                flex-direction: column;
            }

            .filters-header {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-controls {
                flex-direction: column;
            }

            .section-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .ranking-table {
                font-size: 0.9rem;
            }

            .student-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }

            .modal-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<div class="page-header">
    <div class="container">
        <h1>
            <button class="reset-btn" onclick="openResetModal()">🔄</button>
            📊 Statistiques des Élèves
        </h1>
        <p>Classement par nombre de livres lus - Suivi de la lecture</p>
        
        <div class="nav-buttons">
            <a href="index.php" class="nav-btn secondary">📝 Formulaire d'Emprunt</a>
            <a href="livres.php" class="nav-btn secondary">📚 Catalogue des Livres</a>
            <a href="statistiques_eleves.php" class="nav-btn primary">📊 Statistiques Élèves</a>
        </div>
    </div>
</div>

<div class="container">
    <!-- Section Filtres -->
    <div class="filters-section">
        <div class="filters-header">
            <h2 class="filters-title">📅 Filtres de Période</h2>
            <div class="filter-controls">
                <div class="filter-group">
                    <label class="filter-label">Type de période</label>
                    <select class="filter-select" id="filtreType" onchange="updateFilterControls()">
                        <option value="semaine" <?php echo $filtre_type === 'semaine' ? 'selected' : ''; ?>>Semaine</option>
                        <option value="mois" <?php echo $filtre_type === 'mois' ? 'selected' : ''; ?>>Mois</option>
                        <option value="annee" <?php echo $filtre_type === 'annee' ? 'selected' : ''; ?>>Année</option>
                    </select>
                </div>
                
                <div class="filter-group" id="weekFilter" style="display: <?php echo $filtre_type === 'semaine' ? 'block' : 'none'; ?>">
                    <label class="filter-label">Semaine</label>
                    <input type="week" class="filter-input" id="weekInput" 
                           value="<?php echo $filtre_type === 'semaine' ? date('Y-\WW', strtotime($filtre_date)) : ''; ?>">
                </div>
                
                <div class="filter-group" id="monthFilter" style="display: <?php echo $filtre_type === 'mois' ? 'block' : 'none'; ?>">
                    <label class="filter-label">Mois</label>
                    <input type="month" class="filter-input" id="monthInput" 
                           value="<?php echo $filtre_type === 'mois' ? date('Y-m', strtotime($filtre_date)) : ''; ?>">
                </div>
                
                <div class="filter-group" id="yearFilter" style="display: <?php echo $filtre_type === 'annee' ? 'block' : 'none'; ?>">
                    <label class="filter-label">Année</label>
                    <select class="filter-select" id="yearSelect">
                        <?php foreach ($annees as $annee): ?>
                            <option value="<?php echo $annee; ?>" <?php echo $filtre_type === 'annee' && date('Y', strtotime($filtre_date)) == $annee ? 'selected' : ''; ?>>
                                <?php echo $annee; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button class="filter-btn" onclick="applyFilters()">🔍 Appliquer</button>
            </div>
        </div>
    </div>

    <!-- Messages d'alerte -->
    <?php if (isset($reset_success) && $reset_success): ?>
        <div class="alert alert-success">
            <?php echo $reset_message; ?>
        </div>
    <?php elseif (isset($reset_error) && $reset_error): ?>
        <div class="alert alert-error">
            <?php echo $reset_message; ?>
        </div>
    <?php endif; ?>

    <!-- Meilleur lecteur de la période -->
    <?php if ($meilleur_periode && $meilleur_periode['livres_periode'] > 0): ?>
    <div class="best-reader-section">
        <h2>🏆 MEILLEUR LECTEUR <?php echo strtoupper($filtre_type); ?></h2>
        <div class="best-reader-card">
            <div class="reader-avatar">
                <?php echo strtoupper(substr($meilleur_periode['prenom'], 0, 1) . substr($meilleur_periode['nom'], 0, 1)); ?>
            </div>
            <div class="reader-name"><?php echo htmlspecialchars($meilleur_periode['prenom'] . ' ' . $meilleur_periode['nom']); ?></div>
            <div class="reader-matricule"><?php echo htmlspecialchars($meilleur_periode['matricule']); ?></div>
            
            <div class="reader-stats">
                <div class="stat-badge gold">
                    📖 <?php echo $meilleur_periode['livres_periode']; ?> livre(s) cette période
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Classement de la période -->
    <div class="stats-section">
        <div class="section-header">
            <h2>📅 Classement de la Période</h2>
            <span class="section-period"><?php echo $periode_label; ?></span>
        </div>

        <?php if (!empty($stats_periode)): ?>
            <table class="ranking-table">
                <thead>
                    <tr>
                        <th style="width: 60px;">Rang</th>
                        <th>Élève</th>
                        <th style="width: 100px;">Livres lus</th>
                        <th style="width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats_periode as $index => $eleve): ?>
                    <tr>
                        <td class="rank-cell rank-<?php echo $index + 1; ?>">
                            <?php echo $index + 1; ?>
                        </td>
                        <td>
                            <div class="student-info">
                                <div class="student-avatar">
                                    <?php echo strtoupper(substr($eleve['prenom'], 0, 1) . substr($eleve['nom'], 0, 1)); ?>
                                </div>
                                <div class="student-details">
                                    <div class="name"><?php echo htmlspecialchars($eleve['prenom'] . ' ' . $eleve['nom']); ?></div>
                                    <div class="matricule"><?php echo htmlspecialchars($eleve['matricule']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="count-badge"><?php echo $eleve['livres_periode']; ?></span>
                        </td>
                        <td>
                            <button class="toggle-btn" onclick="toggleLivres('periode-<?php echo $eleve['id']; ?>')">
                                📋 Voir les livres
                            </button>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="4" style="padding: 0; border: none;">
                            <div class="livres-list" id="periode-<?php echo $eleve['id']; ?>">
                                <?php 
                                $livres_periode = getLivresDetails($pdo, $eleve['livres_periode_ids']);
                                foreach ($livres_periode as $livre): 
                                ?>
                                    <div class="livre-item">
                                        <span><strong>#<?php echo $livre['id']; ?></strong> - <?php echo htmlspecialchars($livre['titre']); ?></span>
                                        <span><?php echo htmlspecialchars($livre['auteur']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon">📚</div>
                <h3>Aucun emprunt pour cette période</h3>
                <p>Aucun élève n'a emprunté de livres pendant la période sélectionnée.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Classement général -->
    <div class="stats-section">
        <div class="section-header">
            <h2>🏅 Classement Général</h2>
            <span class="section-period">Tous les temps</span>
        </div>

        <?php if (!empty($stats_general)): ?>
            <table class="ranking-table">
                <thead>
                    <tr>
                        <th style="width: 60px;">Rang</th>
                        <th>Élève</th>
                        <th style="width: 100px;">Total livres</th>
                        <th style="width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats_general as $index => $eleve): ?>
                    <tr>
                        <td class="rank-cell rank-<?php echo $index + 1; ?>">
                            <?php echo $index + 1; ?>
                        </td>
                        <td>
                            <div class="student-info">
                                <div class="student-avatar">
                                    <?php echo strtoupper(substr($eleve['prenom'], 0, 1) . substr($eleve['nom'], 0, 1)); ?>
                                </div>
                                <div class="student-details">
                                    <div class="name"><?php echo htmlspecialchars($eleve['prenom'] . ' ' . $eleve['nom']); ?></div>
                                    <div class="matricule"><?php echo htmlspecialchars($eleve['matricule']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="count-badge"><?php echo $eleve['total_livres_lus']; ?></span>
                        </td>
                        <td>
                            <button class="toggle-btn" onclick="toggleLivres('general-<?php echo $eleve['id']; ?>')">
                                📋 Voir les livres
                            </button>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="4" style="padding: 0; border: none;">
                            <div class="livres-list" id="general-<?php echo $eleve['id']; ?>">
                                <?php 
                                $livres_general = getLivresDetails($pdo, $eleve['livres_ids']);
                                foreach ($livres_general as $livre): 
                                ?>
                                    <div class="livre-item">
                                        <span><strong>#<?php echo $livre['id']; ?></strong> - <?php echo htmlspecialchars($livre['titre']); ?></span>
                                        <span><?php echo htmlspecialchars($livre['auteur']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon">📚</div>
                <h3>Aucun emprunt enregistré</h3>
                <p>Aucun élève n'a encore emprunté de livres.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal de confirmation de remise à zéro -->
<div id="resetModal" class="modal">
    <div class="modal-content">
        <h2>🔄</h2>
        <p>Cette action va marquer tous les emprunts en cours comme terminés et réinitialiser les statistiques.</p>
        <p><strong>Code PIN requis :</strong></p>
        
        <form method="POST" id="resetForm">
            <input type="hidden" name="reset_stats" value="1">
            <input type="password" 
                   name="pin_code" 
                   class="pin-input" 
                   maxlength="4" 
                   pattern="[0-9]{4}" 
                   placeholder="____" 
                   required
                   oninput="this.value = this.value.replace(/[^0-9]/g, '')">
            <div class="modal-buttons">
                <button type="button" class="btn btn-cancel" onclick="closeResetModal()">Annuler</button>
                <button type="submit" class="btn btn-confirm">Confirmer</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleLivres(elementId) {
    const element = document.getElementById(elementId);
    element.classList.toggle('expanded');
    
    const button = element.previousElementSibling.querySelector('.toggle-btn');
    if (element.classList.contains('expanded')) {
        button.textContent = '📋 Masquer les livres';
    } else {
        button.textContent = '📋 Voir les livres';
    }
}

function updateFilterControls() {
    const filtreType = document.getElementById('filtreType').value;
    
    // Masquer tous les contrôles
    document.getElementById('weekFilter').style.display = 'none';
    document.getElementById('monthFilter').style.display = 'none';
    document.getElementById('yearFilter').style.display = 'none';
    
    // Afficher le contrôle approprié
    if (filtreType === 'semaine') {
        document.getElementById('weekFilter').style.display = 'block';
    } else if (filtreType === 'mois') {
        document.getElementById('monthFilter').style.display = 'block';
    } else if (filtreType === 'annee') {
        document.getElementById('yearFilter').style.display = 'block';
    }
}

function applyFilters() {
    const filtreType = document.getElementById('filtreType').value;
    let dateValue = '';
    
    if (filtreType === 'semaine') {
        const weekValue = document.getElementById('weekInput').value;
        if (weekValue) {
            // Convertir la semaine en date (premier jour de la semaine)
            const [year, week] = weekValue.split('-W');
            dateValue = getDateOfISOWeek(week, year);
        }
    } else if (filtreType === 'mois') {
        dateValue = document.getElementById('monthInput').value + '-01';
    } else if (filtreType === 'annee') {
        dateValue = document.getElementById('yearSelect').value + '-01-01';
    }
    
    // Construire l'URL avec les paramètres
    const url = new URL(window.location.href);
    url.searchParams.set('filtre', filtreType);
    if (dateValue) {
        url.searchParams.set('date', dateValue);
    }
    
    window.location.href = url.toString();
}

function getDateOfISOWeek(week, year) {
    const simple = new Date(year, 0, 1 + (week - 1) * 7);
    const dow = simple.getDay();
    const ISOweekStart = simple;
    if (dow <= 4)
        ISOweekStart.setDate(simple.getDate() - simple.getDay() + 1);
    else
        ISOweekStart.setDate(simple.getDate() + 8 - simple.getDay());
    return ISOweekStart.toISOString().split('T')[0];
}

// Fonctions pour la modal de remise à zéro
function openResetModal() {
    document.getElementById('resetModal').style.display = 'flex';
    document.querySelector('.pin-input').focus();
}

function closeResetModal() {
    document.getElementById('resetModal').style.display = 'none';
    document.getElementById('resetForm').reset();
}

// Fermer la modal en cliquant à l'extérieur
document.getElementById('resetModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeResetModal();
    }
});

// Gérer la saisie du code PIN
document.querySelector('.pin-input').addEventListener('input', function(e) {
    if (this.value.length === 4) {
        this.blur();
    }
});

// Fermer tous les détails quand on clique ailleurs
document.addEventListener('click', function(e) {
    if (!e.target.classList.contains('toggle-btn')) {
        document.querySelectorAll('.livres-list').forEach(list => {
            list.classList.remove('expanded');
        });
        document.querySelectorAll('.toggle-btn').forEach(btn => {
            btn.textContent = '📋 Voir les livres';
        });
    }
});

// Initialiser les contrôles de filtre au chargement
document.addEventListener('DOMContentLoaded', function() {
    updateFilterControls();
});
</script>

</body>
</html>