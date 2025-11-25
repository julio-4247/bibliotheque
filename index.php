<?php
session_start();
require_once './config/database.php';

// Initialisation de la table utilisateurs admin
try {
    // Vérifier si la table existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'admin_users'");
    if ($stmt->rowCount() == 0) {
        // Créer la table admin_users
        $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Insérer un utilisateur par défaut (username: admin, password: admin123)
        $defaultPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)");
        $stmt->execute(['admin', $defaultPassword]);
    }
} catch (PDOException $e) {
    error_log("Erreur lors de l'initialisation: " . $e->getMessage());
}

// Traitement de la création d'un nouvel utilisateur
if (isset($_POST['create_user'])) {
    $new_username = $_POST['new_username'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if ($new_password === $confirm_password) {
        try {
            $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)");
            $stmt->execute([$new_username, $hashedPassword]);
            $create_user_success = "Utilisateur créé avec succès!";
        } catch (PDOException $e) {
            $create_user_error = "Erreur: Ce nom d'utilisateur existe déjà.";
        }
    } else {
        $create_user_error = "Les mots de passe ne correspondent pas.";
    }
}

// Traitement de la connexion (SEULEMENT si ce n'est pas une création d'utilisateur)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['create_user'])) {
    header('Content-Type: application/json');
    
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Nom d\'utilisateur ou mot de passe incorrect']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur de connexion']);
    }
    exit;
}

