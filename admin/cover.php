<?php
/**
 * Page de couverture d'accueil
 * Fichier : cover.php (à la racine)
 */
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="assets/images/favicon.ico" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@100;200;300;400;500;600;700;800;900&family=Roboto:wght@100;300;400;500;700;900&display=swap" rel="stylesheet">
    <title>X-tends Library - Bienvenue</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            overflow: hidden;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        /* Arrière-plan vidéo */
        .video-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -2;
        }

        #background-video {
            width: 100vw;
            height: 100vh;
            object-fit: cover;
        }

        /* Overlay sombre */
        .video-background::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: -1;
        }

        /* Conteneur extérieur avec bordure animée */
        .outer-container {
            position: relative;
            padding: 4px;
            background: linear-gradient(45deg, 
                #667eea, 
                #764ba2, 
                #f093fb, 
                #4facfe, 
                #667eea);
            background-size: 400% 400%;
            animation: gradientShift 8s ease infinite;
            border-radius: 30px;
            box-shadow: 0 0 60px rgba(102, 126, 234, 0.6),
                        0 0 100px rgba(118, 75, 162, 0.4);
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Conteneur principal */
        .container {
            background: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(20px);
            padding: 80px 100px;
            border-radius: 28px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        /* Effet de particules en arrière-plan du conteneur */
        .container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(102, 126, 234, 0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: particleMove 20s linear infinite;
            z-index: 0;
        }

        @keyframes particleMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        /* Titre principal */
        h1 {
            font-family: 'Orbitron', sans-serif;
            font-size: clamp(3rem, 8vw, 5.5rem);
            font-weight: 900;
            background: linear-gradient(135deg, #ffffff 0%, #667eea 50%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 50px;
            position: relative;
            z-index: 1;
            text-shadow: 0 0 30px rgba(102, 126, 234, 0.5);
            animation: titleGlow 3s ease-in-out infinite, floatTitle 4s ease-in-out infinite;
            letter-spacing: 3px;
        }

        @keyframes titleGlow {
            0%, 100% { filter: brightness(1) drop-shadow(0 0 20px rgba(102, 126, 234, 0.4)); }
            50% { filter: brightness(1.3) drop-shadow(0 0 40px rgba(102, 126, 234, 0.8)); }
        }

        @keyframes floatTitle {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        /* Bouton Start */
        .btn {
            display: inline-block;
            padding: 20px 80px;
            font-size: 1.8rem;
            font-weight: 700;
            font-family: 'Orbitron', sans-serif;
            color: white;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 50px;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 3px;
            position: relative;
            z-index: 1;
            overflow: hidden;
            transition: all 0.4s ease;
            box-shadow: 0 15px 50px rgba(102, 126, 234, 0.5);
            cursor: pointer;
        }

        /* Effet de brillance au survol */
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent, 
                rgba(255, 255, 255, 0.3), 
                transparent);
            transition: left 0.7s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn:hover {
            transform: translateY(-8px) scale(1.05);
            box-shadow: 0 20px 70px rgba(102, 126, 234, 0.7),
                        0 0 50px rgba(118, 75, 162, 0.5);
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        }

        .btn:active {
            transform: translateY(-4px) scale(1.02);
        }

        /* Animation d'apparition */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .container {
            animation: fadeInUp 1s ease-out;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 60px 40px;
            }

            h1 {
                font-size: 2.5rem;
                margin-bottom: 40px;
            }

            .btn {
                padding: 15px 60px;
                font-size: 1.4rem;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 40px 30px;
            }

            h1 {
                font-size: 2rem;
                letter-spacing: 2px;
            }

            .btn {
                padding: 12px 50px;
                font-size: 1.2rem;
            }
        }
    </style>
</head>

<body>
    <!-- Arrière-plan vidéo -->
    <div class="video-background">
        <video autoplay muted loop id="background-video">
            <source src="./assets/videos/boky.mp4" type="video/mp4">
            Votre navigateur ne supporte pas les vidéos HTML5.
        </video>
    </div>

    <!-- Conteneur avec bordure animée -->
    <div class="outer-container">
        <div class="container">
            <h1>X-tends Library</h1>
            <a href="./index.php" class="btn">Start</a>
        </div>
    </div>
</body>

</html>