<?php
/**
 * Page de gestion des badges étudiants (Avec champ âge)
 */
require_once '../config/database.php';
session_start();

$message = '';
$messageType = '';
$action = $_GET['action'] ?? 'list';
$edit_user = null;

// Vérifier si la colonne actif existe
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'actif'");
    $hasActifColumn = $stmt->rowCount() > 0;
} catch (PDOException $e) {
    $hasActifColumn = false;
}

// Vérifier si la colonne age existe, sinon la créer
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'age'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN age VARCHAR(20) NULL AFTER prenom");
    } else {
        // Modifier le type de colonne si elle existe déjà en INT
        $stmt = $pdo->query("SHOW COLUMNS FROM utilisateurs WHERE Field = 'age'");
        $column = $stmt->fetch();
        if ($column && strpos($column['Type'], 'int') !== false) {
            $pdo->exec("ALTER TABLE utilisateurs MODIFY COLUMN age VARCHAR(20) NULL");
        }
    }
} catch (PDOException $e) {
    // Ignorer l'erreur si la colonne existe déjà
}

// Récupérer les paramètres de recherche pour l'export
$search = $_GET['search'] ?? '';
$filter_actif = $_GET['filter_actif'] ?? 'all';

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=badges_etudiants_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // Ajouter BOM pour Excel (UTF-8)
    fwrite($output, "\xEF\xBB\xBF");
    
    // En-têtes CSV
    $headers = ['ID', 'Matricule', 'Nom', 'Prénom', 'Âge', 'Contact', 'Adresse', 'Email'];
    if ($hasActifColumn) {
        $headers[] = 'Statut';
    }
    fputcsv($output, $headers);
    
    // Récupérer les données avec les mêmes filtres que l'affichage
    $sql = "SELECT * FROM utilisateurs WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR id LIKE ? OR matricule LIKE ? OR contact LIKE ?)";
        $search_term = "%$search%";
        $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term, $search_term]);
    }
    
    if ($hasActifColumn && $filter_actif !== 'all') {
        $sql .= " AND actif = ?";
        $params[] = $filter_actif;
    }
    
    $sql .= " ORDER BY id DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $utilisateurs = $stmt->fetchAll();
    
    // Écrire les données
    foreach ($utilisateurs as $user) {
        $row = [
            $user['id'],
            $user['matricule'],
            $user['nom'],
            $user['prenom'],
            $user['age'] ?? '',
            $user['contact'] ?? '',
            $user['adresse'] ?? '',
            $user['email']
        ];
        if ($hasActifColumn) {
            $row[] = $user['actif'] ? 'Actif' : 'Inactif';
        }
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

// Import CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
    $fileName = $_FILES['csv_file']['tmp_name'];
    $importCount = 0;
    $errorCount = 0;
    $errors = [];

    if (($handle = fopen($fileName, "r")) !== FALSE) {
        // Lire l'en-tête (première ligne)
        $header = fgetcsv($handle);
        
        // Vérifier si le fichier a un BOM UTF-8 et le retirer si nécessaire
        if (isset($header[0]) && substr($header[0], 0, 3) == "\xEF\xBB\xBF") {
            $header[0] = substr($header[0], 3);
        }

        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if (count($data) < 6) continue; // Au moins 6 colonnes requises

            // Nettoyer les données
            $matricule = trim($data[1] ?? '');
            $nom = trim($data[2] ?? '');
            $prenom = trim($data[3] ?? '');
            $age = trim($data[4] ?? '');
            $contact = trim($data[5] ?? '');
            $adresse = trim($data[6] ?? '');
            $email = trim($data[7] ?? '');

            // Validation des champs obligatoires
            if (empty($matricule) || empty($nom) || empty($prenom)) {
                $errorCount++;
                $errors[] = "Ligne " . ($importCount + $errorCount + 1) . ": Matricule, Nom et Prénom sont obligatoires";
                continue;
            }

            try {
                // Vérifier si le matricule existe déjà
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE matricule = ?");
                $stmt->execute([$matricule]);
                
                if ($stmt->fetchColumn() > 0) {
                    $errorCount++;
                    $errors[] = "Ligne " . ($importCount + $errorCount + 1) . ": Le matricule '$matricule' existe déjà";
                    continue;
                }

                // Générer l'email s'il n'est pas fourni
                if (empty($email)) {
                    $email = strtolower($prenom . '.' . $nom . '@bibliotheque.local');
                }

                $mot_de_passe = password_hash('password123', PASSWORD_DEFAULT);

                // Insertion
                if ($hasActifColumn) {
                    $stmt = $pdo->prepare("
                        INSERT INTO utilisateurs (matricule, nom, prenom, age, contact, adresse, email, mot_de_passe, role, actif)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'user', 1)
                    ");
                    $stmt->execute([$matricule, $nom, $prenom, $age ?: null, $contact, $adresse, $email, $mot_de_passe]);
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO utilisateurs (matricule, nom, prenom, age, contact, adresse, email, mot_de_passe, role)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'user')
                    ");
                    $stmt->execute([$matricule, $nom, $prenom, $age ?: null, $contact, $adresse, $email, $mot_de_passe]);
                }
                
                $importCount++;

            } catch (PDOException $e) {
                $errorCount++;
                $errors[] = "Ligne " . ($importCount + $errorCount + 1) . ": Erreur - " . $e->getMessage();
            }
        }
        fclose($handle);

        // Message de résultat
        if ($importCount > 0) {
            $messageType = 'success';
            $message = "Import réussi : $importCount badge(s) ajouté(s)";
            if ($errorCount > 0) {
                $message .= " - $errorCount erreur(s)";
                $message .= "<br>Erreurs détaillées :<br>" . implode("<br>", $errors);
            }
        } else {
            $messageType = 'error';
            $message = "Aucun badge importé. Erreurs :<br>" . implode("<br>", $errors);
        }
    } else {
        $messageType = 'error';
        $message = "Erreur lors de l'ouverture du fichier CSV";
    }
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action_type = $_POST['action_type'] ?? '';
    
    // Ajouter un nouvel utilisateur
    if ($action_type === 'add') {
        $matricule = trim($_POST['matricule'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $age = trim($_POST['age'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');
        
        if (!empty($matricule) && !empty($nom) && !empty($prenom)) {
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE matricule = ?");
                $stmt->execute([$matricule]);
                if ($stmt->fetchColumn() > 0) {
                    $messageType = 'error';
                    $message = 'Ce matricule existe déjà dans la base de données';
                } else {
                    $email = strtolower($prenom . '.' . $nom . '@bibliotheque.local');
                    $mot_de_passe = password_hash('password123', PASSWORD_DEFAULT);
                    
                    if ($hasActifColumn) {
                        $stmt = $pdo->prepare("
                            INSERT INTO utilisateurs (matricule, nom, prenom, age, contact, adresse, email, mot_de_passe, role, actif)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'user', 1)
                        ");
                        $stmt->execute([$matricule, $nom, $prenom, $age ?: null, $contact, $adresse, $email, $mot_de_passe]);
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO utilisateurs (matricule, nom, prenom, age, contact, adresse, email, mot_de_passe, role)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'user')
                        ");
                        $stmt->execute([$matricule, $nom, $prenom, $age ?: null, $contact, $adresse, $email, $mot_de_passe]);
                    }
                    
                    $new_id = $pdo->lastInsertId();
                    $messageType = 'success';
                    $message = "Badge créé avec succès ! <br><strong>ID Badge: #$new_id</strong><br>Matricule: $matricule<br>Nom: $prenom $nom";
                    if ($age) {
                        $message .= "<br>Tranche d'âge: $age";
                    }
                }
            } catch (PDOException $e) {
                $messageType = 'error';
                $message = 'Erreur : ' . $e->getMessage();
            }
        } else {
            $messageType = 'warning';
            $message = 'Veuillez remplir tous les champs obligatoires (Matricule, Nom, Prénom)';
        }
    }
    
    // Modifier un utilisateur
    elseif ($action_type === 'edit') {
        $id = $_POST['id'] ?? '';
        $matricule = trim($_POST['matricule'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $age = trim($_POST['age'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');
        $actif = isset($_POST['actif']) ? 1 : 0;
        
        if (!empty($id) && !empty($matricule) && !empty($nom) && !empty($prenom)) {
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE matricule = ? AND id != ?");
                $stmt->execute([$matricule, $id]);
                if ($stmt->fetchColumn() > 0) {
                    $messageType = 'error';
                    $message = 'Ce matricule est déjà utilisé par un autre étudiant';
                } else {
                    if ($hasActifColumn) {
                        $stmt = $pdo->prepare("
                            UPDATE utilisateurs 
                            SET matricule = ?, nom = ?, prenom = ?, age = ?, contact = ?, adresse = ?, actif = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$matricule, $nom, $prenom, $age ?: null, $contact, $adresse, $actif, $id]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE utilisateurs 
                            SET matricule = ?, nom = ?, prenom = ?, age = ?, contact = ?, adresse = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$matricule, $nom, $prenom, $age ?: null, $contact, $adresse, $id]);
                    }
                    
                    $messageType = 'success';
                    $message = 'Badge mis à jour avec succès';
                    $action = 'list';
                }
            } catch (PDOException $e) {
                $messageType = 'error';
                $message = 'Erreur : ' . $e->getMessage();
            }
        }
    }
    
    // Activer/Désactiver un utilisateur
    elseif ($action_type === 'toggle_status' && $hasActifColumn) {
        $id = $_POST['id'] ?? '';
        $actif = $_POST['actif'] ?? 0;
        
        try {
            $stmt = $pdo->prepare("UPDATE utilisateurs SET actif = ? WHERE id = ?");
            $stmt->execute([$actif, $id]);
            
            $messageType = 'success';
            $message = $actif ? 'Badge activé' : 'Badge désactivé';
        } catch (PDOException $e) {
            $messageType = 'error';
            $message = 'Erreur : ' . $e->getMessage();
        }
    }
    
    // Supprimer un utilisateur
    elseif ($action_type === 'delete') {
        $id = $_POST['id'] ?? '';
        
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM emprunts WHERE utilisateur_id = ? AND statut = 'en_cours'");
            $stmt->execute([$id]);
            $emprunts_actifs = $stmt->fetchColumn();
            
            if ($emprunts_actifs > 0) {
                $messageType = 'error';
                $message = 'Impossible de supprimer : cet étudiant a des emprunts en cours';
            } else {
                $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
                $stmt->execute([$id]);
                
                $messageType = 'success';
                $message = 'Badge supprimé avec succès';
            }
        } catch (PDOException $e) {
            $messageType = 'error';
            $message = 'Erreur : ' . $e->getMessage();
        }
    }
}

// Récupérer les utilisateurs pour l'affichage
if ($action === 'list') {
    $sql = "SELECT * FROM utilisateurs WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR id LIKE ? OR matricule LIKE ? OR contact LIKE ?)";
        $search_term = "%$search%";
        $params = [$search_term, $search_term, $search_term, $search_term, $search_term];
    }
    
    if ($hasActifColumn && $filter_actif !== 'all') {
        $sql .= " AND actif = ?";
        $params[] = $filter_actif;
    }
    
    $sql .= " ORDER BY id DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $utilisateurs = $stmt->fetchAll();
}

