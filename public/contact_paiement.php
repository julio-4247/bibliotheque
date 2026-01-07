<?php
require_once __DIR__ . '/../config/database.php';
session_start();

$user_id = $_GET['user_id'] ?? '';
$message = '';
$messageType = '';
$student_info = null;

// Récupérer les informations de l'étudiant
if (!empty($user_id)) {
    $stmt = $pdo->prepare("
        SELECT id, matricule, nom, prenom, age, contact 
        FROM utilisateurs 
        WHERE id = ?
    ");
    $stmt->execute([$user_id]);
    $student_info = $stmt->fetch();
}

if (!$student_info) {
    $messageType = 'error';
    $message = '❌ Étudiant non trouvé';
}

// Déterminer le montant selon l'âge
$montant = 0;
if ($student_info) {
    switch ($student_info['age']) {
        case '6-12 ans': $montant = 3000; break;
        case '13-17 ans': $montant = 6000; break;
        case '18 ans +': $montant = 10000; break;
        default: $montant = 0;
    }
}

// Informations de contact du bibliothécaire
$bibliothecaire_contact = "+261 34 12 345 67"; // À modifier avec le vrai numéro
$bibliothecaire_nom = "M. Rakoto";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📞 Contact Paiement - Bibliothèque</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon-32x32.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .container {
            max-width: 500px;
            width: 100%;
        }
        
        .header {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 20px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            color: #667eea;
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #6b7280;
            font-size: 1rem;
        }
        
        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .student-info {
            background: #f8fafc;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            border-left: 4px solid #667eea;
        }
        
        .student-info h3 {
            color: #374151;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
        }
        
        .info-label {
            font-size: 0.85rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .info-value {
            font-weight: 600;
            color: #374151;
        }
        
        .contact-section {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border: 2px solid #10b981;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            text-align: center;
        }
        
        .contact-section h3 {
            color: #065f46;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .contact-number {
            background: white;
            border: 2px solid #10b981;
            border-radius: 10px;
            padding: 15px;
            margin: 15px 0;
            font-size: 1.3rem;
            font-weight: 700;
            color: #065f46;
            text-decoration: none;
            display: block;
            transition: all 0.3s;
        }
        
        .contact-number:hover {
            background: #10b981;
            color: white;
            transform: translateY(-2px);
        }
        
        .instructions {
            background: #fffbeb;
            border: 2px solid #f59e0b;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .instructions h4 {
            color: #92400e;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .instructions ol {
            padding-left: 20px;
            color: #92400e;
        }
        
        .instructions li {
            margin-bottom: 8px;
        }
        
        .montant-fixe {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 2px solid #f59e0b;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .montant-fixe .label {
            font-size: 0.9rem;
            color: #92400e;
            margin-bottom: 5px;
        }
        
        .montant-fixe .valeur {
            font-size: 1.8rem;
            font-weight: 700;
            color: #92400e;
        }
        
        .btn-primary {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4);
        }
        
        .btn-secondary {
            width: 100%;
            padding: 12px;
            background: #6b7280;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        
        .btn-secondary:hover {
            background: #374151;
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
        
        .warning-note {
            background: #fef2f2;
            border: 2px solid #ef4444;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            margin-top: 20px;
        }
        
        .warning-note p {
            color: #991b1b;
            font-weight: 600;
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📞 Contact Paiement</h1>
            <p>Contacter le bibliothécaire pour procéder au paiement</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($student_info): ?>
        <div class="form-card">
            <!-- Informations de l'étudiant -->
            <div class="student-info">
                <h3>👤 Informations de l'étudiant</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Matricule</span>
                        <span class="info-value"><?php echo htmlspecialchars($student_info['matricule']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Nom complet</span>
                        <span class="info-value"><?php echo htmlspecialchars($student_info['prenom'] . ' ' . $student_info['nom']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Type</span>
                        <span class="info-value">Externe (<?php echo htmlspecialchars($student_info['age']); ?>)</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Contact</span>
                        <span class="info-value"><?php echo htmlspecialchars($student_info['contact'] ?? 'Non renseigné'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Montant à payer -->
            <div class="montant-fixe">
                <div class="label">Montant de l'abonnement mensuel</div>
                <div class="valeur">
                    <?php echo number_format($montant, 0, ',', ' ') . ' Ar'; ?>
                </div>
            </div>

            <!-- Instructions -->
            <div class="instructions">
                <h4>📋 Instructions de paiement</h4>
                <ol>
                    <li>Contactez le bibliothécaire au numéro ci-dessous</li>
                    <li>Indiquez votre matricule : <strong><?php echo htmlspecialchars($student_info['matricule']); ?></strong></li>
                    <li>Effectuez le paiement par mobile money</li>
                    <li>Le bibliothécaire activera votre abonnement</li>
                    <li>Retournez sur le formulaire d'emprunt</li>
                </ol>
            </div>

            <!-- Contact du bibliothécaire -->
            <div class="contact-section">
                <h3>📞 Contact du Bibliothécaire</h3>
                <p style="color: #065f46; margin-bottom: 15px;">Contactez <?php echo $bibliothecaire_nom; ?> pour procéder au paiement :</p>
                
                <a href="tel:<?php echo $bibliothecaire_contact; ?>" class="contact-number">
                    📱 <?php echo $bibliothecaire_contact; ?>
                </a>
                
                <p style="color: #065f46; font-size: 0.9rem;">
                    Disponible du lundi au vendredi, 8h-17h
                </p>
            </div>

            <!-- Note importante -->
            <div class="warning-note">
                <p>⚠️ L'abonnement sera activé uniquement après confirmation du paiement par le bibliothécaire</p>
            </div>

            <a href="javascript:history.back()" class="btn-secondary">
                ↩️ Retour au formulaire d'emprunt
            </a>

            <button onclick="window.location.reload()" class="btn-primary">
                🔄 J'ai payé - Vérifier l'activation
            </button>
        </div>
        <?php else: ?>
            <div class="form-card">
                <div style="text-align: center; padding: 40px 20px;">
                    <div style="font-size: 3rem; margin-bottom: 20px;">❌</div>
                    <h3 style="color: #374151; margin-bottom: 10px;">Étudiant non trouvé</h3>
                    <p style="color: #6b7280; margin-bottom: 20px;">Impossible de trouver les informations de l'étudiant.</p>
                    <a href="javascript:history.back()" class="btn-secondary">
                        ↩️ Retour
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Vérification automatique si l'abonnement a été activé
        function verifierAbonnement() {
            // Cette fonction pourrait faire un appel AJAX pour vérifier le statut
            console.log("Vérification de l'abonnement...");
        }

        // Vérifier toutes les 30 secondes si la page est active
        setInterval(verifierAbonnement, 30000);
    </script>
</body>
</html>