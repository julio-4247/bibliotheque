<?php
require_once __DIR__ . '/../config/database.php';
session_start();

$message = '';
$messageType = '';
$livre_prefilled = null;

// Pré-remplissage depuis le catalogue
if (isset($_GET['isbn'])) {
    $isbn_from_catalog = trim($_GET['isbn']);
    
    if (!empty($isbn_from_catalog)) {
        $stmt = $pdo->prepare("SELECT l.*, c.nom as categorie FROM livres l LEFT JOIN categories c ON l.categorie_id = c.id WHERE l.isbn = ?");
        $stmt->execute([$isbn_from_catalog]);
        $livre_from_catalog = $stmt->fetch();
        
        if ($livre_from_catalog) {
            $livre_prefilled = $livre_from_catalog;
            
            if (!isset($_POST['submit'])) {
                $messageType = 'info';
                $message = '📚 Livre "' . htmlspecialchars($livre_from_catalog['titre']) . '" sélectionné.';
            }
        }
    }
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $user_id = trim($_POST['user_id'] ?? '');
    $livre_id = trim($_POST['livre_id'] ?? '');
    $date_emprunt = trim($_POST['date_emprunt'] ?? '');
    $date_retour = trim($_POST['date_retour'] ?? '');
    
    if (empty($user_id) || empty($livre_id) || empty($date_emprunt) || empty($date_retour)) {
        $messageType = 'warning';
        $message = '⚠️ Veuillez remplir tous les champs obligatoires.';
    } else {
        try {
            // VÉRIFICATION : Vérifier d'abord si l'utilisateur existe
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
            $stmt->execute([$user_id]);
            $utilisateur = $stmt->fetch();
            
            if (!$utilisateur) {
                $messageType = 'error';
                $message = '❌ Utilisateur non trouvé. ID: ' . htmlspecialchars($user_id);
            } else {
                // VÉRIFICATION : Si élève EXTERNE, vérifier l'abonnement
                $est_interne = empty($utilisateur['age']) || $utilisateur['age'] === '' || $utilisateur['age'] === null;
                
                if (!$est_interne) {
                    // Élève EXTERNE - vérification abonnement obligatoire
                    $mois_actuel = date('n');
                    $annee_actuelle = date('Y');
                    
                    $stmt = $pdo->prepare("
                        SELECT id, montant FROM abonnements 
                        WHERE utilisateur_id = ? 
                        AND mois = ? 
                        AND annee = ? 
                        AND statut = 'actif'
                    ");
                    $stmt->execute([$user_id, $mois_actuel, $annee_actuelle]);
                    $abonnement = $stmt->fetch();
                    
                    if (!$abonnement) {
                        $montant = 0;
                        switch ($utilisateur['age']) {
                            case '6-12 ans': $montant = 3000; break;
                            case '13-17 ans': $montant = 6000; break;
                            case '18 ans +': $montant = 10000; break;
                            default: $montant = 0;
                        }
                        
                        $messageType = 'error';
                        $message = '❌ EMPRUNT REFUSÉ : Élève EXTERNE détecté<br>'
                                 . '📋 Tranche d\'âge : ' . htmlspecialchars($utilisateur['age']) . '<br>'
                                 . '💰 Abonnement requis : ' . number_format($montant, 0, ',', ' ') . ' Ar/mois<br><br>'
                                 . '<a href="../api/gestion_abonnements.php" style="color: #991b1b; text-decoration: underline; font-weight: bold;">'
                                 . '👉 CLIQUEZ ICI POUR PAYER L\'ABONNEMENT</a>';
                        
                        goto skip_emprunt;
                    }
                }
                
                // Récupérer les infos du livre
                $stmt = $pdo->prepare("
                    SELECT l.*, c.nom as categorie 
                    FROM livres l 
                    LEFT JOIN categories c ON l.categorie_id = c.id 
                    WHERE l.id = ?
                ");
                $stmt->execute([$livre_id]);
                $livre = $stmt->fetch();
                
                if (!$livre) {
                    $messageType = 'error';
                    $message = '❌ Livre non trouvé. ID: ' . htmlspecialchars($livre_id);
                } elseif ($livre['quantite_disponible'] <= 0) {
                    $messageType = 'error';
                    $message = '❌ Ce livre n\'est pas disponible actuellement.';
                } else {
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) FROM emprunts 
                        WHERE utilisateur_id = ? AND livre_id = ? AND statut = 'en_cours'
                    ");
                    $stmt->execute([$user_id, $livre['id']]);
                    $deja_emprunte = $stmt->fetchColumn();
                    
                    if ($deja_emprunte) {
                        $messageType = 'warning';
                        $message = '⚠️ Cet étudiant a déjà emprunté ce livre.';
                    } else {
                        $pdo->beginTransaction();
                        
                        // DÉLAI D'EMPRUNT FIXE DE 15 JOURS
                        $jours_emprunt = 15;
                        $date_retour_calculee = date('Y-m-d', strtotime($date_emprunt . ' + ' . $jours_emprunt . ' days'));
                        $date_retour = $date_retour_calculee;
                        
                        $stmt = $pdo->prepare("
                            INSERT INTO emprunts (livre_id, utilisateur_id, date_emprunt, date_retour_prevue, statut)
                            VALUES (?, ?, ?, ?, 'en_cours')
                        ");
                        $stmt->execute([$livre['id'], $user_id, $date_emprunt, $date_retour]);
                        
                        $new_quantity = $livre['quantite_disponible'] - 1;
                        $stmt = $pdo->prepare("
                            UPDATE livres 
                            SET quantite_disponible = ?, disponible = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $new_quantity,
                            $new_quantity > 0 ? 1 : 0,
                            $livre['id']
                        ]);
                        
                        $pdo->commit();
                        
                        $type_eleve = $est_interne ? 'interne (gratuit)' : 'externe (abonné)';
                        $messageType = 'success';
                        $message = '✅ Emprunt enregistré avec succès pour ' . $utilisateur['prenom'] . ' ' . $utilisateur['nom'] . ' (Élève ' . $type_eleve . ') !';
                        
                        $_POST = [];
                        $livre_prefilled = null;
                    }
                }
            }
            
            skip_emprunt:
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $messageType = 'error';
            $message = '❌ Erreur : ' . $e->getMessage();
            error_log("Erreur emprunt: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📝 Formulaire d'Emprunt - Bibliothèque</title>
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
        }
        .container { max-width: 1200px; margin: 0 auto; }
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
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .alert-info { background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }
        
        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .form-card h2 { color: #667eea; margin-bottom: 25px; }
        
        .form-group { margin-bottom: 20px; }
        .form-group.full-width { grid-column: 1 / -1; }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }
        .required { color: #ef4444; }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .input-hint {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 5px;
        }
        
        .info-card {
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px;
            margin-top: 12px;
            background: #f9fafb;
            display: none;
        }
        .info-card.active { display: block; }
        .info-card.success {
            border-color: #10b981;
            background: #f0fdf4;
        }
        .info-card.warning {
            border-color: #ef4444;
            background: #fef2f2;
        }
        .info-card.error {
            border-color: #ef4444;
            background: #fef2f2;
        }
        
        .info-card h4 {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            color: #111827;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .info-row:last-child { border-bottom: none; }
        .info-label { font-weight: 500; color: #374151; }
        .info-value { font-weight: 600; color: #111827; }
        
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.75em;
            font-weight: 600;
            margin-left: 8px;
        }
        .badge-standard {
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            color: #059669;
            border: 1px solid #059669;
        }
        
        .student-type-indicator {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            margin-left: 10px;
        }
        .type-interne {
            background: #dbeafe;
            color: #1e40af;
        }
        .type-externe {
            background: #fef3c7;
            color: #92400e;
        }
        
        .abonnement-warning {
            background: #fef2f2;
            border: 2px solid #ef4444;
            border-radius: 12px;
            padding: 15px;
            margin-top: 10px;
            color: #991b1b;
            font-weight: 600;
            text-align: center;
        }
        .abonnement-ok {
            background: #f0fdf4;
            border: 2px solid #10b981;
            border-radius: 12px;
            padding: 15px;
            margin-top: 10px;
            color: #065f46;
            font-weight: 600;
            text-align: center;
        }
        .abonnement-interne {
            background: #eff6ff;
            border: 2px solid #1e40af;
            border-radius: 12px;
            padding: 15px;
            margin-top: 10px;
            color: #1e40af;
            font-weight: 600;
            text-align: center;
        }
        
        .nav-menu {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .nav-btn {
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            text-align: center;
        }
        .nav-btn.primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .nav-btn.secondary {
            background: #ffffff;
            color: #000000;
            border: 2px solid #000000;
        }
        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .btn-primary {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .btn-primary:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .btn-success {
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
            margin-top: 20px;
        }
        .btn-success:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4);
        }
        
        .btn-danger {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: not-allowed;
            transition: all 0.3s;
            margin-top: 20px;
            opacity: 0.5;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
        }

        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-left: 10px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .student-details {
            background: #f8fafc;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
        }
        
        .student-details h5 {
            margin-bottom: 10px;
            color: #374151;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📝 Formulaire d'Emprunt</h1>
            <p>Entrez le matricule et l'ID du livre pour un emprunt rapide - Délai : 15 jours</p>
            
            <div class="nav-menu">
                <a href="livres.php" class="nav-btn secondary">📚 Catalogue</a>
                <a href="../api/get_emprunts.php" class="nav-btn primary">📊 Gestion des Emprunts</a>
       
                <a href="../index.php" class="nav-btn secondary">🏠 Accueil</a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <h2>📋 Informations d'Emprunt</h2>
            
            <form method="POST" action="" id="empruntForm">
                <input type="hidden" id="user_id" name="user_id" required>
                <input type="hidden" id="livre_id" name="livre_id" required>
                
                <div class="form-grid">
                    <!-- Recherche Étudiant -->
                    <div class="form-group full-width">
                        <label for="student_matricule">🎓 Matricule de l'Étudiant <span class="required">*</span></label>
                        <input 
                            type="text" 
                            id="student_matricule" 
                            placeholder="Ex: ETU2024001 ou 511"
                            autocomplete="off"
                            required
                        >
                        <div class="input-hint">💡 Tapez le matricule exact de l'étudiant</div>
                        
                        <div id="student-info-card" class="info-card">
                            <!-- Les informations de l'étudiant seront affichées ici par JavaScript -->
                        </div>
                    </div>

                    <!-- Recherche Livre -->
                    <div class="form-group full-width">
                        <label for="livre_search">📚 ID du Livre <span class="required">*</span></label>
                      <input 
                    type="text" 
                    id="livre_search" 
                    placeholder="Ex: 1 (ID) ou LIV001 (ID matériel)"
                    autocomplete="off"
                    <?php if ($livre_prefilled): ?>value="<?php echo $livre_prefilled['id']; ?>"<?php endif; ?>
                    required
                >
                <div class="input-hint">💡 Tapez l'ID numérique (ex: 1) ou l'ID matériel (ex: LIV001)</div>
                        <div class="input-hint">💡 Tapez l'ID exact du livre</div>
                        
                        <div id="livre-info-card" class="info-card <?php echo $livre_prefilled ? 'active' : ''; ?>">
                            <h4>📖 Informations du livre</h4>
                            <div class="info-row">
                                <span class="info-label">ID:</span>
                                <span id="livre-info-id" class="info-value"><?php echo $livre_prefilled ? $livre_prefilled['id'] : '-'; ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Titre:</span>
                                <span id="livre-info-titre" class="info-value"><?php echo $livre_prefilled ? htmlspecialchars($livre_prefilled['titre']) : '-'; ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Auteur:</span>
                                <span id="livre-info-auteur" class="info-value"><?php echo $livre_prefilled ? htmlspecialchars($livre_prefilled['auteur']) : '-'; ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Type:</span>
                                <span id="livre-info-type" class="info-value">
                                    <?php if ($livre_prefilled): ?>
                                        <?php echo htmlspecialchars($livre_prefilled['categorie']); ?> <span class="badge badge-standard">15 jours</span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Quantité disponible:</span>
                                <span id="livre-info-quantite" class="info-value"><?php echo $livre_prefilled ? $livre_prefilled['quantite_disponible'] : '-'; ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Dates automatiques -->
                    <div class="form-group">
                        <label for="date_emprunt">📅 Date d'Emprunt <span class="required">*</span></label>
                        <input type="date" id="date_emprunt" name="date_emprunt" 
                               value="<?php echo date('Y-m-d'); ?>" required readonly>
                    </div>

                    <div class="form-group">
                        <label for="date_retour">📅 Date de Retour <span class="required">*</span></label>
                        <input type="date" id="date_retour" name="date_retour" 
                               value="<?php echo date('Y-m-d', strtotime('+15 days')); ?>" required readonly>
                        <div class="input-hint">📌 Retour dans 15 jours (Délai standard)</div>
                    </div>
                </div>

                <button type="submit" name="submit" class="btn-primary" id="submitBtn" disabled>
                    ⏳ Veuillez sélectionner un étudiant et un livre
                </button>
            </form>
        </div>
    </div>

<script>
// CONFIGURATION DES URLs
const API_BASE_URL = '/BIBLIOTHEQUE/api/';

// Éléments DOM
const studentInput = document.getElementById('student_matricule');
const livreInput = document.getElementById('livre_search');
const userIdInput = document.getElementById('user_id');
const livreIdInput = document.getElementById('livre_id');
const studentInfoCard = document.getElementById('student-info-card');
const livreInfoCard = document.getElementById('livre-info-card');
const submitBtn = document.getElementById('submitBtn');

let currentLivre = <?php echo $livre_prefilled ? json_encode($livre_prefilled) : 'null'; ?>;
let currentStudent = null;
let peutEmprunter = false;

// RECHERCHE ÉTUDIANT
studentInput.addEventListener('blur', function() {
    const matricule = this.value.trim();
    
    if (matricule.length === 0) {
        resetStudentInfo();
        return;
    }

    console.log("🔍 Recherche étudiant:", matricule);
    
    // Afficher le loading
    studentInfoCard.innerHTML = '<div style="text-align: center; padding: 20px;"><div class="loading"></div> Recherche de l\'étudiant en cours...</div>';
    studentInfoCard.classList.add('active');

    // Appel AJAX
    fetch(`${API_BASE_URL}ajax_search_students.php?matricule=${encodeURIComponent(matricule)}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`Erreur HTTP: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log("📊 Données étudiant reçues:", data);
            if (data.success) {
                currentStudent = data.student;
                displayStudentInfo(data);
            } else {
                showStudentError(data.message || 'Étudiant non trouvé');
            }
        })
        .catch(error => {
            console.error('❌ Erreur fetch étudiant:', error);
            showStudentError('Erreur de connexion au serveur. Vérifiez que le fichier api/ajax_search_students.php existe.');
        });
});

// RECHERCHE LIVRE
livreInput.addEventListener('blur', function() {
    const livreId = this.value.trim();
    
    if (livreId.length === 0) {
        resetLivreInfo();
        return;
    }

    console.log("🔍 Recherche livre ID:", livreId);

    // Afficher le loading
    livreInfoCard.innerHTML = '<div style="text-align: center; padding: 20px;"><div class="loading"></div> Recherche du livre en cours...</div>';
    livreInfoCard.classList.add('active');

    // Appel AJAX
    fetch(`${API_BASE_URL}ajax_search_livre.php?livre_id=${encodeURIComponent(livreId)}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`Erreur HTTP: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log("📊 Données livre reçues:", data);
            if (data.success) {
                currentLivre = data.livre;
                displayLivreInfo(data.livre);
            } else {
                showLivreError(data.message || 'Livre non trouvé');
            }
            checkFormValidity();
        })
        .catch(error => {
            console.error('❌ Erreur fetch livre:', error);
            showLivreError('Erreur de connexion au serveur. Vérifiez que le fichier api/ajax_search_livre.php existe.');
            checkFormValidity();
        });
});

function displayStudentInfo(data) {
    const student = data.student;
    const typeEleve = data.type_eleve;
    const abonnement = data.abonnement;
    
    let badgeClass = '';
    let badgeText = '';
    let statusHTML = '';
    
    if (typeEleve === 'interne') {
        badgeClass = 'type-interne';
        badgeText = '🎓 INTERNE';
        statusHTML = '<div class="abonnement-interne">✅ Élève INTERNE - Accès gratuit</div>';
        peutEmprunter = true;
    } else {
        badgeClass = 'type-externe';
        if (abonnement.paye) {
            badgeText = '💳 EXTERNE - ABONNÉ';
            statusHTML = `<div class="abonnement-ok">✅ Abonnement actif<br>Montant: ${abonnement.montant.toLocaleString()} Ar<br>${abonnement.date_paiement ? 'Payé le: ' + abonnement.date_paiement : ''}</div>`;
            peutEmprunter = true;
        } else {
            badgeText = '💳 EXTERNE - NON ABONNÉ';
        statusHTML = `<div class="abonnement-warning">❌ Abonnement REQUIS<br>Montant: ${abonnement.montant.toLocaleString()} Ar/mois<br><a href="contact_paiement.php?user_id=${student.id}" style="color: #991b1b; text-decoration: underline; font-weight: bold;">👉 CONTACTER LE BIBLIOTHÉCAIRE POUR PAIEMENT</a></div>`;
            peutEmprunter = false;
        }
    }
    
    studentInfoCard.innerHTML = `
        <h4>
            👤 Informations de l'étudiant
            <span class="student-type-indicator ${badgeClass}">${badgeText}</span>
        </h4>
        <div class="info-row">
            <span class="info-label">Matricule:</span>
            <span class="info-value">${student.matricule}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Nom complet:</span>
            <span class="info-value">${student.prenom} ${student.nom}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Type:</span>
            <span class="info-value">${typeEleve === 'interne' ? 'Interne (gratuit)' : 'Externe (' + student.age + ')'}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Contact:</span>
            <span class="info-value">${student.contact || 'Non renseigné'}</span>
        </div>
        ${statusHTML}
    `;
    
    userIdInput.value = student.id;
    studentInfoCard.classList.add('active');
    studentInfoCard.classList.add(peutEmprunter ? 'success' : 'warning');
    
    checkFormValidity();
}

function displayLivreInfo(livre) {
    livreInfoCard.innerHTML = `
        <h4>📖 Informations du livre</h4>
        <div class="info-row">
            <span class="info-label">ID:</span>
            <span class="info-value">${livre.id}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Titre:</span>
            <span class="info-value">${livre.titre}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Auteur:</span>
            <span class="info-value">${livre.auteur}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Catégorie:</span>
            <span class="info-value">
                ${livre.categorie} <span class="badge badge-standard">15 jours</span>
            </span>
        </div>
        <div class="info-row">
            <span class="info-label">Quantité disponible:</span>
            <span class="info-value">${livre.quantite_disponible}</span>
        </div>
    `;
    
    livreIdInput.value = livre.id;
    livreInfoCard.classList.add('active');
    livreInfoCard.classList.add('success');
}

function showStudentError(message) {
    studentInfoCard.innerHTML = `<div style="color: #991b1b; text-align: center; padding: 20px;">
        <div style="font-size: 1.2em; margin-bottom: 10px;">❌ ${message}</div>
        <small>Vérifiez le matricule et réessayez</small>
    </div>`;
    studentInfoCard.classList.add('active');
    studentInfoCard.classList.add('error');
    resetStudentInfo();
}

function showLivreError(message) {
    livreInfoCard.innerHTML = `<div style="color: #991b1b; text-align: center; padding: 20px;">
        <div style="font-size: 1.2em; margin-bottom: 10px;">❌ ${message}</div>
        <small>Vérifiez l'ID du livre et réessayez</small>
    </div>`;
    livreInfoCard.classList.add('active');
    livreInfoCard.classList.add('error');
    resetLivreInfo();
}

function resetStudentInfo() {
    userIdInput.value = '';
    currentStudent = null;
    peutEmprunter = false;
    checkFormValidity();
}

function resetLivreInfo() {
    livreIdInput.value = '';
    currentLivre = null;
    checkFormValidity();
}

function checkFormValidity() {
    const hasStudent = userIdInput.value !== '';
    const hasLivre = livreIdInput.value !== '';
    const isValid = hasStudent && hasLivre && peutEmprunter;
    
    // Changer le bouton selon l'état
    if (isValid) {
        submitBtn.disabled = false;
        submitBtn.className = 'btn-success';
        submitBtn.innerHTML = '✅ ENREGISTRER L\'EMPRUNT - Cliquez ici !';
    } else if (hasStudent && hasLivre && !peutEmprunter) {
        submitBtn.disabled = true;
        submitBtn.className = 'btn-danger';
        submitBtn.innerHTML = '❌ ABONNEMENT REQUIS - Impossible d\'emprunter';
    } else if (hasStudent && !hasLivre) {
        submitBtn.disabled = true;
        submitBtn.className = 'btn-primary';
        submitBtn.innerHTML = '📚 Veuillez sélectionner un livre';
    } else if (!hasStudent && hasLivre) {
        submitBtn.disabled = true;
        submitBtn.className = 'btn-primary';
        submitBtn.innerHTML = '🎓 Veuillez sélectionner un étudiant';
    } else {
        submitBtn.disabled = true;
        submitBtn.className = 'btn-primary';
        submitBtn.innerHTML = '⏳ Veuillez sélectionner un étudiant et un livre';
    }
}

// Initialisation
<?php if ($livre_prefilled): ?>
livreIdInput.value = '<?php echo $livre_prefilled['id']; ?>';
<?php endif; ?>
checkFormValidity();

// Test de connexion au chargement
console.log("🚀 Page chargée - URLs API:", API_BASE_URL);

// Test direct des APIs
fetch(`${API_BASE_URL}diagnostic.php`)
    .then(response => response.json())
    .then(data => console.log("✅ Diagnostic API:", data))
    .catch(err => console.error("❌ Diagnostic API échoué:", err));
</script>
</body>
</html>