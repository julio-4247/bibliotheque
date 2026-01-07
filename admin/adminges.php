<?php
// Inclusion du fichier de connexion à la base de données
require_once '../config/database.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Bibliothèque UPA - Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #8b5cf6;
            --accent: #ec4899;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --dark: #1e293b;
            --light: #f8fafc;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated Background */
        .bg-shapes {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .shape {
            position: absolute;
            opacity: 0.1;
        }

        .shape-1 {
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, white 0%, transparent 70%);
            top: -300px;
            left: -300px;
            animation: float 20s infinite ease-in-out;
        }

        .shape-2 {
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, white 0%, transparent 70%);
            bottom: -200px;
            right: -200px;
            animation: float 15s infinite ease-in-out reverse;
        }

        .shape-3 {
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, white 0%, transparent 70%);
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            animation: pulse 10s infinite ease-in-out;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(50px, -50px) rotate(120deg); }
            66% { transform: translate(-30px, 30px) rotate(240deg); }
        }

        @keyframes pulse {
            0%, 100% { transform: translate(-50%, -50%) scale(1); opacity: 0.1; }
            50% { transform: translate(-50%, -50%) scale(1.2); opacity: 0.15; }
        }

        /* Container */
        .container {
            position: relative;
            z-index: 1;
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(30px);
            border-radius: 24px;
            padding: 20px 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            animation: slideDown 0.6s ease-out;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #fff 0%, #f0f0f0 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .logo-text h1 {
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .logo-text p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.85rem;
            margin-top: 2px;
        }

        .header-nav {
            display: flex;
            gap: 10px;
        }

        .nav-btn {
            padding: 12px 24px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 12px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        /* Hero Section */
        .hero {
            text-align: center;
            padding: 60px 20px;
            animation: fadeInUp 0.8s ease-out 0.2s both;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .hero h2 {
            font-size: 3.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 15px;
            text-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            line-height: 1.2;
        }

        .hero p {
            font-size: 1.3rem;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 300;
        }

        /* Dashboard Grid */
        .dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 25px;
            margin-bottom: 50px;
        }

        /* Card */
        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 35px;
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            animation: cardAppear 0.6s ease-out both;
        }

        .card:nth-child(1) { animation-delay: 0.1s; }
        .card:nth-child(2) { animation-delay: 0.2s; }
        .card:nth-child(3) { animation-delay: 0.3s; }
        .card:nth-child(4) { animation-delay: 0.4s; }
        .card:nth-child(5) { animation-delay: 0.5s; }

        @keyframes cardAppear {
            from { opacity: 0; transform: translateY(30px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--card-color-1), var(--card-color-2));
            border-radius: 24px 24px 0 0;
        }

        .card:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.15);
        }

        .card-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--card-color-1), var(--card-color-2));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            transition: all 0.3s;
        }

        .card:hover .card-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }

        .card-description {
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .card-actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .card-link {
            padding: 14px 20px;
            background: linear-gradient(135deg, var(--card-color-1), var(--card-color-2));
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }

        .card-link:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
        }

        .card-link-icon {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .arrow {
            transition: transform 0.3s;
        }

        .card-link:hover .arrow {
            transform: translateX(5px);
        }

        /* Card Color Themes */
        .card-members {
            --card-color-1: #3b82f6;
            --card-color-2: #2563eb;
        }

        .card-loans {
            --card-color-1: #10b981;
            --card-color-2: #059669;
        }

        .card-books {
            --card-color-1: #8b5cf6;
            --card-color-2: #7c3aed;
        }

        .card-stats {
            --card-color-1: #f59e0b;
            --card-color-2: #d97706;
        }

        .card-import {
            --card-color-1: #ec4899;
            --card-color-2: #db2777;
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 30px;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(10px);
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s;
        }

        .modal.active {
            display: flex;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: white;
            border-radius: 24px;
            padding: 40px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 30px 90px rgba(0, 0, 0, 0.3);
            animation: modalSlide 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-align: center;
        }

        @keyframes modalSlide {
            from { opacity: 0; transform: scale(0.9) translateY(-20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .modal-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }

        .modal-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 15px;
        }

        .modal-text {
            color: #64748b;
            font-size: 1.1rem;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .modal-actions {
            display: flex;
            gap: 15px;
        }

        .modal-btn {
            flex: 1;
            padding: 15px 30px;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-cancel {
            background: #e2e8f0;
            color: #64748b;
        }

        .btn-cancel:hover {
            background: #cbd5e0;
            transform: translateY(-2px);
        }

        .btn-confirm {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            box-shadow: 0 10px 30px rgba(239, 68, 68, 0.3);
        }

        .btn-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px rgba(239, 68, 68, 0.4);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero h2 {
                font-size: 2.5rem;
            }

            .hero p {
                font-size: 1.1rem;
            }

            .header-content {
                flex-direction: column;
                text-align: center;
            }

            .dashboard {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 25px;
            }

            .modal-content {
                padding: 30px;
            }

            .modal-actions {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .hero h2 {
                font-size: 2rem;
            }

            .nav-btn span:not(.icon) {
                display: none;
            }

            .card-link {
                font-size: 0.9rem;
                padding: 12px 16px;
            }
        }
    </style>
</head>
<body>
    <!-- Background Shapes -->
    <div class="bg-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
    </div>

    <!-- Container -->
    <div class="container">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <div class="logo">
                    <div class="logo-icon">📚</div>
                    <div class="logo-text">
                        <h1>Bibliothèque UPA</h1>
                        <p>Système de gestion moderne</p>
                    </div>
                </div>
                <nav class="header-nav">
                    <a href="../index.php" class="nav-btn">
                        <span class="icon">🏠</span>
                        <span>Accueil</span>
                    </a>
                    <a href="../public/index.php" class="nav-btn">
                        <span class="icon">📖</span>
                        <span>Emprunt</span>
                    </a>
                </nav>
            </div>
        </header>

        <!-- Hero Section -->
        <section class="hero">
            <h2>🎯 Tableau de Bord</h2>
            <p>Gérez votre bibliothèque en toute simplicité</p>
        </section>

        <!-- Dashboard Grid -->
        <div class="dashboard">
            <!-- Card 1: Membres -->
            <div class="card card-members">
                <div class="card-icon">👥</div>
                <h3 class="card-title">Gestion Membres</h3>
                <p class="card-description">Gérez les membres et leurs badges d'accès à la bibliothèque</p>
                <div class="card-actions">
                    <a href="../public/gestion_badges.php" class="card-link">
                        <span class="card-link-icon">
                            <span>🎫</span>
                            <span>Ajouter Badge</span>
                        </span>
                        <span class="arrow">→</span>
                    </a>
                </div>
            </div>

            <!-- Card 2: Emprunts -->
            <div class="card card-loans">
                <div class="card-icon">📚</div>
                <h3 class="card-title">Emprunts & Retours</h3>
                <p class="card-description">Suivez tous les emprunts et gérez les retours de livres</p>
                <div class="card-actions">
                    <a href="../api/get_emprunts.php" class="card-link">
                        <span class="card-link-icon">
                            <span>📋</span>
                            <span>Liste Emprunts</span>
                        </span>
                        <span class="arrow">→</span>
                    </a>
                    <a href="../public/retour_livre.php" class="card-link">
                        <span class="card-link-icon">
                            <span>↩️</span>
                            <span>Retour Livre</span>
                        </span>
                        <span class="arrow">→</span>
                    </a>
                </div>
            </div>

            <!-- Card 3: Livres -->
            <div class="card card-books">
                <div class="card-icon">📖</div>
                <h3 class="card-title">Catalogue Livres</h3>
                <p class="card-description">Consultez et gérez l'ensemble du catalogue de livres</p>
                <div class="card-actions">
                    <a href="../public/livres.php" class="card-link">
                        <span class="card-link-icon">
                            <span>📚</span>
                            <span>Tous les Livres</span>
                        </span>
                        <span class="arrow">→</span>
                    </a>
                </div>
            </div>

            <!-- Card 4: Statistiques -->
            <div class="card card-stats">
                <div class="card-icon">📊</div>
                <h3 class="card-title">Statistiques</h3>
                <p class="card-description">Analysez les données et tendances de la bibliothèque</p>
                <div class="card-actions">
                    <a href="../public/statistiques_eleves.php" class="card-link">
                        <span class="card-link-icon">
                            <span>📈</span>
                            <span>Voir Statistiques</span>
                        </span>
                        <span class="arrow">→</span>
                    </a>
                </div>
            </div>

              <!-- Card 4: Statistiques -->
            <div class="card card-stats">
                <div class="card-icon">📊</div>
                <h3 class="card-title">Gestion Abonnement</h3>
                <p class="card-description">reabonnement </p>
                <div class="card-actions">
                    <a href="../api/gestion_abonnements.php" class="card-link">
                        <span class="card-link-icon">
                            <span>📈</span>
                            <span>Abonnement</span>
                        </span>
                        <span class="arrow">→</span>
                    </a>
                </div>
            </div>

            <!-- Card 5: Import -->
            <div class="card card-import">
                <div class="card-icon">📤</div>
                <h3 class="card-title">Import Contenu</h3>
                <p class="card-description">Importez des livres et ajoutez de nouveaux jeux</p>
                <div class="card-actions">
                    <a href="../admin/import_excel.php" class="card-link">
                        <span class="card-link-icon">
                            <span>📊</span>
                            <span>Importer Livres</span>
                        </span>
                        <span class="arrow">→</span>
                    </a>
                    <a href="../public/ajouter_jeu.php" class="card-link">
                        <span class="card-link-icon">
                            <span>🎮</span>
                            <span>Ajouter Jeu</span>
                        </span>
                        <span class="arrow">→</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="footer">
            <p>© 2024 Bibliothèque UPA - Tous droits réservés</p>
        </footer>
    </div>

    <!-- Modal -->
    <div id="signOutModal" class="modal">
        <div class="modal-content">
            <div class="modal-icon">⚠️</div>
            <h3 class="modal-title">Confirmation de déconnexion</h3>
            <p class="modal-text">Êtes-vous sûr de vouloir vous déconnecter du système ?</p>
            <div class="modal-actions">
                <button onclick="closeModal()" class="modal-btn btn-cancel">Annuler</button>
                <button onclick="confirmSignOut()" class="modal-btn btn-confirm">Se déconnecter</button>
            </div>
        </div>
    </div>

    <script>
        // Modal Functions
        function openModal() {
            document.getElementById('signOutModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('signOutModal').classList.remove('active');
        }

        function confirmSignOut() {
            window.location.href = '../index.php?logout=1';
        }

        // Close modal on background click
        document.getElementById('signOutModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });

        // Parallax effect on mouse move
        document.addEventListener('mousemove', (e) => {
            const shapes = document.querySelectorAll('.shape');
            const x = e.clientX / window.innerWidth;
            const y = e.clientY / window.innerHeight;

            shapes.forEach((shape, index) => {
                const speed = (index + 1) * 20;
                const xMove = (x - 0.5) * speed;
                const yMove = (y - 0.5) * speed;
                shape.style.transform = `translate(${xMove}px, ${yMove}px)`;
            });
        });

        // Card tilt effect
        document.querySelectorAll('.card').forEach(card => {
            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;
                
                const rotateX = (y - centerY) / 20;
                const rotateY = (centerX - x) / 20;
                
                card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-10px)`;
            });
            
            card.addEventListener('mouseleave', () => {
                card.style.transform = '';
            });
        });

        // Smooth page load
        window.addEventListener('load', () => {
            document.body.style.opacity = '0';
            setTimeout(() => {
                document.body.style.transition = 'opacity 0.6s ease';
                document.body.style.opacity = '1';
            }, 50);
        });

        console.log('✨ Dashboard chargé avec succès!');
        console.log('🚀 Design ultra-moderne activé');
        console.log('📱 Responsive: 100%');
    </script>
</body>
</html> 