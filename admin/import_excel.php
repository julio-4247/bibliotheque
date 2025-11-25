<?php
/**
 * Import des livres depuis CSV - VERSION CORRIGÉE
 * Emplacement : admin/import_excel.php
 */
require_once '../config/database.php';

// Configuration
ini_set('max_execution_time', 300);
ini_set('memory_limit', '512M');

$message = '';
$messageType = 'success';
$imported = 0;
$updated = 0;
$errors = 0;
$skipped = 0;
$error_messages = [];

// Fonction pour vérifier les colonnes de la table
function getTableColumns($pdo) {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM livres");
        $columns = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $columns[] = $row['Field'];
        }
        return $columns;
    } catch (PDOException $e) {
        return [];
    }
}

// Fonction pour récupérer les catégories
function getCategories($pdo) {
    try {
        $stmt = $pdo->query("SELECT id, nom FROM categories ORDER BY nom");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// Fonction pour ajouter une nouvelle catégorie
function addCategory($pdo, $nom) {
    try {
        // Vérifier si la catégorie existe déjà
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE nom = ?");
        $stmt->execute([trim($nom)]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            return $existing['id'];
        }
        
        // Ajouter la nouvelle catégorie
        $stmt = $pdo->prepare("INSERT INTO categories (nom) VALUES (?)");
        $stmt->execute([trim($nom)]);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Erreur création catégorie: " . $e->getMessage());
        return false;
    }
}

// Traitement de l'ajout manuel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_manual') {
    $id_materiel = trim($_POST['id_materiel'] ?? '');
    $titre = trim($_POST['titre'] ?? '');
    $auteur = trim($_POST['auteur'] ?? '');
    $categorie_id = $_POST['categorie_id'] ?? '';
    $nouvelle_categorie = trim($_POST['nouvelle_categorie'] ?? '');
    
    // Validation
    if (empty($titre)) {
        $message = "❌ Le titre est obligatoire";
        $messageType = 'error';
    } else {
        try {
            // Gérer la catégorie
            $final_categorie_id = null;
            if (!empty($nouvelle_categorie)) {
                $final_categorie_id = addCategory($pdo, $nouvelle_categorie);
                if (!$final_categorie_id) {
                    throw new Exception("Erreur lors de la création de la catégorie");
                }
            } elseif (!empty($categorie_id)) {
                $final_categorie_id = $categorie_id;
            }
            
            // Valeurs par défaut
            $disponibilite = 'Chambre';
            $duree_emprunt = 15;
            $statut = 0;
            $quantite_totale = 1;
            $quantite_disponible = 1;
            $disponible = 1;
            
            // Vérifier si le livre existe déjà par ID matériel
            if (!empty($id_materiel)) {
                $stmt = $pdo->prepare("SELECT id FROM livres WHERE id_materiel = ?");
                $stmt->execute([$id_materiel]);
                $existing = $stmt->fetch();
            } else {
                // Si pas d'ID matériel, vérifier par titre et auteur
                $stmt = $pdo->prepare("SELECT id FROM livres WHERE titre = ? AND auteur = ?");
                $stmt->execute([$titre, $auteur]);
                $existing = $stmt->fetch();
            }
            
            if ($existing) {
                // Mise à jour
                $sql = "UPDATE livres SET 
                        titre = ?, auteur = ?, categorie_id = ?, 
                        disponibilite = ?, duree_emprunt = ?, statut = ?, 
                        quantite_totale = ?, quantite_disponible = ?, disponible = ? 
                        WHERE " . (!empty($id_materiel) ? "id_materiel = ?" : "id = ?");
                
                $params = [$titre, $auteur, $final_categorie_id, $disponibilite, 
                          $duree_emprunt, $statut, $quantite_totale, 
                          $quantite_disponible, $disponible];
                $params[] = !empty($id_materiel) ? $id_materiel : $existing['id'];
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $message = "✅ Livre mis à jour avec succès!";
            } else {
                // Insertion
                $sql = "INSERT INTO livres (id_materiel, titre, auteur, categorie_id, 
                        disponibilite, duree_emprunt, statut, quantite_totale, 
                        quantite_disponible, disponible) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $id_materiel ?: null, 
                    $titre, 
                    $auteur, 
                    $final_categorie_id, 
                    $disponibilite, 
                    $duree_emprunt, 
                    $statut, 
                    $quantite_totale, 
                    $quantite_disponible, 
                    $disponible
                ]);
                $message = "✅ Livre ajouté avec succès!";
            }
            
            $messageType = 'success';
            
        } catch (Exception $e) {
            $message = "❌ Erreur: " . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Traitement de l'upload CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = "❌ Erreur lors de l'upload du fichier";
        $messageType = 'error';
    } else {
        $csvFile = $file['tmp_name'];
        
        // Vérifier le type MIME
        $fileType = mime_content_type($csvFile);
        $allowedTypes = ['text/csv', 'text/plain', 'application/vnd.ms-excel', 'application/csv'];
        
        if (!in_array($fileType, $allowedTypes)) {
            $message = "❌ Le fichier doit être un CSV valide";
            $messageType = 'error';
        } else {
            // Ouvrir le fichier CSV
            $handle = fopen($csvFile, 'r');
            if (!$handle) {
                $message = "❌ Impossible d'ouvrir le fichier CSV";
                $messageType = 'error';
            } else {
                // Lire l'en-tête
                $header = fgetcsv($handle, 0, ';');
                
                if (!$header) {
                    $message = "❌ Impossible de lire l'en-tête du fichier CSV";
                    $messageType = 'error';
                    fclose($handle);
                } else {
                    try {
                        $pdo->beginTransaction();
                        
                        $lineNumber = 1;
                        
                        while (($data = fgetcsv($handle, 0, ';')) !== false) {
                            $lineNumber++;
                            
                            // Ignorer les lignes vides
                            if (count($data) <= 1 || empty(trim(implode('', $data)))) {
                                $skipped++;
                                continue;
                            }
                            
                            // S'assurer que le tableau a le bon nombre d'éléments
                            $data = array_pad($data, count($header), '');
                            
                            // Nettoyer les données
                            $data = array_map('trim', $data);
                            
                            // Trouver les index des colonnes (insensible à la casse)
                            $header_lower = array_map('strtolower', $header);
                            
                            $id_index = array_search('id_materiel', $header_lower);
                            $titre_index = array_search('designation', $header_lower);
                            $auteur_index = array_search('auteur', $header_lower);
                            $categorie_index = array_search('categorie', $header_lower);
                            
                            // Récupérer les valeurs
                            $id_materiel = ($id_index !== false) ? $data[$id_index] : '';
                            $titre = ($titre_index !== false) ? $data[$titre_index] : '';
                            $auteur = ($auteur_index !== false) ? $data[$auteur_index] : '';
                            $categorie_nom = ($categorie_index !== false) ? $data[$categorie_index] : '';
                            
                            // Validation - titre obligatoire
                            if (empty($titre)) {
                                $skipped++;
                                $error_messages[] = "Ligne $lineNumber ignorée: titre manquant";
                                continue;
                            }
                            
                            // Gérer auteur vide
                            if (empty($auteur)) {
                                $auteur = 'Auteur inconnu';
                            }
                            
                            // GÉRER LA CATÉGORIE
                            $categorie_id = null;
                            if (!empty($categorie_nom)) {
                                $categorie_id = addCategory($pdo, $categorie_nom);
                                if (!$categorie_id) {
                                    $error_messages[] = "Ligne $lineNumber - '$titre': erreur création catégorie '$categorie_nom'";
                                }
                            }
                            
                            // Valeurs par défaut
                            $disponibilite = 'Chambre';
                            $duree_emprunt = 15;
                            $statut = 0;
                            $quantite_totale = 1;
                            $quantite_disponible = 1;
                            $disponible = 1;
                            
                            try {
                                // Vérifier si le livre existe
                                if (!empty($id_materiel)) {
                                    $stmt = $pdo->prepare("SELECT id FROM livres WHERE id_materiel = ?");
                                    $stmt->execute([$id_materiel]);
                                    $existing = $stmt->fetch();
                                } else {
                                    $existing = false;
                                }
                                
                                if ($existing) {
                                    // UPDATE
                                    $sql = "UPDATE livres SET 
                                            titre = ?, auteur = ?, categorie_id = ?, 
                                            disponibilite = ?, duree_emprunt = ?, statut = ?, 
                                            quantite_totale = ?, quantite_disponible = ?, disponible = ? 
                                            WHERE id_materiel = ?";
                                    
                                    $stmt = $pdo->prepare($sql);
                                    $stmt->execute([
                                        $titre, $auteur, $categorie_id, $disponibilite, 
                                        $duree_emprunt, $statut, $quantite_totale, 
                                        $quantite_disponible, $disponible, $id_materiel
                                    ]);
                                    $updated++;
                                } else {
                                    // INSERT
                                    $sql = "INSERT INTO livres 
                                            (id_materiel, titre, auteur, categorie_id, 
                                             disponibilite, duree_emprunt, statut, 
                                             quantite_totale, quantite_disponible, disponible) 
                                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                                    
                                    $stmt = $pdo->prepare($sql);
                                    $stmt->execute([
                                        $id_materiel ?: null, 
                                        $titre, 
                                        $auteur, 
                                        $categorie_id, 
                                        $disponibilite, 
                                        $duree_emprunt, 
                                        $statut, 
                                        $quantite_totale, 
                                        $quantite_disponible, 
                                        $disponible
                                    ]);
                                    $imported++;
                                }
                                
                            } catch (PDOException $e) {
                                $errors++;
                                $error_messages[] = "Ligne $lineNumber - '$titre': " . $e->getMessage();
                            }
                        }
                        
                        $pdo->commit();
                        
                        if ($errors > 0) {
                            $message = "⚠️ Importation terminée avec des erreurs ! 📥 $imported nouveaux, 🔄 $updated mis à jour, ⏭️ $skipped ignorés, ❌ $errors erreurs";
                            $messageType = 'warning';
                        } else {
                            $message = "✅ Importation réussie ! 📥 $imported nouveaux livres, 🔄 $updated mis à jour, ⏭️ $skipped ignorés";
                            $messageType = 'success';
                        }
                        
                    } catch (PDOException $e) {
                        $pdo->rollBack();
                        $message = "❌ Erreur transaction: " . $e->getMessage();
                        $messageType = 'error';
                    }
                }
                
                fclose($handle);
            }
        }
    }
}

