<?php
session_start();
include '../../backend/db.php';

// Make sure only medecin can access this page
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'medecin') {
    header("Location: ../../backend/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medecin Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Nunito", sans-serif;
            background-color: #F8F1F1;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .header {
            background: linear-gradient(135deg, #19456B 0%, #11698E 100%);
            padding: 40px 30px;
            color: white;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .header h1 {
            font-size: 32px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .header p {
            opacity: 0.9;
            font-size: 16px;
        }

        .container {
            max-width: 1200px;
            margin: 60px auto;
            padding: 0 20px;
            flex: 1;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }

        .dashboard-card {
            background: white;
            border-radius: 16px;
            padding: 40px 30px;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
        }

        .dashboard-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        }

        .card-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #16C79A 0%, #13a881 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 36px;
            color: white;
            transition: all 0.3s ease;
        }

        .dashboard-card:hover .card-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .card-title {
            font-size: 22px;
            font-weight: 700;
            color: #19456B;
            margin-bottom: 12px;
        }

        .card-description {
            font-size: 14px;
            color: #666;
            line-height: 1.6;
        }

        .welcome-section {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 40px;
        }

        .welcome-section h2 {
            color: #19456B;
            font-size: 24px;
            margin-bottom: 10px;
        }

        .welcome-section p {
            color: #666;
            font-size: 15px;
            line-height: 1.6;
        }

        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .header h1 {
                font-size: 24px;
            }

            .container {
                margin: 30px auto;
            }
        }

        /* CSS */
        .button-6 {
            margin-top: 40px;
            align-items: center;
            background-color: #FFFFFF;
            border: 1px solid rgba(0, 0, 0, 0.1);
            border-radius: .25rem;
            box-shadow: rgba(0, 0, 0, 0.02) 0 1px 3px 0;
            box-sizing: border-box;
            color: rgba(0, 0, 0, 0.85);
            cursor: pointer;
            display: inline-flex;
            font-family: system-ui,-apple-system,system-ui,"Helvetica Neue",Helvetica,Arial,sans-serif;
            font-size: 16px;
            font-weight: 600;
            justify-content: center;
            line-height: 1.25;
            margin: 0;
            min-height: 3rem;
            padding: calc(.875rem - 1px) calc(1.5rem - 1px);
            position: relative;
            text-decoration: none;
            transition: all 250ms;
            user-select: none;
            -webkit-user-select: none;
            touch-action: manipulation;
            vertical-align: baseline;
            width: auto;
        }

        .button-6:hover,
        .button-6:focus {
            border-color: rgba(0, 0, 0, 0.15);
            box-shadow: rgba(0, 0, 0, 0.1) 0 4px 12px;
            color: rgba(0, 0, 0, 0.65);
        }

        .button-6:hover {
            transform: translateY(-1px);
        }

        .button-6:active {
            background-color: #F0F0F1;
            border-color: rgba(0, 0, 0, 0.15);
            box-shadow: rgba(0, 0, 0, 0.06) 0 2px 4px;
            color: rgba(0, 0, 0, 0.65);
            transform: translateY(0);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Bienvenue, Dr. <?php echo htmlspecialchars($_SESSION['username']); ?></h1>
        <p>Tableau de bord du Médecin</p>
        <a href="../../backend/logout.php"><button class="button-6">Déconnexion</button></a>
    </div>

    <div class="container">
        <div class="welcome-section">
            <h2>Espace Médecin</h2>
            <p>Gérez vos consultations, votre planning et vos disponibilités en toute simplicité.</p>
        </div>

        <div class="dashboard-grid">
            <a href="planning_medecin.php" class="dashboard-card">
                <div class="card-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>
                <div class="card-title">Mon Planning</div>
                <div class="card-description">Consulter et gérer votre planning de disponibilité</div>
            </a>

            <a href="mes_consultation.php" class="dashboard-card">
                <div class="card-icon">
                    <i class="fa-solid fa-stethoscope"></i>
                </div>
                <div class="card-title">Mes Consultations</div>
                <div class="card-description">Voir et gérer vos consultations programmées</div>
            </a>

            <a href="mes_patients.php" class="dashboard-card">
                <div class="card-icon">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="card-title">Mes Patients</div>
                <div class="card-description">Accéder à la liste de vos patients et leurs dossiers</div>
            </a>
            <a href="gestion_dossiers_medicaux.php" class="dashboard-card">
                <div class="card-icon">
                    <i class="fa-solid fa-file-medical"></i>
                </div>
                <div class="card-title">Dossier des patients</div>
                <div class="card-description"> Accéder aux dossiers médicaux des patients</div>
            </a>

           

       

           

            <a href="mon_profil.php" class="dashboard-card">
                <div class="card-icon">
                    <i class="fa-solid fa-id-card"></i>
                </div>
                <div class="card-title">Mon Profil</div>
                <div class="card-description">Voir et modifier vos informations personnelles</div>
            </a>
        </div>
    </div>
</body>
</html>