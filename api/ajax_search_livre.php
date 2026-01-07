<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';

$livre_id = $_GET['livre_id'] ?? '';

error_log("=== RECHERCHE LIVRE ===");
error_log("ID reçu: " . $livre_id);

if (empty($livre_id)) {
    echo json_encode(['success' => false, 'message' => 'ID livre manquant']);
    exit;
}

try {
    if (!$pdo) {
        throw new Exception('Connexion base de données échouée');
    }

    // RECHERCHE AMÉLIORÉE : par ID numérique OU ID matériel
    $stmt = $pdo->prepare("
        SELECT l.*, c.nom as categorie 
        FROM livres l 
        LEFT JOIN categories c ON l.categorie_id = c.id 
        WHERE l.id = ? OR l.id_materiel = ?
    ");
    
    $stmt->execute([$livre_id, $livre_id]);
    $livre = $stmt->fetch(PDO::FETCH_ASSOC);
    
    error_log("Résultat recherche: " . ($livre ? 'TROUVÉ' : 'NON TROUVÉ'));
    
    if (!$livre) {
        // Liste les livres disponibles
        $stmt_all = $pdo->query("
            SELECT id, id_materiel, titre, auteur, quantite_disponible 
            FROM livres 
            WHERE quantite_disponible > 0 
            LIMIT 10
        ");
        $livres_disponibles = $stmt_all->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => false, 
            'message' => '❌ Aucun livre trouvé avec: ' . htmlspecialchars($livre_id),
            'livres_disponibles' => $livres_disponibles
        ]);
        exit;
    }
    
    // Vérifier la disponibilité
    if ($livre['quantite_disponible'] <= 0) {
        echo json_encode([
            'success' => false,
            'message' => '❌ Ce livre n\'est pas disponible. Quantité: ' . $livre['quantite_disponible']
        ]);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'livre' => $livre,
        'message' => '✅ Livre trouvé: ' . $livre['titre']
    ]);
    
} catch (Exception $e) {
    error_log("ERREUR: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => '❌ Erreur technique: ' . $e->getMessage()
    ]);
}
?>