<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enteredPin = $_POST['pin'] ?? '';
    
    try {
        // Récupérer le PIN depuis la base de données
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'admin_pin'");
        $stmt->execute();
        $result = $stmt->fetch();
        
        if ($result) {
            $correctPin = $result['setting_value'];
            
            if ($enteredPin === $correctPin) {
                // PIN correct
                $_SESSION['admin_authenticated'] = true;
                $_SESSION['admin_auth_time'] = time();
                echo json_encode(['success' => true]);
            } else {
                // PIN incorrect
                echo json_encode(['success' => false, 'message' => 'Code PIN incorrect']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur de configuration']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur de base de données']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>