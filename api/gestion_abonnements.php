<?php
require_once '../config/database.php';
session_start();

$message = '';
$messageType = '';

// Traitement du paiement d'abonnement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'payer_abonnement') {
    $utilisateur_id = $_POST['utilisateur_id'] ?? '';
    $montant = $_POST['montant'] ?? 0;
    
    if (!empty($utilisateur_id) && $montant > 0) {
        try {
            $mois_actuel = date('n');
            $annee_actuelle = date('Y');
            
            // Vérifier si l'abonnement existe déjà
            $stmt = $pdo->prepare("
                SELECT id FROM abonnements 
                WHERE utilisateur_id = ? AND mois = ? AND annee = ?
            ");
            $stmt->execute([$utilisateur_id, $mois_actuel, $annee_actuelle]);
            
            if ($stmt->fetch()) {
                $messageType = 'warning';
                $message = '⚠️ L\'abonnement pour ce mois est déjà payé.';
            } else {
                // Insérer le nouvel abonnement
                $stmt = $pdo->prepare("
                    INSERT INTO abonnements (utilisateur_id, mois, annee, montant, statut, date_paiement)
                    VALUES (?, ?, ?, ?, 'actif', NOW())
                ");
                $stmt->execute([$utilisateur_id, $mois_actuel, $annee_actuelle, $montant]);
                
                $messageType = 'success';
                $message = '✅ Abonnement enregistré avec succès pour ' . number_format($montant, 0, ',', ' ') . ' Ar';
            }
        } catch (PDOException $e) {
            $messageType = 'error';
            $message = '❌ Erreur : ' . $e->getMessage();
            error_log("Erreur paiement abonnement: " . $e->getMessage());
        }
    } else {
        $messageType = 'error';
        $message = '❌ Données invalides';
    }
}

// Récupérer les élèves externes (avec âge renseigné) ET les internes pour comparaison
$stmt = $pdo->query("
    SELECT u.*, 
           a.id as abonnement_id,
           a.montant as montant_paye,
           a.date_paiement,
           CASE 
               WHEN u.age IS NULL OR u.age = '' THEN 'interne'
               ELSE 'externe'
           END as type_eleve
    FROM utilisateurs u
    LEFT JOIN abonnements a ON u.id = a.utilisateur_id 
        AND a.mois = MONTH(CURDATE()) 
        AND a.annee = YEAR(CURDATE())
        AND a.statut = 'actif'
    ORDER BY 
        CASE 
            WHEN u.age IS NULL OR u.age = '' THEN 0
            ELSE 1
        END,
        u.nom, u.prenom
");
$tous_eleves = $stmt->fetchAll();

// Séparer internes et externes
$eleves_internes = array_filter($tous_eleves, function($e) { return $e['type_eleve'] === 'interne'; });
$eleves_externes = array_filter($tous_eleves, function($e) { return $e['type_eleve'] === 'externe'; });
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💳 Gestion des Abonnements</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon-32x32.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 1400px; margin: 0 auto; }
        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .header h1 { color: #667eea; font-size: 2.5rem; margin-bottom: 10px; }
        .header p { color: #6b7280; font-size: 1.1rem; }
        
        .tarifs-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .tarifs-card h2 { color: #667eea; margin-bottom: 20px; }
        .tarifs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .tarif-box {
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 2px solid #667eea;
        }
        .tarif-age { font-weight: 600; color: #374151; margin-bottom: 10px; }
        .tarif-montant { font-size: 1.8rem; font-weight: 700; color: #667eea; }
        
        .info-box {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 2px solid #1e40af;
            margin-top: 20px;
        }
        .info-box strong { color: #1e40af; }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }
        .table-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            font-size: 1.3rem;
            font-weight: 600;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #e5e7eb; }
        th { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-weight: 600; }
        tr:hover { background: #f9fafb; }
        
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        .badge-paye { background: #d1fae5; color: #065f46; }
        .badge-impaye { background: #fee2e2; color: #991b1b; }
        .badge-interne { background: #dbeafe; color: #1e40af; }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; }
        .btn-secondary { background: #6b7280; color: white; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        
        .nav-buttons { display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
        }
        .modal-close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .stat-number { font-size: 2rem; font-weight: 700; color: #667eea; }
        .stat-label { color: #6b7280; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>💳 Gestion des Abonnements</h1>
            <p>Système d'abonnement mensuel pour les élèves externes - <?php echo strftime('%B %Y'); ?></p>
        </div>

        <div class="nav-buttons">
            <a href="../public/index.php" class="btn btn-primary">📝 Nouvel Emprunt</a>
            <a href="manage_badges.php" class="btn btn-secondary">🎓 Gestion des Badges</a>
            <a href="../index.php" class="btn btn-secondary">🏠 Accueil</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat-box">
                <div class="stat-number"><?php echo count($eleves_internes); ?></div>
                <div class="stat-label">🎓 Élèves Internes<br>(Accès gratuit)</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo count($eleves_externes); ?></div>
                <div class="stat-label">💳 Élèves Externes<br>(Abonnement requis)</div>
            </div>
            <div class="stat-box">
                <div class="stat-number">
                    <?php echo count(array_filter($eleves_externes, function($e) { return !empty($e['abonnement_id']); })); ?>
                </div>
                <div class="stat-label">✅ Abonnements Payés</div>
            </div>
            <div class="stat-box">
                <div class="stat-number">
                    <?php echo count(array_filter($eleves_externes, function($e) { return empty($e['abonnement_id']); })); ?>
                </div>
                <div class="stat-label">❌ Abonnements Impayés</div>
            </div>
        </div>

        <div class="tarifs-card">
            <h2>📋 Tarifs Mensuels</h2>
            <div class="tarifs-grid">
                <div class="tarif-box">
                    <div class="tarif-age">6-12 ans</div>
                    <div class="tarif-montant">3 000 Ar</div>
                </div>
                <div class="tarif-box">
                    <div class="tarif-age">13-17 ans</div>
                    <div class="tarif-montant">6 000 Ar</div>
                </div>
                <div class="tarif-box">
                    <div class="tarif-age">18 ans +</div>
                    <div class="tarif-montant">10 000 Ar</div>
                </div>
            </div>
            <div class="info-box">
                <strong>ℹ️ Important :</strong> Les élèves internes (sans tranche d'âge) ont un accès gratuit permanent
            </div>
        </div>

        <?php if (count($eleves_internes) > 0): ?>
        <div class="table-container">
            <div class="table-header">🎓 Élèves INTERNES (<?php echo count($eleves_internes); ?>) - Accès Gratuit</div>
            <table>
                <thead>
                    <tr>
                        <th>Matricule</th>
                        <th>Nom</th>
                        <th>Contact</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($eleves_internes as $eleve): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($eleve['matricule']); ?></td>
                            <td><?php echo htmlspecialchars($eleve['prenom'] . ' ' . $eleve['nom']); ?></td>
                            <td><?php echo htmlspecialchars($eleve['contact'] ?? '-'); ?></td>
                            <td>
                                <span class="badge badge-interne">🎓 INTERNE - Gratuit</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <div class="table-container">
            <div class="table-header">💳 Élèves EXTERNES (<?php echo count($eleves_externes); ?>) - Abonnement Mensuel</div>
            <table>
                <thead>
                    <tr>
                        <th>Matricule</th>
                        <th>Nom</th>
                        <th>Tranche d'âge</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($eleves_externes) === 0): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px; color: #6b7280;">
                                Aucun élève externe enregistré
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($eleves_externes as $eleve): ?>
                            <?php
                            $montant = 0;
                            switch ($eleve['age']) {
                                case '6-12 ans': $montant = 3000; break;
                                case '13-17 ans': $montant = 6000; break;
                                case '18 ans +': $montant = 10000; break;
                            }
                            $est_paye = !empty($eleve['abonnement_id']);
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($eleve['matricule']); ?></td>
                                <td><?php echo htmlspecialchars($eleve['prenom'] . ' ' . $eleve['nom']); ?></td>
                                <td><?php echo htmlspecialchars($eleve['age']); ?></td>
                                <td><strong><?php echo number_format($montant, 0, ',', ' '); ?> Ar</strong></td>
                                <td>
                                    <?php if ($est_paye): ?>
                                        <span class="badge badge-paye">
                                            ✅ PAYÉ - <?php echo date('d/m/Y', strtotime($eleve['date_paiement'])); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-impaye">❌ IMPAYÉ</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!$est_paye): ?>
                                        <button onclick="payerAbonnement(<?php echo $eleve['id']; ?>, '<?php echo htmlspecialchars($eleve['prenom'] . ' ' . $eleve['nom']); ?>', <?php echo $montant; ?>)" 
                                                class="btn btn-success">
                                            💰 Payer
                                        </button>
                                    <?php else: ?>
                                        <span style="color: #059669; font-weight: 600;">✓ À jour</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal de paiement -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal()">&times;</span>
            <h2 style="color: #667eea; margin-bottom: 20px;">💳 Confirmer le Paiement</h2>
            <form method="POST">
                <input type="hidden" name="action" value="payer_abonnement">
                <input type="hidden" name="utilisateur_id" id="modal_user_id">
                <input type="hidden" name="montant" id="modal_montant">
                
                <p style="margin-bottom: 15px;">
                    <strong>Étudiant:</strong> <span id="modal_nom"></span>
                </p>
                <p style="margin-bottom: 15px;">
                    <strong>Montant:</strong> <span id="modal_montant_display"></span>
                </p>
                <p style="margin-bottom: 20px;">
                    <strong>Période:</strong> <?php echo strftime('%B %Y'); ?>
                </p>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-success">✅ Confirmer</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">❌ Annuler</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function payerAbonnement(userId, nom, montant) {
            document.getElementById('modal_user_id').value = userId;
            document.getElementById('modal_montant').value = montant;
            document.getElementById('modal_nom').textContent = nom;
            document.getElementById('modal_montant_display').textContent = montant.toLocaleString() + ' Ar';
            document.getElementById('paymentModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('paymentModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>