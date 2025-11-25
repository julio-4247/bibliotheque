<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_GET['matricule'])) {
    echo json_encode(['success' => false, 'message' => 'Matricule manquant']);
    exit;
}

$matricule = trim($_GET['matricule']);

try {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE matricule = ?");
    $stmt->execute([$matricule]);
    $student = $stmt->fetch();

    if ($student) {
        echo json_encode([
            'success' => true,
            'student' => $student
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Aucun étudiant trouvé avec ce matricule'
        ]);
    }
} catch (PDOException $e) {
    error_log("Erreur recherche étudiant: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données'
    ]);
}
?>