<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID manquant']);
    exit;
}

$livre_id = trim($_GET['id']);

try {
    // Recherche par ID exact
    $stmt = $pdo->prepare("
        SELECT l.*, c.nom as categorie 
        FROM livres l 
        LEFT JOIN categories c ON l.categorie_id = c.id 
        WHERE l.id = ? OR l.id_materiel = ?
    ");
    $stmt->execute([$livre_id, $livre_id]);
    $livre = $stmt->fetch();

    if ($livre) {
        echo json_encode([
            'success' => true,
            'livre' => $livre
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Aucun livre trouvé avec cet ID'
        ]);
    }
} catch (PDOException $e) {
    error_log("Erreur recherche livre: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données'
    ]);
}
?>