// Récupération des statistiques
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM livres");
    $total_livres = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT SUM(quantite_disponible) as disponible FROM livres");
    $livres_disponibles = $stmt->fetch()['disponible'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM categories");
    $total_categories = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $total_livres = 0;
    $livres_disponibles = 0;
    $total_categories = 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo defined('SITE_NAME') ? SITE_NAME : 'Bibliothèque'; ?> - Accueil</title>
    <link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon-32x32.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #3b2ec5ff;
            --secondary: #3f37c9;
            --accent: #d7791bff;
            --success: #2341d7ff;
            --dark: #1e1e2c;
            --darker: #14141f;
            --light: #f8f9fa;
            --gray: #6c757d;
            --gray-light: #adb5bd;
            --border-radius: 16px;
            --border-radius-sm: 8px;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 20px 50px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
            min-height: 100vh;
            color: var(--light);
            overflow-x: hidden;
            line-height: 1.6;
        }

        /* Background avec particules animées */
        .bg-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
        }

        .bg-particles {
            position: absolute;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--darker) 0%, var(--dark) 100%);
        }

        .particle {
            position: absolute;
            border-radius: 50%;
            background: rgba(67, 97, 238, 0.1);
            animation: float 15s infinite linear;
        }

        @keyframes float {
            0% {
                transform: translateY(0) translateX(0) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(-1000%) translateX(1000%) rotate(720deg);
                opacity: 0;
            }
        }

        /* Header */
        .header {
            position: relative;
            z-index: 10;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 3rem;
            background: rgba(30, 30, 44, 0.8);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .logo-header {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logos-container {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .logo-img {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid rgba(67, 97, 238, 0.3);
            transition: var(--transition);
            box-shadow: var(--shadow);
        }

        .logo-img:hover {
            border-color: var(--primary);
            transform: scale(1.05);
        }

        .site-title {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--success));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stats-btn {
            background: rgba(67, 97, 238, 0.1);
            border: 1px solid rgba(67, 97, 238, 0.3);
            color: var(--primary-light);
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius-sm);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .stats-btn:hover {
            background: rgba(67, 97, 238, 0.2);
            transform: translateY(-2px);
        }

        .menu-btn {
            width: 45px;
            height: 45px;
            border: none;
            background: rgba(67, 97, 238, 0.1);
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 5px;
            transition: var(--transition);
            border: 1px solid rgba(67, 97, 238, 0.2);
        }

        .menu-btn:hover {
            background: rgba(67, 97, 238, 0.2);
            transform: scale(1.05);
        }

        .menu-dot {
            width: 5px;
            height: 5px;
            background: var(--primary);
            border-radius: 50%;
        }

        .dropdown-menu {
            position: absolute;
            top: 70px;
            right: 3rem;
            background: rgba(30, 30, 44, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--border-radius);
            padding: 0.5rem;
            min-width: 200px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: var(--transition);
            z-index: 100;
            box-shadow: var(--shadow-lg);
        }

        .dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .menu-item {
            padding: 0.75rem 1rem;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            transition: var(--transition);
            color: var(--light);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .menu-item:hover {
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary-light);
        }

        /* Main Container */
        .main-container {
            position: relative;
            z-index: 5;
            max-width: 1400px;
            margin: 0 auto;
            padding: 3rem;
            min-height: calc(100vh - 100px);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: center;
        }

        /* Section Gauche - Info */
        .info-section {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        .welcome-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: rgba(67, 97, 238, 0.1);
            border: 1px solid rgba(67, 97, 238, 0.3);
            border-radius: 50px;
            width: fit-content;
            font-size: 0.9rem;
            color: var(--primary-light);
            font-weight: 600;
        }

        .main-title {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffffff, #cbd5e1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-family: 'Poppins', sans-serif;
        }

        .highlight {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .subtitle {
            font-size: 1.2rem;
            color: var(--gray-light);
            line-height: 1.6;
            margin-bottom: 2rem;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 2rem;
        }

        .stat-card {
            background: rgba(30, 30, 44, 0.6);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            transition: var(--transition);
            text-align: center;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            background: rgba(30, 30, 44, 0.8);
            border-color: rgba(67, 97, 238, 0.3);
            box-shadow: var(--shadow-lg);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--gray-light);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Section Droite - Actions */
        .action-section {
            display: flex;
            flex-direction: column;
            gap: 2rem;
            background: rgba(30, 30, 44, 0.6);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: var(--border-radius);
            padding: 3rem;
            box-shadow: var(--shadow-lg);
        }

        .action-title {
            font-size: 1.8rem;
            font-weight: 700;
            text-align: center;
            color: var(--light);
            margin-bottom: 1rem;
        }

        .action-subtitle {
            text-align: center;
            color: var(--gray-light);
            margin-bottom: 2rem;
        }

        .btn-primary {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            padding: 1.5rem 2rem;
            border: none;
            border-radius: var(--border-radius);
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-primary:hover::before {
            left: 100%;
        }

        .btn-admin {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            box-shadow: 0 10px 30px rgba(67, 97, 238, 0.3);
        }

        .btn-admin:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(67, 97, 238, 0.4);
        }

        .btn-user {
            background: linear-gradient(135deg, var(--success), #3a86ff);
            color: white;
            box-shadow: 0 10px 30px rgba(76, 201, 240, 0.3);
        }

        .btn-user:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(76, 201, 240, 0.4);
        }

        .btn-stats {
            background: linear-gradient(135deg, var(--accent), #b5179e);
            color: white;
            box-shadow: 0 10px 30px rgba(247, 37, 133, 0.3);
        }

        .btn-stats:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(247, 37, 133, 0.4);
        }

        .btn-icon {
            font-size: 1.5rem;
        }

        /* Modals */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal-content {
            background: rgba(30, 30, 44, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--border-radius);
            padding: 2.5rem;
            max-width: 450px;
            width: 90%;
            transform: scale(0.9);
            transition: var(--transition);
            box-shadow: var(--shadow-lg);
        }

        .modal-overlay.active .modal-content {
            transform: scale(1);
        }

        .modal-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .modal-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .modal-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--light);
            margin-bottom: 0.5rem;
        }

        .modal-subtitle {
            color: var(--gray-light);
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--light);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .form-input {
            width: 100%;
            padding: 1rem;
            background: rgba(30, 30, 44, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--border-radius-sm);
            color: var(--light);
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            background: rgba(30, 30, 44, 0.9);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }

        .input-wrapper {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
            opacity: 0.6;
            transition: opacity 0.3s ease;
            color: var(--light);
        }

        .toggle-password:hover {
            opacity: 1;
        }

        .error-message {
            color: #ef4444;
            text-align: center;
            margin: 1rem 0;
            font-size: 0.9rem;
        }

        .success-message {
            color: var(--success);
            text-align: center;
            margin: 1rem 0;
            font-size: 0.9rem;
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn-modal {
            flex: 1;
            padding: 1rem;
            border: none;
            border-radius: var(--border-radius-sm);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-cancel {
            background: rgba(255, 255, 255, 0.1);
            color: var(--light);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: var(--light);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.4);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .main-container {
                grid-template-columns: 1fr;
                gap: 2rem;
                padding: 2rem;
            }

            .main-title {
                font-size: 2.5rem;
            }

            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .header {
                padding: 1rem 2rem;
            }

            .dropdown-menu {
                right: 2rem;
            }
        }

        @media (max-width: 768px) {
            .header {
                padding: 1rem;
            }

            .logos-container {
                gap: 0.5rem;
            }

            .logo-img {
                width: 40px;
                height: 40px;
            }

            .site-title {
                font-size: 1.2rem;
            }

            .stats-btn span {
                display: none;
            }

            .stats-btn {
                padding: 0.75rem;
            }

            .main-container {
                padding: 1.5rem;
            }

            .main-title {
                font-size: 2rem;
            }

            .subtitle {
                font-size: 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-number {
                font-size: 2rem;
            }

            .action-section {
                padding: 2rem;
            }

            .btn-primary {
                padding: 1.2rem 1.5rem;
                font-size: 1rem;
            }

            .modal-content {
                padding: 2rem;
            }

            .dropdown-menu {
                right: 1rem;
            }
        }

        @media (max-width: 480px) {
            .header {
                flex-wrap: wrap;
                gap: 1rem;
            }

            .logo-header {
                flex: 1;
            }

            .nav-actions {
                width: 100%;
                justify-content: space-between;
            }

            .main-title {
                font-size: 1.8rem;
            }

            .modal-content {
                padding: 1.5rem;
            }

            .modal-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body style="../assets/images/book6.jpg">
    <!-- Background avec particules animées -->
    <div class="bg-container">
        <div class="bg-particles" id="particles"></div>
    </div>

    <!-- Header -->
    <header class="header">
        <div class="logo-header">
            <div class="logos-container">
                <img class="logo-img" src="./assets/images/logo upa.jpg" alt="Logo Bibliothécaire" onerror="this.src='https://via.placeholder.com/50'">
                <img class="logo-img" src="./assets/images/logo etablissement.jpg" alt="Logo Établissement" onerror="this.src='https://via.placeholder.com/50'">
            </div>
            <h1 class="site-title"><?php echo defined('SITE_NAME') ? SITE_NAME : 'Bibliothèque Universitaire'; ?></h1>
        </div>
        <div class="nav-actions">
            <button class="stats-btn" onclick="showStatsModal()">
                <span>📊</span>
                <span>Statistiques</span>
            </button>
            <button class="menu-btn" onclick="toggleMenu()">
                <div class="menu-dot"></div>
                <div class="menu-dot"></div>
                <div class="menu-dot"></div>
            </button>
        </div>
        <div class="dropdown-menu" id="dropdownMenu">
            <div class="menu-item" onclick="showCreateUserModal()">
                <span>👤</span>
                <span>Créer un utilisateur</span>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-container">
        <!-- Info Section -->
        <section class="info-section">
            <div class="welcome-badge">
                <span>📚</span>
                <span>Bienvenue dans votre bibliothèque</span>
            </div>
            
            <div>
                <h2 class="main-title">Explorez Notre <span class="highlight">Collection</span></h2>
                <p class="subtitle">
                    Accédez à des milliers de livres académiques et de ressources 
                    pour enrichir votre parcours d'apprentissage. Découvrez, empruntez et apprenez.
                </p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_livres; ?></div>
                    <div class="stat-label">Livres</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $livres_disponibles; ?></div>
                    <div class="stat-label">Disponibles</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_categories; ?></div>
                    <div class="stat-label">Catégories</div>
                </div>
            </div>
        </section>

        <!-- Action Section -->
        <section class="action-section">
            <h3 class="action-title">Accédez à votre espace</h3>
            <p class="action-subtitle">Choisissez votre profil pour continuer</p>
            
            <button class="btn-primary btn-admin" onclick="showLoginModal()">
                <span class="btn-icon">👨‍💼</span>
                <span>Espace Bibliothécaire</span>
            </button>

            <button class="btn-primary btn-user" onclick="window.location.href='./public/livres.php'">
                <span class="btn-icon">📖</span>
                <span>Espace Étudiants</span>
            </button>

            <button class="btn-primary btn-stats" onclick="window.location.href='./public/statistiques_eleves.php'">
                <span class="btn-icon">📊</span>
                <span>Statistiques des Élèves</span>
            </button>
        </section>
    </main>

    <!-- Login Modal -->
    <div class="modal-overlay" id="loginModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-icon">🔐</div>
                <h3 class="modal-title">Connexion Bibliothécaire</h3>
                <p class="modal-subtitle">Accédez au panneau de gestion</p>
            </div>

            <form id="loginForm" onsubmit="handleLogin(event)">
                <div class="form-group">
                    <label class="form-label" for="username">Nom d'utilisateur</label>
                    <input class="form-input" type="text" id="username" name="username" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Mot de passe</label>
                    <div class="input-wrapper">
                        <input class="form-input" type="password" id="password" name="password" required autocomplete="current-password">
                        <button type="button" class="toggle-password" onclick="togglePassword('password')">👁️</button>
                    </div>
                </div>

                <div class="error-message" id="loginError"></div>

                <div class="modal-actions">
                    <button type="button" class="btn-modal btn-cancel" onclick="closeLoginModal()">Annuler</button>
                    <button type="submit" class="btn-modal btn-submit">Se connecter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create User Modal -->
    <div class="modal-overlay" id="createUserModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-icon">👤</div>
                <h3 class="modal-title">Nouveau Compte</h3>
                <p class="modal-subtitle">Créer un compte administrateur</p>
            </div>

            <form method="POST" id="createUserForm">
                <input type="hidden" name="create_user" value="1">
                
                <div class="form-group">
                    <label class="form-label" for="new_username">Nom d'utilisateur</label>
                    <input class="form-input" type="text" id="new_username" name="new_username" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="new_password">Mot de passe</label>
                    <div class="input-wrapper">
                        <input class="form-input" type="password" id="new_password" name="new_password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('new_password')">👁️</button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirmer le mot de passe</label>
                    <div class="input-wrapper">
                        <input class="form-input" type="password" id="confirm_password" name="confirm_password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">👁️</button>
                    </div>
                </div>

                <div id="messageContainer"></div>

                <div class="modal-actions">
                    <button type="button" class="btn-modal btn-cancel" onclick="closeCreateUserModal()">Annuler</button>
                    <button type="submit" class="btn-modal btn-submit">Créer</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Créer des particules animées
        function createParticles() {
            const container = document.getElementById('particles');
            const particleCount = 15;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.classList.add('particle');
                
                // Taille aléatoire
                const size = Math.random() * 100 + 50;
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                
                // Position aléatoire
                particle.style.left = `${Math.random() * 100}%`;
                particle.style.top = `${Math.random() * 100}%`;
                
                // Animation delay aléatoire
                particle.style.animationDelay = `${Math.random() * 15}s`;
                
                container.appendChild(particle);
            }
        }

        // Menu Toggle
        function toggleMenu() {
            document.getElementById('dropdownMenu').classList.toggle('show');
        }

        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            const menu = document.getElementById('dropdownMenu');
            const btn = document.querySelector('.menu-btn');
            if (!btn.contains(e.target) && !menu.contains(e.target)) {
                menu.classList.remove('show');
            }
        });

        // Login Modal
        function showLoginModal() {
            document.getElementById('loginModal').classList.add('active');
            document.getElementById('username').focus();
        }

        function closeLoginModal() {
            document.getElementById('loginModal').classList.remove('active');
            document.getElementById('loginForm').reset();
            document.getElementById('loginError').textContent = '';
        }

        // Create User Modal
        function showCreateUserModal() {
            document.getElementById('createUserModal').classList.add('active');
            document.getElementById('dropdownMenu').classList.remove('show');
            document.getElementById('new_username').focus();
        }

        function closeCreateUserModal() {
            document.getElementById('createUserModal').classList.remove('active');
            document.getElementById('createUserForm').reset();
            document.getElementById('messageContainer').innerHTML = '';
        }

        // Password Toggle
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const btn = input.parentElement.querySelector('.toggle-password');
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = '🙈';
            } else {
                input.type = 'password';
                btn.textContent = '👁️';
            }
        }

        // Handle Login
        function handleLogin(event) {
            event.preventDefault();
            const formData = new FormData(event.target);
            const errorDiv = document.getElementById('loginError');
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    errorDiv.className = 'success-message';
                    errorDiv.textContent = '✓ Connexion réussie...';
                    setTimeout(() => {
                        window.location.href = './admin/adminges.php';
                    }, 500);
                } else {
                    errorDiv.className = 'error-message';
                    errorDiv.textContent = '❌ ' + (data.message || 'Identifiants incorrects');
                }
            })
            .catch(error => {
                errorDiv.className = 'error-message';
                errorDiv.textContent = '❌ Erreur de connexion';
            });
        }

        // Form Validation
        document.getElementById('createUserForm').addEventListener('submit', function(e) {
            const password = document.getElementById('new_password').value;
            const confirm = document.getElementById('confirm_password').value;
            const msg = document.getElementById('messageContainer');
            
            if (password !== confirm) {
                e.preventDefault();
                msg.innerHTML = '<div class="error-message">❌ Les mots de passe ne correspondent pas</div>';
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                msg.innerHTML = '<div class="error-message">❌ Le mot de passe doit contenir au moins 6 caractères</div>';
                return false;
            }
        });

        // Close modals with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeLoginModal();
                closeCreateUserModal();
            }
        });

        // Initialize particles on load
        window.addEventListener('load', createParticles);
    </script>
</body>
</html>