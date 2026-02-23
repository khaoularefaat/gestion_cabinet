<?php

session_start();
include '../../backend/db.php';

// Only medecin_chef can access
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin_service') {
    header("Location: ../login.php");
    exit;
}
$host = "localhost";


$stmt_patients = $pdo->query("SELECT COUNT(*) as total FROM patient");
$total_patients = $stmt_patients->fetch()['total'];

$stmt_rdv = $pdo->query("SELECT COUNT(*) as total FROM rendez_vous");
$total_rdv = $stmt_rdv->fetch()['total'];


?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Rendez-vous</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/planning.css">
      <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
    <!-- css -->
    <style>
        

        .container {
            min-height: 93vh;
            padding-bottom: 50px;
        }
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 30px;
            padding: 0 20px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .card-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }

        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-right: 15px;
        }

        .card-patients .card-icon {
            background: #11698E;
        }

        .card-rdv .card-icon {
            background: #19456B;
        }

        .card-urgences .card-icon {
            background: #16C79A;
        }

        .card-info h3 {
            margin: 0;
            font-size: 14px;
            color: #666;
            font-weight: 500;
        }

        .card-info .card-number {
            font-size: 28px;
            font-weight: bold;
            color: #333;
            margin-top: 5px;
        }

        .card-footer {
            margin-top: 20px;
        }

        .btn-voir {
            display: inline-flex;
            align-items: center;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .card-patients .btn-voir {
            background: #11698E;
            color: white;
        }

        .card-patients .btn-voir:hover {
            background: #0d5470;
        }

        .card-rdv .btn-voir {
            background: #19456B;
            color: white;
        }

        .card-rdv .btn-voir:hover {
            background: #123350;
        }

        .card-urgences .btn-voir {
            background: #16C79A;
            color: white;
        }

        .card-urgences .btn-voir:hover {
            background: #12a67d;
        }

        .btn-voir i {
            margin-left: 8px;
        }
        .btn-logout {
            display: inline-block;
            padding: 10px 20px;
            color: #fff;               
            background-color: #11698E; 
            border: 2px solid #fff;    
            border-radius: 5px;        
            text-decoration: none;     
            font-weight: bold;
            font-size: 16px;
            transition: all 0.3s ease;
            margin-left: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-left">
                <h1><i class="fas fa-clinic-medical"></i> Dashboard cabinet</h1>
            </div>
             <a href="../../backend/logout.php" class="btn-logout">Déconnexion</a>
        </div>

        <div class="dashboard-cards">
            <div class="card card-patients">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-user-injured"></i>
                    </div>
                    <div class="card-info">
                        <h3>Total Patients</h3>
                        <div class="card-number"><?php echo $total_patients; ?></div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="patients.php" class="btn-voir">
                        Voir les patients
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="card card-rdv">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="card-info">
                        <h3>Rendez-vous</h3>
                        <div class="card-number"><?php echo $total_rdv; ?></div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="rendez_vous.php" class="btn-voir">
                        Voir les rendez-vous
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

           
            
            <div class="card card-urgences">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fa-solid fa-stethoscope"></i>
                    </div>
                    <div class="card-info">
                        <h3>Consultations</h3>
                        <div class="card-number"><?php echo $total_rdv; ?></div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="consultation.php" class="btn-voir">
                        Voir les Consultations
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>