// Récupérer un utilisateur pour édition
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $edit_user = $stmt->fetch();
    
    if (!$edit_user) {
        $action = 'list';
        $messageType = 'error';
        $message = 'Utilisateur non trouvé';
    }
}

// Statistiques
if ($hasActifColumn) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE actif = 1");
    $total_actifs = $stmt->fetchColumn();
} else {
    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs");
    $total_actifs = $stmt->fetchColumn();
}

$stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs");
$total_users = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(DISTINCT utilisateur_id) FROM emprunts WHERE statut = 'en_cours'");
$users_avec_emprunts = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Badges</title>
     <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/favicon-16x16.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #1c4dec 0%, #1c4dec 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 1400px; margin: 0 auto; }
        .header {
            background: linear-gradient(135deg, #1a2f4d 0%, #0f1c2e 100%);
            padding: 25px 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 { color: #ffd700; font-size: 32px; }
        .nav-btn {
            padding: 12px 24px;
            background: #ffd700;
            color: #0a1628;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
        }
        .nav-btn.secondary {
            background: rgba(255, 255, 255, 0.2);
            color: #ffd700;
            border: 2px solid rgba(255, 215, 0, 0.3);
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
        }
        .stat-number { font-size: 36px; color: #ffd700; font-weight: 700; }
        .stat-label { color: #b0b0b0; }
        .card {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
        }
        .card h2 { color: #ffd700; margin-bottom: 25px; }
        .alert {
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
        }
        .alert-success { background: rgba(16, 185, 129, 0.2); border: 2px solid #10b981; color: #6ee7b7; }
        .alert-error { background: rgba(239, 68, 68, 0.2); border: 2px solid #ef4444; color: #fca5a5; }
        .alert-warning { background: rgba(251, 191, 36, 0.2); border: 2px solid #fbbf24; color: #fcd34d; }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        .form-group.full-width { grid-column: 1 / -1; }
        label { display: block; color: #e0e0e0; margin-bottom: 10px; font-weight: 500; }
        .required { color: #ffd700; }
        input, textarea, select {
            width: 100%;
            padding: 15px;
            border: 2px solid rgba(255, 215, 0, 0.3);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            font-family: 'Poppins', sans-serif;
        }
        select option {
            background: #1a2f4d;
            color: #fff;
        }
        input[type="number"] {
            -moz-appearance: textfield;
        }
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        textarea { min-height: 100px; resize: vertical; }
        .btn {
            padding: 14px 28px;
            background: #ffd700;
            color: #0a1628;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-secondary {
            background: rgba(255, 255, 255, 0.2);
            color: #ffd700;
            border: 2px solid rgba(255, 215, 0, 0.3);
        }
        .btn-danger {
            background: rgba(239, 68, 68, 0.3);
            color: #fca5a5;
            border: 2px solid #ef4444;
        }
        .btn-export {
            background: rgba(34, 197, 94, 0.3);
            color: #86efac;
            border: 2px solid #22c55e;
        }
        .search-bar { display: flex; gap: 15px; margin-bottom: 25px; flex-wrap: wrap; }
        .search-bar input { flex: 1; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 18px; text-align: left; border-bottom: 1px solid rgba(255, 215, 0, 0.1); }
        th { background: rgba(255, 215, 0, 0.1); color: #ffd700; }
        td { color: #e0e0e0; }
        .badge { padding: 6px 14px; border-radius: 20px; font-size: 12px; display: inline-block; }
        .badge-active { background: rgba(16, 185, 129, 0.3); color: #6ee7b7; }
        .badge-inactive { background: rgba(239, 68, 68, 0.3); color: #fca5a5; }
        .badge-id { background: #ffd700; color: #0a1628; font-weight: 700; padding: 10px 20px; }
        .action-buttons { display: flex; gap: 8px; }
        .btn-small { padding: 8px 16px; font-size: 14px; }
        .export-section { display: flex; justify-content: flex-end; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Gestion des Badges</h1>
            <div style="display: flex; gap: 15px;">
                <a href="../public/index.php" class="nav-btn">Formulaire d'Emprunt</a>
                <?php if ($action !== 'add'): ?>
                <a href="?action=add" class="nav-btn secondary">Nouveau Badge</a>
                <?php endif; ?>
                 <a href="../index.php" class="nav-btn secondary">🏠 Accueil</a>
            </div>
        </div>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_users; ?></div>
                <div class="stat-label">Total badges</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_actifs; ?></div>
                <div class="stat-label"><?php echo $hasActifColumn ? 'Badges actifs' : 'Utilisateurs'; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $users_avec_emprunts; ?></div>
                <div class="stat-label">Avec emprunts</div>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'add' || $action === 'edit'): ?>
        <div class="card">
            <h2><?php echo $action === 'add' ? 'Créer un Badge' : 'Modifier le Badge'; ?></h2>
            <form method="POST">
                <input type="hidden" name="action_type" value="<?php echo $action; ?>">
                <?php if ($action === 'edit'): ?>
                <input type="hidden" name="id" value="<?php echo $edit_user['id']; ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Matricule <span class="required">*</span></label>
                        <input type="text" name="matricule" value="<?php echo htmlspecialchars($edit_user['matricule'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Nom <span class="required">*</span></label>
                        <input type="text" name="nom" value="<?php echo htmlspecialchars($edit_user['nom'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Prénom <span class="required">*</span></label>
                        <input type="text" name="prenom" value="<?php echo htmlspecialchars($edit_user['prenom'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Tranche d'âge</label>
                        <select name="age" style="width: 100%; padding: 15px; border: 2px solid rgba(255, 215, 0, 0.3); border-radius: 12px; background: rgba(255, 255, 255, 0.1); color: #fff; font-family: 'Poppins', sans-serif;">
                            <option value="">-- Sélectionner --</option>
                            <option value="6-12 ans" <?php echo ($edit_user['age'] ?? '') === '6-12 ans' ? 'selected' : ''; ?>>6-12 ans</option>
                            <option value="13-17 ans" <?php echo ($edit_user['age'] ?? '') === '13-17 ans' ? 'selected' : ''; ?>>13-17 ans</option>
                            <option value="18 ans +" <?php echo ($edit_user['age'] ?? '') === '18 ans +' ? 'selected' : ''; ?>>18 ans +</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Contact</label>
                        <input type="text" name="contact" value="<?php echo htmlspecialchars($edit_user['contact'] ?? ''); ?>">
                    </div>
                    <div class="form-group full-width">
                        <label>Adresse</label>
                        <textarea name="adresse"><?php echo htmlspecialchars($edit_user['adresse'] ?? ''); ?></textarea>
                    </div>
                    <?php if ($hasActifColumn && $action === 'edit'): ?>
                    <div class="form-group">
                        <label><input type="checkbox" name="actif" <?php echo ($edit_user['actif'] ?? 0) ? 'checked' : ''; ?>> Badge actif</label>
                    </div>
                    <?php endif; ?>
                </div>

                <div style="display: flex; gap: 15px; margin-top: 20px;">
                    <button type="submit" class="btn"><?php echo $action === 'add' ? 'Créer' : 'Enregistrer'; ?></button>
                    <a href="?action=list" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
        <div class="card">
            <div style="display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap;">
                <a href="?action=list&export=csv&search=<?php echo urlencode($search); ?>&filter_actif=<?php echo $filter_actif; ?>" class="btn btn-export">
                    📊 Exporter en CSV
                </a>
                
                <form method="POST" enctype="multipart/form-data" style="display: flex; gap: 10px; align-items: center;">
                    <input type="file" name="csv_file" accept=".csv" required style="color: #fff;">
                    <button type="submit" class="btn" style="background: rgba(59, 130, 246, 0.3); color: #93c5fd; border: 2px solid #3b82f6;">
                        📥 Importer CSV
                    </button>
                </form>
            </div>

            <form method="GET" class="search-bar">
                <input type="hidden" name="action" value="list">
                <input type="text" name="search" placeholder="Rechercher..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
                <?php if ($hasActifColumn): ?>
                <select name="filter_actif" onchange="this.form.submit()">
                    <option value="all">Tous</option>
                    <option value="1" <?php echo $filter_actif === '1' ? 'selected' : ''; ?>>Actifs</option>
                    <option value="0" <?php echo $filter_actif === '0' ? 'selected' : ''; ?>>Inactifs</option>
                </select>
                <?php endif; ?>
                <button type="submit" class="btn btn-small">Rechercher</button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Matricule</th>
                        <th>Nom</th>
                        <th>Âge</th>
                        <th>Contact</th>
                        <th>Adresse</th>
                        <?php if ($hasActifColumn): ?><th>Statut</th><?php endif; ?>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $user): ?>
                    <tr>
                        <td><span class="badge badge-id">#<?php echo $user['id']; ?></span></td>
                        <td><?php echo htmlspecialchars($user['matricule']); ?></td>
                        <td><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></td>
                        <td><?php echo $user['age'] ? htmlspecialchars($user['age']) : '-'; ?></td>
                        <td><?php echo htmlspecialchars($user['contact'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars(substr($user['adresse'] ?? '-', 0, 30)); ?></td>
                        <?php if ($hasActifColumn): ?>
                        <td><span class="badge <?php echo ($user['actif'] ?? 0) ? 'badge-active' : 'badge-inactive'; ?>">
                            <?php echo ($user['actif'] ?? 0) ? 'Actif' : 'Inactif'; ?>
                        </span></td>
                        <?php endif; ?>
                        <td>
                            <div class="action-buttons">
                                <a href="?action=edit&id=<?php echo $user['id']; ?>" class="btn btn-small btn-secondary">Modifier</a>
                                <?php if ($hasActifColumn): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action_type" value="toggle_status">
                                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                    <input type="hidden" name="actif" value="<?php echo ($user['actif'] ?? 0) ? 0 : 1; ?>">
                                    <button type="submit" class="btn btn-small"><?php echo ($user['actif'] ?? 0) ? 'Désactiver' : 'Activer'; ?></button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Supprimer ce badge ?');">
                                    <input type="hidden" name="action_type" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>