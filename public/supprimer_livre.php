<?php
require_once '../config/database.php';

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id = (int) $_GET['id'];

    try {
        $sql = "DELETE FROM livres WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            header("Location: liste_livres.php?message=Livre supprimé avec succès ✅");
            exit();
        } else {
            header("Location: liste_livres.php?message=Erreur lors de la suppression ❌");
            exit();
        }
    } catch (PDOException $e) {
        header("Location: liste_livres.php?message=Erreur: " . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: liste_livres.php?message=ID du livre non fourni ❌");
    exit();
}
