<?php
/**
 * Classe Livre - Gestion des livres
 * Fichier: classes/Livre.php
 */

class Livre {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Récupérer tous les livres
     */
    public function getTousLivres($limit = null, $offset = 0) {
        $sql = "SELECT l.*, c.nom as categorie_nom, c.slug as categorie_slug 
                FROM livres l 
                INNER JOIN categories c ON l.categorie_id = c.id 
                ORDER BY l.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT :limit OFFSET :offset";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        } else {
            $stmt = $this->pdo->prepare($sql);
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Récupérer les livres par catégorie
     */
    public function getLivresParCategorie($categorieSlug) {
        $sql = "SELECT l.*, c.nom as categorie_nom 
                FROM livres l 
                INNER JOIN categories c ON l.categorie_id = c.id 
                WHERE c.slug = :slug 
                ORDER BY l.titre";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['slug' => $categorieSlug]);
        return $stmt->fetchAll();
    }
    
    /**
     * Récupérer un livre par ID
     */
    public function getLivreParId($id) {
        $sql = "SELECT l.*, c.nom as categorie_nom, c.slug as categorie_slug 
                FROM livres l 
                INNER JOIN categories c ON l.categorie_id = c.id 
                WHERE l.id = :id";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * Ajouter un nouveau livre
     */
    public function ajouterLivre($data) {
        $sql = "INSERT INTO livres (titre, auteur, description, image_url, categorie_id, 
                quantite_totale, quantite_disponible, isbn, date_publication) 
                VALUES (:titre, :auteur, :description, :image_url, :categorie_id, 
                :quantite_totale, :quantite_disponible, :isbn, :date_publication)";
        
        $stmt = $this->pdo->prepare($sql);
        
        return $stmt->execute([
            'titre' => $data['titre'],
            'auteur' => $data['auteur'],
            'description' => $data['description'],
            'image_url' => $data['image_url'],
            'categorie_id' => $data['categorie_id'],
            'quantite_totale' => $data['quantite_totale'] ?? 1,
            'quantite_disponible' => $data['quantite_disponible'] ?? 1,
            'isbn' => $data['isbn'] ?? null,
            'date_publication' => $data['date_publication'] ?? null
        ]);
    }
    
    /**
     * Modifier un livre
     */
    public function modifierLivre($id, $data) {
        $sql = "UPDATE livres SET 
                titre = :titre, 
                auteur = :auteur, 
                description = :description, 
                image_url = :image_url, 
                categorie_id = :categorie_id,
                quantite_totale = :quantite_totale,
                isbn = :isbn,
                date_publication = :date_publication
                WHERE id = :id";
        
        $stmt = $this->pdo->prepare($sql);
        
        return $stmt->execute([
            'id' => $id,
            'titre' => $data['titre'],
            'auteur' => $data['auteur'],
            'description' => $data['description'],
            'image_url' => $data['image_url'],
            'categorie_id' => $data['categorie_id'],
            'quantite_totale' => $data['quantite_totale'],
            'isbn' => $data['isbn'] ?? null,
            'date_publication' => $data['date_publication'] ?? null
        ]);
    }
    
    /**
     * Supprimer un livre
     */
    public function supprimerLivre($id) {
        $sql = "DELETE FROM livres WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }
    
    /**
     * Rechercher des livres
     */
    public function rechercherLivres($terme) {
        $sql = "SELECT l.*, c.nom as categorie_nom 
                FROM livres l 
                INNER JOIN categories c ON l.categorie_id = c.id 
                WHERE l.titre LIKE :terme 
                OR l.auteur LIKE :terme 
                OR l.description LIKE :terme 
                ORDER BY l.titre";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['terme' => "%$terme%"]);
        return $stmt->fetchAll();
    }
    
    /**
     * Récupérer les livres disponibles
     */
    public function getLivresDisponibles() {
        $sql = "SELECT l.*, c.nom as categorie_nom 
                FROM livres l 
                INNER JOIN categories c ON l.categorie_id = c.id 
                WHERE l.quantite_disponible > 0 
                ORDER BY l.titre";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>