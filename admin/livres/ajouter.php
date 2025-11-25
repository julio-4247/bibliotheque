<?php
/**
 * Interface d'administration - Ajouter un livre
 * Fichier: admin/livres/ajouter.php
 */

session_start();
require_once '../../config/database.php';
require_once '../../classes/Livre.php';

$livreObj = new Livre($pdo);
$message = '';
$error = '';

// Récupérer les catégories
$sqlCategories = "SELECT * FROM categories ORDER BY nom";
$categories = $pdo->query($sqlCategories)->fetchAll();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Gestion de l'upload d'image
        $imageUrl = '';
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../../uploads/livres/';
            
            // Créer le dossier s'il n'existe pas
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Générer un nom unique
            $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $fileName = uniqid('livre_') . '.' . $extension;
            $targetPath = $uploadDir . $fileName;
            
            // Vérifier le type de fichier
            $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            if (in_array($_FILES['image']['type'], $allowedTypes)) {
                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                    $imageUrl = '../../uploads/livres/' . $fileName;
                } else {
                    throw new Exception("Erreur lors de l'upload de l'image");
                }
            } else {
                throw new Exception("Type de fichier non autorisé. Utilisez JPG ou PNG.");
            }
        } elseif (!empty($_POST['image_url_externe'])) {
            $imageUrl = $_POST['image_url_externe'];
        } else {
            throw new Exception("Veuillez fournir une image (upload ou URL)");
        }
        
        // Préparer les données
        $data = [
            'titre' => trim($_POST['titre']),
            'auteur' => trim($_POST['auteur']),
            'description' => trim($_POST['description']),
            'image_url' => $imageUrl,
            'categorie_id' => (int)$_POST['categorie_id'],
            'quantite_totale' => (int)$_POST['quantite_totale'],
            'quantite_disponible' => (int)$_POST['quantite_totale'],
            'isbn' => !empty($_POST['isbn']) ? trim($_POST['isbn']) : null,
            'date_publication' => !empty($_POST['date_publication']) ? $_POST['date_publication'] : null
        ];
        
        // Validation
        if (empty($data['titre']) || empty($data['auteur']) || empty($data['description'])) {
            throw new Exception("Veuillez remplir tous les champs obligatoires");
        }
        
        if ($data['categorie_id'] <= 0) {
            throw new Exception("Veuillez sélectionner une catégorie valide");
        }
        
        // Ajouter le livre
        if ($livreObj->ajouterLivre($data)) {
            $message = "Livre ajouté avec succès !";
            // Réinitialiser le formulaire
            $_POST = [];
        } else {
            $error = "Erreur lors de l'ajout du livre";
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un livre - Administration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .breadcrumb {
            color: #666;
            font-size: 14px;
            margin-bottom: 30px;
        }
        
        .breadcrumb a {
            color: #667eea;
            text-decoration: none;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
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
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        
        label .required {
            color: #dc3545;
        }
        
        input[type="text"],
        input[type="number"],
        input[type="date"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        textarea {
            min-height: 120px;
            resize: vertical;
            font-family: inherit;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .helper-text {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .image-preview {
            max-width: 200px;
            margin-top: 10px;
            border-radius: 8px;
            display: none;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>
            <i class="fas fa-book-medical"></i>
            Ajouter un nouveau livre
        </h1>
        
        <div class="breadcrumb">
            <a href="../../index.php">Accueil</a> / 
            <a href="liste.php">Liste des livres</a> / 
            <span>Ajouter</span>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                <a href="liste.php" style="margin-left: 15px;">Voir la liste</a>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="titre">
                    Titre du livre <span class="required">*</span>
                </label>
                <input type="text" id="titre" name="titre" required 
                       value="<?php echo htmlspecialchars($_POST['titre'] ?? ''); ?>"
                       placeholder="Ex: Le Petit Prince">
            </div>
            
            <div class="form-group">
                <label for="auteur">
                    Auteur <span class="required">*</span>
                </label>
                <input type="text" id="auteur" name="auteur" required 
                       value="<?php echo htmlspecialchars($_POST['auteur'] ?? ''); ?>"
                       placeholder="Ex: Antoine de Saint-Exupéry">
            </div>
            
            <div class="form-group">
                <label for="description">
                    Description <span class="required">*</span>
                </label>
                <textarea id="description" name="description" required placeholder="Décrivez le contenu du livre..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                <div class="helper-text">Décrivez le contenu du livre en quelques phrases</div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="categorie_id">
                        Catégorie <span class="required">*</span>
                    </label>
                    <select id="categorie_id" name="categorie_id" required>
                        <option value="">Sélectionner une catégorie</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"
                                <?php echo (isset($_POST['categorie_id']) && $_POST['categorie_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['nom']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="quantite_totale">
                        Quantité <span class="required">*</span>
                    </label>
                    <input type="number" id="quantite_totale" name="quantite_totale" 
                           min="1" value="<?php echo htmlspecialchars($_POST['quantite_totale'] ?? '1'); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="isbn">ISBN</label>
                    <input type="text" id="isbn" name="isbn" 
                           value="<?php echo htmlspecialchars($_POST['isbn'] ?? ''); ?>"
                           placeholder="978-0-123456-78-9">
                </div>
                
                <div class="form-group">
                    <label for="date_publication">Date de publication</label>
                    <input type="date" id="date_publication" name="date_publication" 
                           value="<?php echo htmlspecialchars($_POST['date_publication'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="image">
                    Image de couverture
                </label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/jpg">
                <div class="helper-text">Format accepté : JPG, PNG (Max 5MB)</div>
                <img id="imagePreview" class="image-preview" src="" alt="Aperçu">
            </div>
            
            <div class="form-group">
                <label for="image_url_externe">Ou URL d'image externe <span class="required">*</span></label>
                <input type="text" id="image_url_externe" name="image_url_externe" 
                       placeholder="Ex: ./images/livre.jpg ou https://example.com/image.jpg"
                       value="<?php echo htmlspecialchars($_POST['image_url_externe'] ?? ''); ?>">
                <div class="helper-text">Si vous n'uploadez pas d'image, utilisez une URL (chemin relatif ou absolu)</div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    Enregistrer le livre
                </button>
                <a href="liste.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i>
                    Annuler
                </a>
            </div>
        </form>
    </div>
    
    <script>
        // Prévisualisation de l'image
        document.getElementById('image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('imagePreview');
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>