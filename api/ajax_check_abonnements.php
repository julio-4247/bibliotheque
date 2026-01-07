<?php
require_once '../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$utilisateur_id = $_GET['utilisateur_id'] ?? '';

if (empty($utilisateur_id)) {
    echo json_encode([
        'success' => false, 
        'message' => 'ID utilisateur manquant'
    ]);
    exit;
}

try {
    // Récupérer les infos de l'utilisateur
    $stmt = $pdo->prepare("SELECT id, age, matricule, nom, prenom FROM utilisateurs WHERE id = ?");
    $stmt->execute([$utilisateur_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode([
            'success' => false, 
            'message' => 'Utilisateur non trouvé'
        ]);
        exit;
    }
    
    // VÉRIFICATION CRITIQUE : Si pas d'âge = élève INTERNE (accès gratuit)
    $est_interne = empty($user['age']) || $user['age'] === '' || $user['age'] === null;
    
    if ($est_interne) {
        echo json_encode([
            'success' => true,
            'type' => 'interne',
            'peut_emprunter' => true,
            'abonne' => true,
            'montant' => 0,
            'message' => 'Élève interne - Accès gratuit'
        ]);
        exit;
    }
    
    // Si on arrive ici = élève EXTERNE (avec âge renseigné)
    $mois_actuel = date('n');
    $annee_actuelle = date('Y');
    
    // Vérifier l'abonnement du mois en cours
    $stmt = $pdo->prepare("
        SELECT id, montant, date_paiement 
        FROM abonnements 
        WHERE utilisateur_id = ? 
        AND mois = ? 
        AND annee = ? 
        AND statut = 'actif'
    ");
    $stmt->execute([$utilisateur_id, $mois_actuel, $annee_actuelle]);
    $abonnement = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Déterminer le montant selon la tranche d'âge
    $montant_requis = 0;
    switch ($user['age']) {
        case '6-12 ans': $montant_requis = 3000; break;
        case '13-17 ans': $montant_requis = 6000; break;
        case '18 ans +': $montant_requis = 10000; break;
        default: $montant_requis = 0;
    }
    
    // Vérification finale
    if ($abonnement) {
        // Abonnement PAYÉ - peut emprunter
        echo json_encode([
            'success' => true,
            'type' => 'externe',
            'peut_emprunter' => true,
            'abonne' => true,
            'montant' => (int)$montant_requis,
            'date_paiement' => $abonnement['date_paiement'],
            'tranche_age' => $user['age'],
            'message' => 'Abonnement actif pour ' . date('F Y')
        ]);
    } else {
        // Abonnement NON PAYÉ - ne peut PAS emprunter
        echo json_encode([
            'success' => true,
            'type' => 'externe',
            'peut_emprunter' => false,
            'abonne' => false,
            'montant' => (int)$montant_requis,
            'tranche_age' => $user['age'],
            'message' => 'Abonnement requis : ' . number_format($montant_requis, 0, ',', ' ') . ' Ar/mois'
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Erreur ajax_check_abonnement: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données'
    ]);
}
?>