// Récupérer les catégories pour le formulaire
$categories = getCategories($pdo);

// Statistiques
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM livres");
    $total_livres = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT auteur) FROM livres WHERE auteur IS NOT NULL");
    $total_auteurs = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM categories");
    $total_categories = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $total_livres = $total_auteurs = $total_categories = 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📤 Importer des livres - Bibliothèque</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            padding: 20px;
        }
        .container {
            max-width: 1100px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        .header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }
        .stats {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .stat-card {
            background: rgba(255,255,255,0.2);
            padding: 15px 20px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
            min-width: 120px;
        }
        .stat-card .number {
            font-size: 24px;
            font-weight: bold;
        }
        .stat-card .label {
            font-size: 12px;
            opacity: 0.9;
        }
        .content {
            padding: 40px;
        }
        .tabs {
            display: flex;
            margin-bottom: 30px;
            border-bottom: 2px solid #e9ecef;
            flex-wrap: wrap;
        }
        .tab {
            padding: 15px 25px;
            cursor: pointer;
            font-weight: 500;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            white-space: nowrap;
        }
        .tab.active {
            border-bottom-color: #667eea;
            color: #667eea;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .upload-zone {
            border: 3px dashed #667eea;
            border-radius: 15px;
            padding: 60px 40px;
            text-align: center;
            background: #f8f9fa;
            margin: 30px 0;
            transition: all 0.3s;
        }
        .upload-zone:hover {
            background: #e9ecef;
            border-color: #764ba2;
        }
        .upload-zone.dragover {
            background: #e3f2fd;
            border-color: #2196f3;
        }
        .upload-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        .file-input {
            display: none;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #495057;
        }
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .form-row {
            display: flex;
            gap: 20px;
        }
        .form-row .form-group {
            flex: 1;
        }
        .btn {
            display: inline-block;
            padding: 14px 28px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            text-decoration: none;
            text-align: center;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .message {
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            font-weight: 500;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .message.warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        .info-box {
            background: #e3f2fd;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 5px solid #2196f3;
        }
        .info-box h3 {
            margin-bottom: 15px;
            color: #1976d2;
        }
        .info-box ul {
            margin-left: 20px;
        }
        .info-box li {
            margin: 8px 0;
        }
        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        .error-list {
            max-height: 300px;
            overflow-y: auto;
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            border: 1px solid #e9ecef;
        }
        .error-item {
            padding: 8px;
            margin: 5px 0;
            background: #fff5f5;
            border-left: 3px solid #dc3545;
            border-radius: 4px;
            font-size: 13px;
            font-family: monospace;
        }
        .manual-form {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 15px;
            margin: 20px 0;
        }
        .manual-form h3 {
            margin-bottom: 20px;
            color: #495057;
        }
        .category-toggle {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        .toggle-btn {
            padding: 10px 20px;
            border: 2px solid #e9ecef;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .toggle-btn.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        .nav-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        .nav-btn {
            flex: 1;
            text-align: center;
            padding: 15px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            min-width: 200px;
        }
        .nav-btn.primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .nav-btn.secondary {
            background: #6c757d;
            color: white;
        }
        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
            }
            .stats {
                flex-direction: column;
                align-items: center;
            }
            .stat-card {
                width: 100%;
                max-width: 200px;
            }
            .tabs {
                flex-direction: column;
            }
            .tab {
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📚 Gestion des livres</h1>
            <p>Ajoutez ou importez des livres dans votre bibliothèque</p>
            <div class="stats">
                <div class="stat-card">
                    <div class="number"><?= $total_livres ?></div>
                    <div class="label">Livres en base</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?= $total_auteurs ?></div>
                    <div class="label">Auteurs différents</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?= $total_categories ?></div>
                    <div class="label">Catégories</div>
                </div>
            </div>
        </div>

        <div class="content">
            <?php if ($message): ?>
                <div class="message <?= $messageType ?>">
                    <?= $message ?>
                    <?php if (!empty($error_messages)): ?>
                        <div class="error-list">
                            <strong>Détails des erreurs (<?= min(20, count($error_messages)) ?> sur <?= count($error_messages) ?>) :</strong>
                            <?php foreach (array_slice($error_messages, 0, 20) as $error): ?>
                                <div class="error-item"><?= htmlspecialchars($error) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="tabs">
                <div class="tab active" data-tab="manual">➕ Ajout manuel</div>
                <div class="tab" data-tab="import">📤 Import CSV</div>
                <div class="tab" data-tab="categories">📂 Gérer les catégories</div>
            </div>

            <!-- Onglet Ajout manuel -->
            <div class="tab-content active" id="manual-tab">
                <div class="manual-form">
                    <h3>➕ Ajouter un livre manuellement</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_manual">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="id_materiel">ID du livre (optionnel)</label>
                                <input type="text" id="id_materiel" name="id_materiel" class="form-control" 
                                       placeholder="Ex: LIV-001 (laisser vide si pas d'ID)">
                            </div>
                            <div class="form-group">
                                <label for="titre">Titre du livre *</label>
                                <input type="text" id="titre" name="titre" class="form-control" required 
                                       placeholder="Titre du livre">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="auteur">Auteur *</label>
                                <input type="text" id="auteur" name="auteur" class="form-control" required 
                                       placeholder="Nom de l'auteur">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Catégorie</label>
                            <div class="category-toggle">
                                <div class="toggle-btn active" data-type="existing">Sélectionner une catégorie</div>
                                <div class="toggle-btn" data-type="new">Créer une nouvelle catégorie</div>
                            </div>
                            
                            <div id="existing-category">
                                <select name="categorie_id" class="form-control">
                                    <option value="">-- Sélectionnez une catégorie --</option>
                                    <?php foreach ($categories as $categorie): ?>
                                        <option value="<?= $categorie['id'] ?>"><?= htmlspecialchars($categorie['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div id="new-category" style="display: none;">
                                <input type="text" name="nouvelle_categorie" class="form-control" 
                                       placeholder="Nom de la nouvelle catégorie">
                                <small style="color: #6c757d; margin-top: 5px; display: block;">
                                    Cette catégorie sera créée automatiquement
                                </small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="info-box">
                                <strong>ℹ️ Information:</strong> 
                                <ul>
                                    <li>Le délai d'emprunt est fixé à <strong>15 jours</strong></li>
                                    <li>Si vous ne renseignez pas d'ID, le livre sera identifié par son titre et auteur</li>
                                    <li>Les champs marqués d'un * sont obligatoires</li>
                                </ul>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%; font-size: 18px; padding: 18px;">
                            ➕ Ajouter le livre
                        </button>
                    </form>
                </div>
            </div>

            <!-- Onglet Import CSV -->
            <div class="tab-content" id="import-tab">
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <div class="upload-zone" id="dropZone">
                        <div class="upload-icon">📁</div>
                        <h3>Déposez votre fichier CSV ici</h3>
                        <p style="margin: 15px 0; color: #6c757d;">ou</p>
                        <label for="csv_file" class="btn btn-primary">
                            📂 Choisir un fichier
                        </label>
                        <input type="file" name="csv_file" id="csv_file" class="file-input" accept=".csv" required>
                        <p style="margin-top: 15px; font-size: 14px; color: #6c757d;">
                            <span id="fileName">Aucun fichier sélectionné</span>
                        </p>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; font-size: 18px; padding: 18px;">
                        ⬆️ Importer le fichier CSV
                    </button>
                </form>

                <div class="info-box">
                    <h3>📋 Format du fichier CSV requis</h3>
                    <ul>
                        <li><strong>Séparateur :</strong> point-virgule (;)</li>
                        <li><strong>Encodage :</strong> UTF-8</li>
                        <li><strong>Colonnes obligatoires :</strong> designation (titre)</li>
                        <li><strong>Colonnes recommandées :</strong> auteur, categorie</li>
                        <li><strong>Colonnes optionnelles :</strong> id_materiel</li>
                        <li><strong>Gestion automatique :</strong>
                            <ul>
                                <li>Les catégories sont créées automatiquement si elles n'existent pas</li>
                                <li>Délai d'emprunt : <strong>15 jours</strong> par défaut</li>
                                <li>Les livres existants sont mis à jour</li>
                            </ul>
                        </li>
                    </ul>
                </div>

                <div class="info-box" style="background: #fff3cd; border-left-color: #ffc107;">
                    <h3>💡 Exemple de fichier CSV</h3>
                    <pre style="background: white; padding: 15px; border-radius: 5px; margin-top: 10px;">
designation;auteur;categorie;id_materiel
Le Petit Prince;Antoine de Saint-Exupéry;Littérature;LIV-001
1984;George Orwell;Science-Fiction;LIV-002
Harry Potter à l'école des sorciers;J.K. Rowling;Fantasy;LIV-003</pre>
                </div>
            </div>

            <!-- Onglet Catégories -->
            <div class="tab-content" id="categories-tab">
                <div class="manual-form">
                    <h3>📂 Gestion des catégories</h3>
                    <p style="margin-bottom: 20px; color: #6c757d;">
                        Gérez les catégories de votre bibliothèque. Les catégories créées ici seront disponibles pour l'ajout manuel et l'import CSV.
                    </p>
                    
                    <div class="button-group">
                        <a href="categories.php" class="nav-btn primary">
                            📂 Ouvrir le gestionnaire de catégories
                        </a>
                    </div>
                    
                    <div class="info-box">
                        <h4>📊 Catégories existantes (<?= count($categories) ?>)</h4>
                        <?php if (count($categories) > 0): ?>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; margin-top: 15px;">
                                <?php foreach ($categories as $categorie): ?>
                                    <div style="background: white; padding: 10px; border-radius: 8px; border: 1px solid #e9ecef; text-align: center;">
                                        <strong><?= htmlspecialchars($categorie['nom']) ?></strong>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: #6c757d; margin-top: 10px;">Aucune catégorie créée pour le moment.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="nav-buttons">
                <a href="../public/livres.php" class="nav-btn secondary">
                    📚 Voir tous les livres
                </a>
                <a href="../index.php" class="nav-btn secondary">
                    🏠 Retour à l'accueil
                </a>
            </div>
        </div>
    </div>

    <script>
        // Gestion des onglets
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', () => {
                // Désactiver tous les onglets
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                // Activer l'onglet cliqué
                tab.classList.add('active');
                document.getElementById(tab.dataset.tab + '-tab').classList.add('active');
            });
        });

        // Gestion du drag & drop
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('csv_file');
        const fileName = document.getElementById('fileName');

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => {
                dropZone.classList.add('dragover');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => {
                dropZone.classList.remove('dragover');
            });
        });

        dropZone.addEventListener('drop', (e) => {
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                updateFileName();
            }
        });

        fileInput.addEventListener('change', updateFileName);

        function updateFileName() {
            if (fileInput.files.length > 0) {
                fileName.textContent = '📄 ' + fileInput.files[0].name;
                fileName.style.color = '#28a745';
                fileName.style.fontWeight = '600';
            }
        }

        // Gestion du toggle catégorie
        document.querySelectorAll('.toggle-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.toggle-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                if (btn.dataset.type === 'existing') {
                    document.getElementById('existing-category').style.display = 'block';
                    document.getElementById('new-category').style.display = 'none';
                } else {
                    document.getElementById('existing-category').style.display = 'none';
                    document.getElementById('new-category').style.display = 'block';
                }
            });
        });

        // Validation du formulaire d'upload
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            const file = document.getElementById('csv_file').files[0];
            if (!file) {
                e.preventDefault();
                alert('❌ Veuillez sélectionner un fichier CSV');
                return false;
            }
            
            const extension = file.name.split('.').pop().toLowerCase();
            if (extension !== 'csv') {
                e.preventDefault();
                alert('❌ Veuillez sélectionner un fichier CSV valide');
                return false;
            }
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