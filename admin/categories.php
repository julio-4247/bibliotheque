<?php
require_once '../config/database.php';

$message = '';
$messageType = 'success';

// Ajouter une catégorie
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $password = $_POST['password'] ?? '';
    
    if ($password !== '2025') {
        $message = "❌ Mot de passe incorrect";
        $messageType = 'error';
    } else {
        if ($_POST['action'] === 'add_category') {
            $nom = trim($_POST['nom'] ?? '');
            
            if (!empty($nom)) {
                try {
                    // Vérifier si la catégorie existe déjà
                    $stmt = $pdo->prepare("SELECT id FROM categories WHERE nom = ?");
                    $stmt->execute([$nom]);
                    
                    if ($stmt->fetch()) {
                        $message = "❌ Cette catégorie existe déjà";
                        $messageType = 'error';
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO categories (nom) VALUES (?)");
                        $stmt->execute([$nom]);
                        $message = "✅ Catégorie ajoutée avec succès";
                        $messageType = 'success';
                    }
                } catch (PDOException $e) {
                    $message = "❌ Erreur: " . $e->getMessage();
                    $messageType = 'error';
                }
            } else {
                $message = "❌ Le nom de la catégorie est obligatoire";
                $messageType = 'error';
            }
        }
        // Supprimer une catégorie
        elseif ($_POST['action'] === 'delete_category') {
            $category_id = $_POST['category_id'] ?? '';
            
            try {
                // Vérifier si la catégorie est utilisée
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM livres WHERE categorie_id = ?");
                $stmt->execute([$category_id]);
                $used = $stmt->fetchColumn();
                
                if ($used > 0) {
                    $message = "❌ Impossible de supprimer : cette catégorie contient des livres";
                    $messageType = 'error';
                } else {
                    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                    $stmt->execute([$category_id]);
                    $message = "✅ Catégorie supprimée avec succès";
                    $messageType = 'success';
                }
            } catch (PDOException $e) {
                $message = "❌ Erreur: " . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}

// Récupérer toutes les catégories
try {
    $stmt = $pdo->query("SELECT c.*, COUNT(l.id) as livre_count 
                         FROM categories c 
                         LEFT JOIN livres l ON c.id = l.categorie_id 
                         GROUP BY c.id 
                         ORDER BY c.nom");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📂 Gestion des Catégories</title>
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
            max-width: 1000px;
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
        .content {
            padding: 40px;
        }
        .form-section {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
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
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(220, 53, 69, 0.4);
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
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .category-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            border: 2px solid #e9ecef;
            transition: all 0.3s;
        }
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            border-color: #667eea;
        }
        .category-name {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #2d3748;
        }
        .category-count {
            color: #6c757d;
            margin-bottom: 15px;
        }
        .category-actions {
            display: flex;
            gap: 10px;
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
        .password-input {
            letter-spacing: 4px;
            font-family: monospace;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📂 Gestion des Catégories</h1>
            <p>Créez et gérez les catégories de votre bibliothèque</p>
        </div>

        <div class="content">
            <?php if ($message): ?>
                <div class="message <?= $messageType ?>">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <!-- Formulaire d'ajout de catégorie -->
            <div class="form-section">
                <h3>➕ Ajouter une nouvelle catégorie</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_category">
                    
                    <div class="form-group">
                        <label for="nom">Nom de la catégorie *</label>
                        <input type="text" id="nom" name="nom" class="form-control" 
                               required placeholder="Ex: Roman, Science-Fiction, Histoire...">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Mot de passe administrateur *</label>
                        <input type="password" id="password" name="password" 
                               class="form-control password-input" required 
                               maxlength="4" placeholder="2025" inputmode="numeric">
                        <small style="color: #6c757d; margin-top: 5px; display: block;">
                            Mot de passe requis : 2025
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        ➕ Créer la catégorie
                    </button>
                </form>
            </div>

            <!-- Liste des catégories existantes -->
            <div class="form-section">
                <h3>📊 Catégories existantes (<?= count($categories) ?>)</h3>
                
                <?php if (count($categories) > 0): ?>
                    <div class="categories-grid">
                        <?php foreach ($categories as $categorie): ?>
                            <div class="category-card">
                                <div class="category-name">
                                    <?= htmlspecialchars($categorie['nom']) ?>
                                </div>
                                <div class="category-count">
                                    📚 <?= $categorie['livre_count'] ?> livre(s) dans cette catégorie
                                </div>
                                
                                <div class="category-actions">
                                    <a href="../public/livres.php?categorie=<?= $categorie['id'] ?>" 
                                       class="btn btn-primary" style="flex: 2;">
                                       👀 Voir les livres
                                    </a>
                                    
                                    <?php if ($categorie['livre_count'] == 0): ?>
                                        <form method="POST" style="flex: 1;">
                                            <input type="hidden" name="action" value="delete_category">
                                            <input type="hidden" name="category_id" value="<?= $categorie['id'] ?>">
                                            <input type="hidden" name="password" value="2025">
                                            <button type="submit" class="btn btn-danger" 
                                                    onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette catégorie ?')">
                                                🗑️
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn btn-danger" disabled title="Impossible de supprimer : catégorie utilisée">
                                            🗑️
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #6c757d;">
                        <p>📭 Aucune catégorie créée pour le moment</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="nav-buttons">
                <a href="import_excel.php" class="nav-btn primary">
                    📤 Importer des livres
                </a>
                <a href="../public/livres.php" class="nav-btn secondary">
                    📚 Voir le catalogue
                </a>
                <a href="../index.php" class="nav-btn secondary">
                    🏠 Retour à l'accueil
                </a>
            </div>
        </div>
    </div>

    <script>
        // Validation du mot de passe
        document.getElementById('password').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    </script>
</body>
</html>