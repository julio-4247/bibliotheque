<?php
require_once '../config/database.php';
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
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
            $stmt->execute([$user_id]);
            $utilisateur = $stmt->fetch();
            
            if (!$utilisateur) {
                $messageType = 'error';
                $message = '❌ Utilisateur non trouvé.';
            } else {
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
                    $message = '❌ Livre non trouvé.';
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
                        
                        // Calcul de la date de retour
                        $date_retour_calculee = date('Y-m-d', strtotime($date_emprunt . ' + ' . $jours_emprunt . ' days'));
                        
                        // Utiliser la date calculée automatiquement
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
                        
                        $messageType = 'success';
                        $message = '✅ Emprunt enregistré avec succès pour ' . $utilisateur['prenom'] . ' ' . $utilisateur['nom'] . ' !';
                        
                        // Réinitialiser le formulaire
                        $_POST = [];
                        $livre_prefilled = null;
                    }
                }
            }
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
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/favicon-16x16.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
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
        
        .info-card {
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px;
            margin-top: 12px;
            background: #f9fafb;
            display: none;
        }
        
        .info-card.active {
            display: block;
        }
        
        .info-card.success {
            border-color: #10b981;
            background: #f0fdf4;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 500;
            color: #374151;
        }
        
        .info-value {
            font-weight: 600;
            color: #111827;
        }
        
        .success-card {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border: 2px solid #10b981;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
        }
        
        .success-card h3 {
            color: #059669;
            margin-bottom: 16px;
            text-align: center;
        }
        
        .info-note {
            margin-top: 16px;
            padding: 12px;
            background: #d1fae5;
            border-radius: 8px;
            text-align: center;
            font-weight: 500;
            color: #065f46;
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
                            placeholder="Ex: ETU2024001"
                            autocomplete="off"
                            required
                        >
                        <div class="input-hint">💡 Tapez le matricule exact de l'étudiant</div>
                        
                        <div id="student-info-card" class="info-card">
                            <h4 style="margin-bottom: 10px;">👤 Informations de l'étudiant</h4>
                            <div class="info-row">
                                <span class="info-label">Matricule:</span>
                                <span id="info-matricule" class="info-value">-</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Nom complet:</span>
                                <span id="info-nom" class="info-value">-</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Contact:</span>
                                <span id="info-contact" class="info-value">-</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Adresse:</span>
                                <span id="info-adresse" class="info-value">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Recherche Livre -->
                    <div class="form-group full-width">
                        <label for="livre_search">📚 ID du Livre <span class="required">*</span></label>
                        <input 
                            type="text" 
                            id="livre_search" 
                            placeholder="Ex: 1 ou 42"
                            autocomplete="off"
                            <?php if ($livre_prefilled): ?>value="<?php echo $livre_prefilled['id']; ?>"<?php endif; ?>
                            required
                        >
                        <div class="input-hint">💡 Tapez l'ID exact du livre</div>
                        
                        <div id="livre-info-card" class="info-card <?php echo $livre_prefilled ? 'active' : ''; ?>">
                            <h4 style="margin-bottom: 10px;">📖 Informations du livre</h4>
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
                                        <?php
                                        $type_livre = 'Standard';
                                        $duree_emprunt = '15 jours';
                                        $badge_class = 'badge-standard';
                                        ?>
                                        <?php echo $type_livre; ?>
                                        <span class="badge <?php echo $badge_class; ?>"><?php echo $duree_emprunt; ?></span>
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
                        <div class="input-hint" id="date-hint">📌 Retour dans 15 jours (Délai standard)</div>
                    </div>
                </div>

                <button type="submit" name="submit" class="btn-primary" id="submitBtn" disabled>
                    ✅ Enregistrer l'Emprunt
                </button>
            </form>
        </div>
    </div>

    <script>
        const studentInput = document.getElementById('student_matricule');
        const livreInput = document.getElementById('livre_search');
        const userIdInput = document.getElementById('user_id');
        const livreIdInput = document.getElementById('livre_id');
        const studentInfoCard = document.getElementById('student-info-card');
        const livreInfoCard = document.getElementById('livre-info-card');
        const dateEmpruntInput = document.getElementById('date_emprunt');
        const dateRetourInput = document.getElementById('date_retour');
        const submitBtn = document.getElementById('submitBtn');
        const dateHint = document.getElementById('date-hint');
        
        let currentLivre = <?php echo $livre_prefilled ? json_encode($livre_prefilled) : 'null'; ?>;
        let currentStudent = null;

        // Recherche étudiant par matricule exact
        studentInput.addEventListener('blur', function() {
            const matricule = this.value.trim().toUpperCase();
            
            if (matricule.length === 0) {
                studentInfoCard.classList.remove('active');
                userIdInput.value = '';
                checkFormValidity();
                return;
            }

            fetch('ajax_search_students.php?matricule=' + encodeURIComponent(matricule))
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.student) {
                        currentStudent = data.student;
                        displayStudentInfo(data.student);
                    } else {
                        studentInfoCard.classList.remove('active');
                        userIdInput.value = '';
                        alert('❌ Aucun étudiant trouvé avec ce matricule: ' + matricule);
                    }
                    checkFormValidity();
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('❌ Erreur de recherche');
                });
        });

        // Recherche livre par ID exact
        livreInput.addEventListener('blur', function() {
            const livreId = this.value.trim();
            
            if (livreId.length === 0) {
                livreInfoCard.classList.remove('active');
                livreIdInput.value = '';
                currentLivre = null;
                checkFormValidity();
                return;
            }

            fetch('ajax_search_livre.php?id=' + encodeURIComponent(livreId))
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Erreur HTTP: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Réponse livre:', data);
                    if (data.success && data.livre) {
                        currentLivre = data.livre;
                        displayLivreInfo(data.livre);
                        updateDates(data.livre);
                    } else {
                        livreInfoCard.classList.remove('active');
                        livreIdInput.value = '';
                        currentLivre = null;
                        alert('❌ ' + (data.message || 'Aucun livre trouvé avec cet ID: ' + livreId));
                    }
                    checkFormValidity();
                })
                .catch(error => {
                    console.error('Erreur complète:', error);
                    livreInfoCard.classList.remove('active');
                    livreIdInput.value = '';
                    currentLivre = null;
                    alert('❌ Erreur de recherche: Vérifiez que le fichier ajax_search_livre.php existe');
                    checkFormValidity();
                });
        });

        function displayStudentInfo(student) {
            document.getElementById('info-matricule').textContent = student.matricule;
            document.getElementById('info-nom').textContent = `${student.prenom} ${student.nom}`;
            document.getElementById('info-contact').textContent = student.contact || '-';
            document.getElementById('info-adresse').textContent = student.adresse || '-';
            
            userIdInput.value = student.id;
            studentInfoCard.classList.add('active');
            studentInfoCard.classList.add('success');
        }

        function displayLivreInfo(livre) {
            document.getElementById('livre-info-id').textContent = livre.id;
            document.getElementById('livre-info-titre').textContent = livre.titre;
            document.getElementById('livre-info-auteur').textContent = livre.auteur;
            document.getElementById('livre-info-quantite').textContent = livre.quantite_disponible;
            
            // Type et durée standard de 15 jours
            document.getElementById('livre-info-type').innerHTML = `
                Standard
                <span class="badge badge-standard">15 jours</span>
            `;
            
            livreIdInput.value = livre.id;
            livreInfoCard.classList.add('active');
            livreInfoCard.classList.add('success');
        }

        function updateDates(livre) {
            const dateEmprunt = new Date();
            const dateRetour = new Date(dateEmprunt);
            
            // Délai fixe de 15 jours pour tous les livres
            const jours = 15;
            
            dateRetour.setDate(dateRetour.getDate() + jours);
            
            dateEmpruntInput.value = formatDate(dateEmprunt);
            dateRetourInput.value = formatDate(dateRetour);
            
            dateHint.textContent = `📌 Retour dans ${jours} jours (Délai standard)`;
        }

        function formatDate(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        function checkFormValidity() {
            const isValid = userIdInput.value && livreIdInput.value;
            submitBtn.disabled = !isValid;
            
            if (isValid) {
                submitBtn.style.opacity = '1';
                submitBtn.style.cursor = 'pointer';
            } else {
                submitBtn.style.opacity = '0.5';
                submitBtn.style.cursor = 'not-allowed';
            }
        }

        // Initialisation si livre pré-rempli
        <?php if ($livre_prefilled): ?>
        livreIdInput.value = '<?php echo $livre_prefilled['id']; ?>';
        updateDates(<?php echo json_encode($livre_prefilled); ?>);
        <?php endif; ?>

        // Vérifier la validité au chargement
        checkFormValidity();

        // Mettre à jour la date de retour quand la date d'emprunt change
        dateEmpruntInput.addEventListener('change', function() {
            if (this.value) {
                const dateEmprunt = new Date(this.value);
                const dateRetour = new Date(dateEmprunt);
                dateRetour.setDate(dateRetour.getDate() + 15);
                dateRetourInput.value = formatDate(dateRetour);
            }
        });
    </script>
</body>
</html>