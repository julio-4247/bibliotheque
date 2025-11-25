<?php
/**
 * Page de retour des livres - Par ID étudiant + ID livre
 * Emplacement : public/retour_livre.php
 */
require_once '../config/database.php';

$message = '';
$messageType = 'success';
$emprunts_actifs = [];
$student_info = null;

// Traitement du retour de livre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'retour_livre') {
    $student_search = trim($_POST['student_search'] ?? '');
    $livre_id = trim($_POST['livre_id'] ?? '');
    
    if (empty($student_search) || empty($livre_id)) {
        $message = "ERREUR : Veuillez remplir l'ID étudiant et l'ID livre";
        $messageType = 'error';
    } else {
        try {
            $pdo->beginTransaction();
            
            // 1. Trouver l'étudiant
            $stmt = $pdo->prepare("
                SELECT id FROM utilisateurs 
                WHERE id = ? OR UPPER(matricule) = UPPER(?)
            ");
            $stmt->execute([$student_search, $student_search]);
            $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$utilisateur) {
                throw new Exception("Étudiant introuvable");
            }
            
            // 2. Trouver l'emprunt en cours pour cet étudiant et ce livre
            $stmt = $pdo->prepare("
                SELECT e.*, l.id as livre_id, l.titre, l.quantite_disponible 
                FROM emprunts e 
                JOIN livres l ON e.livre_id = l.id 
                WHERE e.utilisateur_id = ? AND l.id = ? AND e.statut = 'en_cours'
            ");
            $stmt->execute([$utilisateur['id'], $livre_id]);
            $emprunt = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$emprunt) {
                throw new Exception("Aucun emprunt trouvé pour cet étudiant et ce livre");
            }
            
            // 3. Marquer l'emprunt comme retourné
            $stmt = $pdo->prepare("
                UPDATE emprunts 
                SET statut = 'retourne', date_retour_effective = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$emprunt['id']]);
            
            // 4. Augmenter la quantité disponible
            $new_quantite = $emprunt['quantite_disponible'] + 1;
            $stmt = $pdo->prepare("
                UPDATE livres 
                SET quantite_disponible = ?, disponible = 1 
                WHERE id = ?
            ");
            $stmt->execute([$new_quantite, $emprunt['livre_id']]);
            
            $pdo->commit();
            
            $message = "✅ SUCCÈS : Le livre '{$emprunt['titre']}' (ID: {$livre_id}) a été retourné avec succès !";
            $messageType = 'success';
            
            // Redirection automatique
            echo '<script>setTimeout(() => window.location.href = "retour_livre.php", 2500);</script>';
            
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = "❌ ERREUR : " . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Recherche des emprunts actifs d'un étudiant (pour affichage)
if (isset($_GET['student_search']) && !empty($_GET['student_search'])) {
    $student_search = trim($_GET['student_search']);
    
    try {
        // Récupérer les infos de l'étudiant par ID ou MATRICULE
        $stmt = $pdo->prepare("
            SELECT id, matricule, prenom, nom, contact 
            FROM utilisateurs 
            WHERE id = ? OR UPPER(matricule) = UPPER(?)
        ");
        $stmt->execute([$student_search, $student_search]);
        $student_info = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($student_info) {
            // Récupérer les emprunts en cours
            $stmt = $pdo->prepare("
                SELECT e.id, e.date_emprunt, e.date_retour_prevue,
                       l.id as livre_id, l.titre, l.auteur, l.isbn,
                       DATEDIFF(NOW(), e.date_retour_prevue) as jours_retard
                FROM emprunts e
                JOIN livres l ON e.livre_id = l.id
                WHERE e.utilisateur_id = ? AND e.statut = 'en_cours'
                ORDER BY e.date_emprunt DESC
            ");
            $stmt->execute([$student_info['id']]);
            $emprunts_actifs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $message = "❌ Aucun étudiant trouvé avec cet ID ou matricule: " . htmlspecialchars($student_search);
            $messageType = 'error';
        }
    } catch (PDOException $e) {
        $message = "❌ ERREUR : " . $e->getMessage();
        $messageType = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/favicon-16x16.png">
    <title>📚 Retour de Livre</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy-blue: #001f3f;
            --light-navy: #0a4d7d;
            --accent-blue: #2196F3;
            --white: #ffffff;
            --light-gray: #f5f7fa;
            --text-dark: #1a1a1a;
            --text-gray: #6c757d;
            --shadow: 0 10px 30px rgba(0, 31, 63, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #001f3f 0%, #0a4d7d 100%);
            min-height: 100vh;
            color: var(--text-dark);
            padding: 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        .card {
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow);
            padding: 30px;
            margin-bottom: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: var(--navy-blue);
            font-size: 32px;
            margin-bottom: 10px;
        }

        .header p {
            color: var(--text-gray);
            font-size: 16px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--navy-blue);
        }

        .form-group input {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e0e7ff;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 4px rgba(33, 150, 243, 0.1);
        }

        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2196F3, #1976D2);
            color: white;
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(33, 150, 243, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            width: 100%;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
        }

        .btn-secondary {
            background: var(--light-gray);
            color: var(--text-dark);
            width: 100%;
            margin-top: 15px;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
        }

        .nav-buttons {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        .nav-btn {
            flex: 1;
            padding: 12px 20px;
            border-radius: 12px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s ease;
            background: var(--navy-blue);
            color: white;
            display: inline-block;
        }

        .nav-btn:hover {
            transform: translateY(-2px);
        }

        .message {
            padding: 15px 20px;
            margin-bottom: 25px;
            border-radius: 12px;
            font-weight: 500;
            text-align: center;
        }

        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 2px solid #10b981;
        }

        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 2px solid #ef4444;
        }

        .student-card {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            border: 2px solid #3b82f6;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .student-card h3 {
            color: var(--navy-blue);
            margin-bottom: 15px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #1e40af;
        }

        .info-value {
            color: var(--navy-blue);
        }

        .emprunts-list {
            margin-top: 20px;
        }

        .emprunt-item {
            background: var(--light-gray);
            border: 2px solid #e0e7ff;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }

        .emprunt-item:hover {
            border-color: var(--accent-blue);
            box-shadow: 0 4px 15px rgba(33, 150, 243, 0.2);
        }

        .emprunt-item.retard {
            border-color: #ef4444;
            background: #fef2f2;
        }

        .emprunt-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .emprunt-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--navy-blue);
        }

        .livre-id-badge {
            background: var(--navy-blue);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }

        .badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-retard {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-ok {
            background: #d1fae5;
            color: #065f46;
        }

        .emprunt-details {
            font-size: 14px;
            color: var(--text-gray);
            margin-bottom: 15px;
        }

        .emprunt-details span {
            display: inline-block;
            margin-right: 20px;
        }

        .no-emprunts {
            text-align: center;
            padding: 40px;
            color: var(--text-gray);
        }

        .no-emprunts-icon {
            font-size: 64px;
            margin-bottom: 15px;
        }

        .divider {
            border: 0;
            border-top: 2px dashed #e2e8f0;
            margin: 30px 0;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--navy-blue);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .hint-text {
            font-size: 13px;
            color: var(--text-gray);
            margin-top: 5px;
        }

        @media (max-width: 768px) {
            .nav-buttons {
                flex-direction: column;
            }
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <h1>📚 Retour de Livre</h1>
                <p>Retour rapide : Entrez l'ID étudiant et l'ID du livre</p>
            </div>

            <?php if ($message): ?>
                <div class="message <?php echo $messageType; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Formulaire de retour rapide -->
            <div class="section-title">⚡ Retour Rapide</div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="retour_livre">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="student_search">🎓 ID ou Matricule Étudiant</label>
                        <input 
                            type="text" 
                            id="student_search" 
                            name="student_search" 
                            placeholder="Ex: 1 ou ETU001" 
                            required
                        >
                        <div class="hint-text">Entrez l'ID numérique ou le matricule</div>
                    </div>

                    <div class="form-group">
                        <label for="livre_id">📖 ID du Livre</label>
                        <input 
                            type="number" 
                            id="livre_id" 
                            name="livre_id" 
                            placeholder="Ex: 42" 
                            required
                            min="1"
                        >
                        <div class="hint-text">L'ID du livre à retourner</div>
                    </div>
                </div>

                <button type="submit" class="btn btn-success">
                    ✅ Valider le Retour
                </button>
            </form>

            <hr class="divider">

            <!-- Formulaire de consultation -->
            <div class="section-title">🔍 Voir les Emprunts d'un Étudiant</div>
            <form method="GET" action="">
                <div class="form-group">
                    <label for="student_search_view">🎓 ID ou Matricule Étudiant</label>
                    <input 
                        type="text" 
                        id="student_search_view" 
                        name="student_search" 
                        placeholder="Ex: 1 ou ETU001" 
                        value="<?php echo htmlspecialchars($_GET['student_search'] ?? ''); ?>"
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    🔍 Afficher les Emprunts
                </button>
            </form>

            <div class="nav-buttons">
                <a href="livres.php" class="nav-btn">📚 Catalogue</a>
                <a href="../api/get_emprunts.php" class="nav-btn">📋 Emprunts</a>
                <a href="index.php" class="nav-btn">➕ Nouvel Emprunt</a>
            </div>
        </div>

        <!-- Affichage des emprunts actifs -->
        <?php if ($student_info): ?>
            <div class="card">
                <div class="student-card">
                    <h3>👤 Informations de l'étudiant</h3>
                    <div class="info-row">
                        <span class="info-label">ID:</span>
                        <span class="info-value"><?php echo $student_info['id']; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Matricule:</span>
                        <span class="info-value"><?php echo htmlspecialchars($student_info['matricule']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Nom complet:</span>
                        <span class="info-value"><?php echo htmlspecialchars($student_info['prenom'] . ' ' . $student_info['nom']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Contact:</span>
                        <span class="info-value"><?php echo htmlspecialchars($student_info['contact'] ?? '-'); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Emprunts actifs:</span>
                        <span class="info-value"><?php echo count($emprunts_actifs); ?></span>
                    </div>
                </div>

                <h3 style="margin-bottom: 20px; color: var(--navy-blue);">📚 Emprunts en cours</h3>

                <?php if (empty($emprunts_actifs)): ?>
                    <div class="no-emprunts">
                        <div class="no-emprunts-icon">✅</div>
                        <p><strong>Aucun emprunt en cours</strong></p>
                        <p>Cet étudiant n'a pas de livre à retourner</p>
                    </div>
                <?php else: ?>
                    <div class="emprunts-list">
                        <?php foreach ($emprunts_actifs as $emprunt): ?>
                            <div class="emprunt-item <?php echo $emprunt['jours_retard'] > 0 ? 'retard' : ''; ?>">
                                <div class="emprunt-header">
                                    <div class="emprunt-title">
                                        📖 <?php echo htmlspecialchars($emprunt['titre']); ?>
                                        <span class="livre-id-badge">ID: <?php echo $emprunt['livre_id']; ?></span>
                                    </div>
                                    <?php if ($emprunt['jours_retard'] > 0): ?>
                                        <span class="badge badge-retard">
                                            ⚠️ Retard: <?php echo $emprunt['jours_retard']; ?> jour(s)
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-ok">✓ À temps</span>
                                    <?php endif; ?>
                                </div>

                                <div class="emprunt-details">
                                    <span>👤 <strong><?php echo htmlspecialchars($emprunt['auteur']); ?></strong></span>
                                    <span>📅 Emprunté: <?php echo date('d/m/Y', strtotime($emprunt['date_emprunt'])); ?></span>
                                    <span>🔙 Retour prévu: <?php echo date('d/m/Y', strtotime($emprunt['date_retour_prevue'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Focus automatique sur le premier champ
        document.getElementById('student_search').focus();
        
        // Auto-remplissage depuis l'affichage des emprunts
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('student_search')) {
            document.getElementById('student_search').value = urlParams.get('student_search');
        }
    </script>
</body>
</html>