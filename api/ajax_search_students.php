<?php
// Activez l'affichage des erreurs pour le débogage
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Headers pour permettre les requêtes AJAX
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';

$matricule = $_GET['matricule'] ?? '';

// Log pour débogage
error_log("=== RECHERCHE ÉTUDIANT ===");
error_log("Matricule reçu: " . $matricule);

if (empty($matricule)) {
    echo json_encode([
        'success' => false, 
        'message' => 'Matricule manquant'
    ]);
    exit;
}

try {
    // Vérifiez d'abord la connexion à la base de données
    if (!$pdo) {
        throw new Exception('Connexion base de données échouée');
    }

    // Recherche par matricule (plus flexible)
    $stmt = $pdo->prepare("
        SELECT id, matricule, nom, prenom, age, contact, email, adresse
        FROM utilisateurs 
        WHERE matricule = ? OR id = ?
    ");
    
    if (!$stmt) {
        throw new Exception('Erreur préparation requête');
    }
    
    // Essayer avec le matricule tel quel, puis avec conversion en ID si numérique
    $stmt->execute([$matricule, $matricule]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    error_log("Résultat SQL: " . ($student ? 'TROUVÉ' : 'NON TROUVÉ'));
    
    if (!$student) {
        // Liste les matricules disponibles pour aider au débogage
        $stmt_all = $pdo->query("SELECT id, matricule, nom, prenom FROM utilisateurs LIMIT 10");
        $utilisateurs_disponibles = $stmt_all->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => false, 
            'message' => '❌ Aucun étudiant trouvé avec: ' . htmlspecialchars($matricule),
            'utilisateurs_disponibles' => $utilisateurs_disponibles
        ]);
        exit;
    }
    
    // Déterminer le type d'élève
    $est_interne = empty($student['age']) || $student['age'] === '' || $student['age'] === null;
    $type_eleve = $est_interne ? 'interne' : 'externe';
    
    // Vérifier l'abonnement pour les externes
    $abonnement = ['paye' => false, 'montant' => 0];
    
    if (!$est_interne) {
        $mois_actuel = date('n');
        $annee_actuelle = date('Y');
        
        // REQUETE CORRIGÉE - sans created_at
        $stmt_abonnement = $pdo->prepare("
            SELECT id, montant, date_paiement
            FROM abonnements 
            WHERE utilisateur_id = ? 
            AND mois = ? 
            AND annee = ? 
            AND statut = 'actif'
            ORDER BY id DESC 
            LIMIT 1
        ");
        $stmt_abonnement->execute([$student['id'], $mois_actuel, $annee_actuelle]);
        $abonnement_data = $stmt_abonnement->fetch(PDO::FETCH_ASSOC);
        
        if ($abonnement_data) {
            $abonnement = [
                'paye' => true,
                'montant' => (int)$abonnement_data['montant'],
                'date_paiement' => $abonnement_data['date_paiement'] ? date('d/m/Y', strtotime($abonnement_data['date_paiement'])) : 'Date inconnue'
            ];
        } else {
            // Déterminer le montant selon l'âge
            switch ($student['age']) {
                case '6-12 ans': $montant = 3000; break;
                case '13-17 ans': $montant = 6000; break;
                case '18 ans +': $montant = 10000; break;
                default: $montant = 0;
            }
            $abonnement = [
                'paye' => false,
                'montant' => $montant
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'student' => $student,
        'type_eleve' => $type_eleve,
        'abonnement' => $abonnement,
        'message' => '✅ Étudiant trouvé: ' . $student['prenom'] . ' ' . $student['nom']
    ]);
    
} catch (Exception $e) {
    error_log("ERREUR CRITIQUE: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => '❌ Erreur serveur: ' . $e->getMessage()
    ]);
}
?>