<?php
require_once '../config/database.php';

if (isset($_GET['livre_id'])) {
    $livre_id = (int)$_GET['livre_id'];
    
    $stmt = $pdo->prepare("SELECT * FROM livres WHERE id = ?");
    $stmt->execute([$livre_id]);
    $livre = $stmt->fetch();
    
    if ($livre) {
        header("Location: index.php?isbn=" . urlencode($livre['isbn']));
        exit;
    }
}

header("Location: livres.php");
exit;
?>