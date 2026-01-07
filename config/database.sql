-- =====================================================
-- CRÉATION DE LA BASE DE DONNÉES AMÉLIORÉE
-- =====================================================
CREATE DATABASE IF NOT EXISTS bibliotheque CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bibliotheque;

-- Supprimer les tables existantes
DROP TABLE IF EXISTS emprunts;
DROP TABLE IF EXISTS livres;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS utilisateurs;


CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NULL,
    code VARCHAR(50) NULL,
    description TEXT,
    couleur VARCHAR(7) DEFAULT '#667eea',
    icone VARCHAR(50) DEFAULT '📚',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: utilisateurs
-- =====================================================
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(50) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    contact VARCHAR(20) DEFAULT NULL,
    adresse TEXT DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    statut ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_matricule (matricule),
    INDEX idx_email (email),
    INDEX idx_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: livres (STRUCTURE AMÉLIORÉE AVEC CATÉGORIE NULLABLE)
-- =====================================================
CREATE TABLE livres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_materiel VARCHAR(100) UNIQUE NULL COMMENT 'ID matériel unique',
    isbn VARCHAR(20) NULL,
    titre VARCHAR(255) NOT NULL,
    auteur VARCHAR(255) NOT NULL,
    categorie_id INT DEFAULT NULL,
    annee_publication YEAR DEFAULT NULL,
    editeur VARCHAR(255) DEFAULT NULL,
    nombre_pages INT DEFAULT NULL,
    langue VARCHAR(50) DEFAULT 'Français',
    description TEXT,
    image_url VARCHAR(500) DEFAULT NULL,
    
    -- NOUVELLES COLONNES POUR L'IMPORT
    serie VARCHAR(255) DEFAULT NULL,
    numero_serie VARCHAR(100) DEFAULT NULL,
    edition VARCHAR(255) DEFAULT NULL,
    signature VARCHAR(100) DEFAULT NULL,
    prix DECIMAL(10,2) DEFAULT NULL,
    
    -- GESTION DE LA DISPONIBILITÉ
    disponibilite ENUM('Bibliothèque', 'Chambre') DEFAULT 'Chambre',
    duree_emprunt INT DEFAULT 15 COMMENT 'Durée en jours (15 jours par défaut)',
    statut TINYINT(1) DEFAULT 0 COMMENT '1=Bibliothèque, 0=Chambre',
    
    -- GESTION DES STOCKS
    quantite_totale INT DEFAULT 1,
    quantite_disponible INT DEFAULT 1,
    disponible TINYINT(1) DEFAULT 1,
    
    -- MÉTADONNÉES
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- CONTRAINTES (CATÉGORIE NULLABLE POUR ÉVITER LES ERREURS)
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL,
    
    -- INDEX
    INDEX idx_isbn (isbn),
    INDEX idx_titre (titre),
    INDEX idx_auteur (auteur),
    INDEX idx_disponible (disponible),
    INDEX idx_disponibilite (disponibilite),
    INDEX idx_id_materiel (id_materiel),
    INDEX idx_statut (statut),
    INDEX idx_categorie (categorie_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: emprunts (AMÉLIORÉE)
-- =====================================================
CREATE TABLE emprunts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    livre_id INT NOT NULL,
    utilisateur_id INT NOT NULL,
    date_emprunt DATE NOT NULL,
    date_retour_prevue DATE NOT NULL,
    date_retour_effective DATE DEFAULT NULL,
    duree_emprunt_jours INT DEFAULT 15 COMMENT 'Durée effective de l''emprunt en jours',
    statut ENUM('en_cours', 'rendu', 'en_retard', 'perdu') DEFAULT 'en_cours',
    remarques TEXT DEFAULT NULL,
    amende DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Amende pour retard ou perte',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (livre_id) REFERENCES livres(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    
    INDEX idx_statut (statut),
    INDEX idx_date_emprunt (date_emprunt),
    INDEX idx_date_retour (date_retour_prevue),
    INDEX idx_utilisateur (utilisateur_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DONNÉES DE TEST AMÉLIORÉES
-- =====================================================

-- Catégories avec valeurs par défaut
INSERT INTO categories (nom, description, couleur, icone) VALUES
('Non classé', 'Livres non classés', '#6c757d', '📄'),
('Roman', 'Romans et littérature générale', '#667eea', '📖'),
('Science-Fiction', 'Romans de science-fiction et futurisme', '#20c997', '🚀'),
('Policier', 'Romans policiers et thrillers', '#dc3545', '🔍'),
('Histoire', 'Livres d''histoire et biographies', '#fd7e14', '🏛️'),
('Sciences', 'Livres scientifiques et techniques', '#0dcaf0', '🔬'),
('Jeunesse', 'Littérature pour enfants et adolescents', '#ffc107', '🧒'),
('Philosophie', 'Philosophie et essais', '#6f42c1', '🧠'),
('Informatique', 'Programmation et technologies', '#198754', '💻'),
('Droit', 'Livres de droit et jurisprudence', '#e83e8c', '⚖️'),
('Économie', 'Économie et gestion', '#20c997', '📈');

-- Utilisateurs
INSERT INTO utilisateurs (matricule, nom, prenom, contact, adresse, email, mot_de_passe, role) VALUES
('ADMIN001', 'Administrateur', 'Système', '+261 34 00 000 00', 'Bibliothèque Centrale', 'admin@bibliotheque.mg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('ETU2024001', 'Rakoto', 'Jean', '+261 34 12 345 67', 'Lot II A 45 Antananarivo', 'jean.rakoto@etudiant.mg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('ETU2024002', 'Rabe', 'Marie', '+261 33 98 765 43', 'Antsirabe Centre', 'marie.rabe@etudiant.mg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('ETU2024003', 'Andria', 'Paul', '+261 32 11 222 33', 'Fianarantsoa Ville', 'paul.andria@etudiant.mg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- Livres avec gestion sécurisée des catégories
INSERT INTO livres (
    id_materiel, isbn, titre, auteur, categorie_id, annee_publication, 
    editeur, nombre_pages, disponibilite, duree_emprunt, statut, 
    quantite_totale, quantite_disponible, disponible,
    serie, edition, langue, prix
) VALUES
('LIV001', '978-2070612758', 'Le Petit Prince', 'Antoine de Saint-Exupéry', 2, 1943, 'Gallimard', 96, 'Bibliothèque', 1, 1, 5, 5, 1, 'Classique', 'Édition originale', 'Français', 12.50),
('LIV002', '978-2253004226', 'Les Misérables', 'Victor Hugo', 2, 1862, 'Le Livre de Poche', 1232, 'Chambre', 15, 0, 3, 3, 1, 'Classique français', 'Poche', 'Français', 8.90),
('LIV003', '978-2070360024', '1984', 'George Orwell', 3, 1949, 'Gallimard', 416, 'Bibliothèque', 1, 1, 4, 4, 1, 'Dystopie', 'Folio', 'Français', 9.20),
('LIV004', '978-2253006329', 'Le Comte de Monte-Cristo', 'Alexandre Dumas', 2, 1844, 'Le Livre de Poche', 1344, 'Chambre', 15, 0, 3, 3, 1, 'Aventure', 'Intégrale', 'Français', 15.75),
('LIV005', '978-2253002864', 'L''Étranger', 'Albert Camus', 2, 1942, 'Gallimard', 186, 'Bibliothèque', 1, 1, 4, 4, 1, 'Philosophie', 'Folio', 'Français', 7.80);

-- =====================================================
-- VUES AMÉLIORÉES
-- =====================================================

CREATE OR REPLACE VIEW vue_emprunts_details AS
SELECT 
    e.id AS emprunt_id,
    e.date_emprunt,
    e.date_retour_prevue,
    e.date_retour_effective,
    e.duree_emprunt_jours,
    e.statut,
    e.amende,
    l.id_materiel,
    l.titre AS livre_titre,
    l.auteur AS livre_auteur,
    l.isbn,
    l.disponibilite,
    l.duree_emprunt AS duree_emprunt_livre,
    u.matricule,
    CONCAT(u.prenom, ' ', u.nom) AS nom_complet,
    u.contact,
    u.adresse,
    u.email,
    CASE 
        WHEN e.statut = 'en_cours' AND e.date_retour_prevue < CURDATE() THEN DATEDIFF(CURDATE(), e.date_retour_prevue)
        ELSE 0 
    END AS jours_retard
FROM emprunts e
INNER JOIN livres l ON e.livre_id = l.id
INNER JOIN utilisateurs u ON e.utilisateur_id = u.id;

CREATE OR REPLACE VIEW vue_livres_disponibles AS
SELECT 
    l.id,
    l.id_materiel,
    l.isbn,
    l.titre,
    l.auteur,
    COALESCE(c.nom, 'Non classé') AS categorie,
    l.disponibilite,
    l.duree_emprunt,
    l.statut,
    l.quantite_disponible,
    l.quantite_totale,
    l.annee_publication,
    l.editeur,
    l.serie,
    l.edition,
    l.langue,
    l.prix
FROM livres l
LEFT JOIN categories c ON l.categorie_id = c.id
WHERE l.disponible = 1 AND l.quantite_disponible > 0;

CREATE OR REPLACE VIEW vue_emprunts_en_retard AS
SELECT 
    e.id AS emprunt_id,
    l.titre,
    l.auteur,
    l.disponibilite,
    CONCAT(u.prenom, ' ', u.nom) AS emprunteur,
    u.matricule,
    u.contact,
    e.date_emprunt,
    e.date_retour_prevue,
    e.duree_emprunt_jours,
    DATEDIFF(CURDATE(), e.date_retour_prevue) AS jours_retard,
    e.amende
FROM emprunts e
INNER JOIN livres l ON e.livre_id = l.id
INNER JOIN utilisateurs u ON e.utilisateur_id = u.id
WHERE e.statut = 'en_cours' 
AND e.date_retour_prevue < CURDATE()
ORDER BY jours_retard DESC;

-- =====================================================
-- PROCÉDURES STOCKÉES AMÉLIORÉES
-- =====================================================

DELIMITER //

-- Procédure pour retourner un livre
CREATE PROCEDURE retourner_livre(IN p_emprunt_id INT)
BEGIN
    DECLARE v_livre_id INT;
    DECLARE v_jours_retard INT;
    DECLARE v_amende DECIMAL(10,2);
    
    SELECT livre_id, DATEDIFF(CURDATE(), date_retour_prevue) 
    INTO v_livre_id, v_jours_retard
    FROM emprunts 
    WHERE id = p_emprunt_id AND statut = 'en_cours';
    
    IF v_livre_id IS NOT NULL THEN
        -- Calculer l'amende si retard (500 Ar par jour)
        IF v_jours_retard > 0 THEN
            SET v_amende = v_jours_retard * 500;
        ELSE
            SET v_amende = 0;
        END IF;
        
        UPDATE emprunts 
        SET statut = 'rendu', 
            date_retour_effective = CURDATE(),
            amende = v_amende
        WHERE id = p_emprunt_id;
        
        UPDATE livres 
        SET quantite_disponible = quantite_disponible + 1,
            disponible = CASE WHEN quantite_disponible + 1 > 0 THEN 1 ELSE 0 END
        WHERE id = v_livre_id;
        
        SELECT CONCAT('Livre retourné avec succès', 
                     CASE WHEN v_amende > 0 THEN CONCAT(' - Amende: ', v_amende, ' Ar') ELSE '' END) AS message;
    ELSE
        SELECT 'Emprunt non trouvé ou déjà retourné' AS message;
    END IF;
END //

-- Marquer les emprunts en retard
CREATE PROCEDURE marquer_emprunts_retard()
BEGIN
    UPDATE emprunts 
    SET statut = 'en_retard'
    WHERE statut = 'en_cours' 
    AND date_retour_prevue < CURDATE()
    AND date_retour_effective IS NULL;
    
    SELECT ROW_COUNT() AS emprunts_marques_en_retard;
END //

-- Recherche avancée de livres
CREATE PROCEDURE rechercher_livres(
    IN p_search_term VARCHAR(255),
    IN p_categorie_id INT,
    IN p_disponibilite VARCHAR(50),
    IN p_statut TINYINT
)
BEGIN
    SELECT 
        l.*,
        COALESCE(c.nom, 'Non classé') AS categorie_nom
    FROM livres l
    LEFT JOIN categories c ON l.categorie_id = c.id
    WHERE (l.titre LIKE CONCAT('%', p_search_term, '%')
           OR l.auteur LIKE CONCAT('%', p_search_term, '%')
           OR l.isbn LIKE CONCAT('%', p_search_term, '%')
           OR l.id_materiel LIKE CONCAT('%', p_search_term, '%'))
      AND (p_categorie_id IS NULL OR l.categorie_id = p_categorie_id OR (p_categorie_id = 0 AND l.categorie_id IS NULL))
      AND (p_disponibilite IS NULL OR l.disponibilite = p_disponibilite)
      AND (p_statut IS NULL OR l.statut = p_statut)
      AND l.disponible = 1
    ORDER BY l.titre;
END //

-- Gestion automatique des catégories
CREATE PROCEDURE gerer_categorie_livre(
    IN p_livre_id INT,
    IN p_nom_categorie VARCHAR(100)
)
BEGIN
    DECLARE v_categorie_id INT;
    
    IF p_nom_categorie IS NULL OR p_nom_categorie = '' THEN
        -- Catégorie par défaut "Non classé"
        UPDATE livres SET categorie_id = 1 WHERE id = p_livre_id;
    ELSE
        -- Chercher la catégorie
        SELECT id INTO v_categorie_id 
        FROM categories 
        WHERE nom = p_nom_categorie;
        
        -- Créer la catégorie si elle n'existe pas
        IF v_categorie_id IS NULL THEN
            INSERT INTO categories (nom) VALUES (p_nom_categorie);
            SET v_categorie_id = LAST_INSERT_ID();
        END IF;
        
        -- Mettre à jour le livre
        UPDATE livres SET categorie_id = v_categorie_id WHERE id = p_livre_id;
    END IF;
END //

DELIMITER ;

-- =====================================================
-- TRIGGERS AMÉLIORÉS
-- =====================================================

DELIMITER //

-- Trigger pour vérifier le retard avant mise à jour
CREATE TRIGGER check_retard_before_update
BEFORE UPDATE ON emprunts
FOR EACH ROW
BEGIN
    IF NEW.statut = 'en_cours' 
       AND NEW.date_retour_prevue < CURDATE() 
       AND NEW.date_retour_effective IS NULL THEN
        SET NEW.statut = 'en_retard';
    END IF;
END //

-- Trigger pour vérifier la disponibilité avant insertion d'emprunt
CREATE TRIGGER check_disponibilite_before_insert
BEFORE INSERT ON emprunts
FOR EACH ROW
BEGIN
    DECLARE v_quantite_disponible INT;
    DECLARE v_duree_emprunt INT;
    
    SELECT quantite_disponible, duree_emprunt 
    INTO v_quantite_disponible, v_duree_emprunt
    FROM livres WHERE id = NEW.livre_id;
    
    IF v_quantite_disponible <= 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Ce livre n''est pas disponible';
    END IF;
    
    -- Définir automatiquement la durée d'emprunt et date de retour
    SET NEW.duree_emprunt_jours = v_duree_emprunt;
    SET NEW.date_retour_prevue = DATE_ADD(NEW.date_emprunt, INTERVAL v_duree_emprunt DAY);
END //

-- Trigger pour synchroniser les informations du livre
CREATE TRIGGER sync_livre_duree_insert
BEFORE INSERT ON livres
FOR EACH ROW
BEGIN
    -- Générer un ID matériel si non fourni
    IF NEW.id_materiel IS NULL OR NEW.id_materiel = '' THEN
        SET NEW.id_materiel = CONCAT('LIV_', UUID_SHORT());
    END IF;
    
    -- Synchroniser disponibilité et durée
    IF NEW.disponibilite = 'Bibliothèque' THEN
        SET NEW.statut = 1;
        SET NEW.duree_emprunt = 1;
    ELSE
        SET NEW.statut = 0;
        SET NEW.duree_emprunt = 15; -- 15 jours pour Chambre
    END IF;
    
    -- Synchroniser disponibilité avec quantité
    IF NEW.quantite_disponible <= 0 THEN
        SET NEW.disponible = 0;
    ELSE
        SET NEW.disponible = 1;
    END IF;
    
    -- Catégorie par défaut si NULL
    IF NEW.categorie_id IS NULL THEN
        SET NEW.categorie_id = 1; -- "Non classé"
    END IF;
END //

-- Trigger pour synchroniser lors de la mise à jour
CREATE TRIGGER sync_livre_duree_update
BEFORE UPDATE ON livres
FOR EACH ROW
BEGIN
    -- Synchroniser disponibilité et durée
    IF NEW.disponibilite = 'Bibliothèque' THEN
        SET NEW.statut = 1;
        SET NEW.duree_emprunt = 1;
    ELSE
        SET NEW.statut = 0;
        SET NEW.duree_emprunt = 15;
    END IF;
    
    -- Synchroniser disponibilité avec quantité
    IF NEW.quantite_disponible <= 0 THEN
        SET NEW.disponible = 0;
    ELSE
        SET NEW.disponible = 1;
    END IF;
    
    -- Catégorie par défaut si NULL
    IF NEW.categorie_id IS NULL THEN
        SET NEW.categorie_id = 1; -- "Non classé"
    END IF;
END //

-- Trigger pour mettre à jour la quantité disponible après un emprunt
CREATE TRIGGER update_quantite_after_emprunt
AFTER INSERT ON emprunts
FOR EACH ROW
BEGIN
    UPDATE livres 
    SET quantite_disponible = quantite_disponible - 1,
        disponible = CASE WHEN quantite_disponible - 1 <= 0 THEN 0 ELSE 1 END
    WHERE id = NEW.livre_id;
END //

DELIMITER ;

-- =====================================================
-- FONCTIONS UTILITAIRES
-- =====================================================

DELIMITER //

-- Fonction pour obtenir ou créer une catégorie
CREATE FUNCTION get_or_create_category(category_name VARCHAR(100)) 
RETURNS INT
READS SQL DATA
DETERMINISTIC
BEGIN
    DECLARE category_id INT;
    
    IF category_name IS NULL OR category_name = '' THEN
        RETURN 1; -- Retourne "Non classé"
    END IF;
    
    SELECT id INTO category_id 
    FROM categories 
    WHERE nom = category_name;
    
    IF category_id IS NULL THEN
        INSERT INTO categories (nom) VALUES (category_name);
        RETURN LAST_INSERT_ID();
    ELSE
        RETURN category_id;
    END IF;
END //
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Si c'est un ENUM, ajoutez la valeur 'retourne'
ALTER TABLE emprunts MODIFY statut ENUM('en_cours', 'retourne', 'annule') NOT NULL DEFAULT 'en_cours';

-- Ou si c'est un VARCHAR, augmentez la taille
ALTER TABLE emprunts MODIFY statut VARCHAR(20) NOT NULL DEFAULT 'en_cours';
DELIMITER ;

-- =====================================================
-- TESTS ET STATISTIQUES
-- =====================================================

-- Vérification des données
SELECT '==================== VÉRIFICATION ====================' AS '';
SELECT CONCAT('Catégories: ', COUNT(*)) AS info FROM categories;
SELECT CONCAT('Utilisateurs: ', COUNT(*)) AS info FROM utilisateurs;
SELECT CONCAT('Livres: ', COUNT(*)) AS info FROM livres;

-- Statistiques détaillées
SELECT 
    COALESCE(c.nom, 'Non classé') as categorie,
    l.disponibilite,
    COUNT(*) as nombre_livres,
    SUM(l.quantite_totale) as exemplaires_totaux,
    SUM(l.quantite_disponible) as exemplaires_disponibles
FROM livres l
LEFT JOIN categories c ON l.categorie_id = c.id
GROUP BY c.nom, l.disponibilite
ORDER BY categorie, l.disponibilite;

-- Test de la vue des livres disponibles
SELECT 'Livres disponibles:' AS '';
SELECT titre, auteur, disponibilite, quantite_disponible 
FROM vue_livres_disponibles 
LIMIT 5;

SELECT '' AS '';
SELECT '==================== INSTALLATION TERMINÉE ====================' AS '';
SELECT '✅ Base de données créée avec succès !' AS message;
SELECT '👤 Utilisateur admin:' AS '';
SELECT '  Login: ADMIN001' AS '';
SELECT '  Mot de passe: password' AS '';
SELECT '📚 Délai d\'emprunt:' AS '';
SELECT '  Bibliothèque: 1 jour' AS '';
SELECT '  Chambre: 15 jours' AS '';
SELECT '📂 Catégorie par défaut: "Non classé"' AS '';


-- Table pour les abonnements mensuels
CREATE TABLE IF NOT EXISTS abonnements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    mois INT NOT NULL,
    annee INT NOT NULL,
    montant DECIMAL(10, 2) NOT NULL,
    date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('actif', 'expire') DEFAULT 'actif',
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_abonnement (utilisateur_id, mois, annee)
);

-- Index pour améliorer les performances
CREATE INDEX idx_utilisateur_date ON abonnements(utilisateur_id, annee, mois);
CREATE INDEX idx_statut ON abonnements(statut);

-- Table des abonnements mensuels pour élèves externes
CREATE TABLE IF NOT EXISTS `abonnements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `utilisateur_id` int(11) NOT NULL,
  `mois` int(2) NOT NULL COMMENT 'Mois (1-12)',
  `annee` int(4) NOT NULL COMMENT 'Année (ex: 2025)',
  `montant` decimal(10,2) NOT NULL DEFAULT 0.00,
  `statut` enum('actif','inactif') NOT NULL DEFAULT 'actif',
  `date_paiement` datetime DEFAULT CURRENT_TIMESTAMP,
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `utilisateur_id` (`utilisateur_id`),
  KEY `idx_mois_annee` (`mois`, `annee`),
  UNIQUE KEY `unique_abonnement` (`utilisateur_id`, `mois`, `annee`),
  CONSTRAINT `fk_abonnement_utilisateur` 
    FOREIGN KEY (`utilisateur_id`) 
    REFERENCES `utilisateurs` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index pour optimiser les recherches
CREATE INDEX IF NOT EXISTS idx_statut ON abonnements(statut);
CREATE INDEX IF NOT EXISTS idx_date_paiement ON abonnements(date_paiement);

-- Exemple d'insertion d'abonnements de test
-- INSERT INTO abonnements (utilisateur_id, mois, annee, montant, statut) 
-- VALUES (10, 11, 2025, 6000, 'actif');  -- Pour Sitraka (13-17 ans)


SELECT id, matricule, nom, prenom, age FROM utilisateurs LIMIT 10;
INSERT INTO utilisateurs (matricule, nom, prenom, age, contact) VALUES
('ETU2024001', 'Rakoto', 'Jean', NULL, '034 12 345 67'),
('ETU2024002', 'Rabe', 'Marie', '13-17 ans', '033 12 345 68'),
('ETU2024003', 'Randria', 'Pierre', '18 ans +', '032 12 345 69');
ALTER TABLE abonnements ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
SELECT id, id_materiel, titre, auteur, quantite_disponible 
FROM livres 
WHERE quantite_disponible > 0;


CREATE TABLE IF NOT EXISTS transactions_paiement (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    operateur VARCHAR(50) NOT NULL,
    numero_transaction VARCHAR(100) NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    statut ENUM('pending', 'success', 'failed') DEFAULT 'success',
    date_transaction TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    INDEX idx_utilisateur (utilisateur_id),
    INDEX idx_date (date_transaction),
    INDEX idx_transaction (numero_transaction)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;