<?php
/**
 * Test de connexion à la base de données
 * Placez ce fichier à la racine de votre projet
 */

// Inclure le fichier de connexion
require_once 'config/database.php';

echo "<h2>Test de connexion à la base de données</h2>";
echo "<hr>";

try {
    echo "✅ <strong style='color: green;'>Connexion réussie !</strong><br><br>";
    
    // Test 1 : Vérifier les catégories
    echo "<h3>Catégories disponibles :</h3>";
    $stmt = $pdo->query("SELECT * FROM categories");
    $categories = $stmt->fetchAll();
    
    echo "<ul>";
    foreach ($categories as $cat) {
        echo "<li>" . htmlspecialchars($cat['nom']) . " (" . $cat['slug'] . ")</li>";
    }
    echo "</ul>";
    
    // Test 2 : Compter les livres
    echo "<h3>Statistiques :</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM livres");
    $total = $stmt->fetch();
    echo "<p>Nombre total de livres : <strong>" . $total['total'] . "</strong></p>";
    
    // Test 3 : Afficher quelques livres
    echo "<h3>Quelques livres :</h3>";
    $stmt = $pdo->query("SELECT titre, auteur, c.nom as categorie 
                         FROM livres l 
                         INNER JOIN categories c ON l.categorie_id = c.id 
                         LIMIT 5");
    $livres = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr><th>Titre</th><th>Auteur</th><th>Catégorie</th></tr>";
    foreach ($livres as $livre) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($livre['titre']) . "</td>";
        echo "<td>" . htmlspecialchars($livre['auteur']) . "</td>";
        echo "<td>" . htmlspecialchars($livre['categorie']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><hr>";
    echo "<p style='color: green;'>✅ Tout fonctionne parfaitement !</p>";
    echo "<p><a href='admin/livres/liste.php'>Aller à la liste des livres (admin)</a></p>";
    echo "<p><a href='public/livres.php'>Voir les livres (public)</a></p>";
    
} catch (PDOException $e) {
    echo "❌ <strong style='color: red;'>Erreur :</strong> " . $e->getMessage();
    echo "<br><br>";
    echo "<h3>Solutions possibles :</h3>";
    echo "<ol>";
    echo "<li>Vérifiez que MySQL est démarré (XAMPP/WAMP)</li>";
    echo "<li>Vérifiez que la base 'bibliotheque' existe dans phpMyAdmin</li>";
    echo "<li>Vérifiez les identifiants dans config/database.php</li>";
    echo "</ol>";
}
?>