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

// Traitement du paiement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payer_abonnement'])) {
    $operateur = $_POST['operateur'] ?? '';
    $numero_transaction = $_POST['numero_transaction'] ?? '';
    $montant = $_POST['montant'] ?? '';
    
    if (empty($operateur) || empty($numero_transaction) || empty($montant)) {
        $messageType = 'error';
        $message = '❌ Veuillez remplir tous les champs';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Enregistrer l'abonnement
            $mois_actuel = date('n');
            $annee_actuelle = date('Y');
            
            $stmt = $pdo->prepare("
                INSERT INTO abonnements (utilisateur_id, mois, annee, montant, statut, date_paiement)
                VALUES (?, ?, ?, ?, 'actif', NOW())
                ON DUPLICATE KEY UPDATE 
                    montant = VALUES(montant),
                    statut = VALUES(statut),
                    date_paiement = NOW()
            ");
            
            $stmt->execute([$user_id, $mois_actuel, $annee_actuelle, $montant]);
            
            // Enregistrer la transaction
            $stmt_transaction = $pdo->prepare("
                INSERT INTO transactions_paiement 
                (utilisateur_id, operateur, numero_transaction, montant, statut)
                VALUES (?, ?, ?, ?, 'success')
            ");
            $stmt_transaction->execute([$user_id, $operateur, $numero_transaction, $montant]);
            
            $pdo->commit();
            
            $messageType = 'success';
            $message = '✅ Paiement enregistré avec succès ! L\'étudiant peut maintenant emprunter des livres.';
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $messageType = 'error';
            $message = '❌ Erreur: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💳 Paiement Abonnement - Bibliothèque</title>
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
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .operateurs-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 10px;
        }
        
        .operateur-btn {
            padding: 15px 10px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            font-weight: 600;
        }
        
        .operateur-btn:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }
        
        .operateur-btn.selected {
            border-color: #667eea;
            background: #667eea;
            color: white;
        }
        
        .operateur-logo {
            font-size: 1.5rem;
            margin-bottom: 5px;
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
        
        .montant-fixe {
            background: #f0fdf4;
            border: 2px solid #10b981;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .montant-fixe .label {
            font-size: 0.9rem;
            color: #065f46;
            margin-bottom: 5px;
        }
        
        .montant-fixe .valeur {
            font-size: 1.5rem;
            font-weight: 700;
            color: #065f46;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>💳 Paiement d'Abonnement</h1>
            <p>Enregistrement du paiement par mobile money</p>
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

            <!-- Montant fixe selon l'âge -->
            <div class="montant-fixe">
                <div class="label">Montant de l'abonnement mensuel</div>
                <div class="valeur">
                    <?php
                    $montant = 0;
                    switch ($student_info['age']) {
                        case '6-12 ans': $montant = 3000; break;
                        case '13-17 ans': $montant = 6000; break;
                        case '18 ans +': $montant = 10000; break;
                        default: $montant = 0;
                    }
                    echo number_format($montant, 0, ',', ' ') . ' Ar';
                    ?>
                </div>
            </div>

            <form method="POST" action="" id="paiementForm">
                <input type="hidden" name="montant" value="<?php echo $montant; ?>">
                
                <!-- Sélection de l'opérateur -->
                <div class="form-group">
                    <label>📱 Opérateur de paiement</label>
                    <div class="operateurs-grid">
                        <div class="operateur-btn" data-operateur="Airtel Money">
                            <div class="operateur-logo">🔴</div>
                            <div>Airtel</div>
                        </div>
                        <div class="operateur-btn" data-operateur="Orange Money">
                            <div class="operateur-logo">🟠</div>
                            <div>Orange</div>
                        </div>
                        <div class="operateur-btn" data-operateur="MVola">
                            <div class="operateur-logo">🔵</div>
                            <div>MVola</div>
                        </div>
                    </div>
                    <input type="hidden" name="operateur" id="operateur" required>
                </div>

                <!-- Numéro de transaction -->
                <div class="form-group">
                    <label for="numero_transaction">🔢 Numéro de transaction</label>
                    <input 
                        type="text" 
                        id="numero_transaction" 
                        name="numero_transaction" 
                        placeholder="Ex: TX123456789"
                        required
                    >
                    <small style="color: #6b7280; font-size: 0.85rem;">
                        💡 Le numéro de transaction reçu par SMS
                    </small>
                </div>

                <button type="submit" name="payer_abonnement" class="btn-primary">
                    ✅ Enregistrer le Paiement
                </button>

                <a href="javascript:history.back()" class="btn-secondary">
                    ↩️ Retour au formulaire d'emprunt
                </a>
            </form>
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
        // Gestion de la sélection des opérateurs
        document.querySelectorAll('.operateur-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Retirer la sélection précédente
                document.querySelectorAll('.operateur-btn').forEach(b => {
                    b.classList.remove('selected');
                });
                
                // Ajouter la sélection
                this.classList.add('selected');
                document.getElementById('operateur').value = this.getAttribute('data-operateur');
            });
        });

        // Validation du formulaire
        document.getElementById('paiementForm').addEventListener('submit', function(e) {
            const operateur = document.getElementById('operateur').value;
            const numero = document.getElementById('numero_transaction').value;
            
            if (!operateur) {
                e.preventDefault();
                alert('⚠️ Veuillez sélectionner un opérateur');
                return;
            }
            
            if (!numero) {
                e.preventDefault();
                alert('⚠️ Veuillez entrer le numéro de transaction');
                return;
            }
        });
    </script>
</body>
</html>