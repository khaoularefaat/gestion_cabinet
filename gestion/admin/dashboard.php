<?php
session_start();
include "../../backend/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../backend/login.php");
    exit;
}

// Get statistics
$stats = [];

// Total médecins
$stmt = $pdo->query("SELECT COUNT(*) FROM medecin");
$stats['total_medecins'] = $stmt->fetchColumn();

// Total patients
$stmt = $pdo->query("SELECT COUNT(*) FROM patient");
$stats['total_patients'] = $stmt->fetchColumn();

// Total rendez-vous
$stmt = $pdo->query("SELECT COUNT(*) FROM rendez_vous");
$stats['total_rdv'] = $stmt->fetchColumn();

// Rendez-vous en attente
$stmt = $pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE statut = 'en_attente'");
$stats['rdv_attente'] = $stmt->fetchColumn();

// Rendez-vous aujourd'hui
$stmt = $pdo->prepare("SELECT COUNT(*) FROM rendez_vous r 
                       LEFT JOIN planning p ON r.id_planning = p.id 
                       WHERE p.date_planning = CURDATE() OR r.autre_date = CURDATE()");
$stmt->execute();
$stats['rdv_today'] = $stmt->fetchColumn();
// ================= CHIFFRE D'AFFAIRES TOTAL =================
$stmt = $pdo->query("
    SELECT
       
        IFNULL((SELECT SUM(prix_visite) FROM rendez_vous WHERE statut = 'completer'), 0)
    AS chiffre_affaires
");
$stats['chiffre_affaires'] = $stmt->fetchColumn();

// Recent appointments
$stmt = $pdo->query("SELECT 
    r.id, r.statut, r.autre_date,
    p.nom as patient_nom, p.prenom as patient_prenom,
    m.nom as medecin_nom, m.specialite,
    pl.date_planning, pl.heure_debut
    FROM rendez_vous r
    INNER JOIN patient p ON r.id_patient = p.id
    INNER JOIN medecin m ON r.id_medecin = m.id
    LEFT JOIN planning pl ON r.id_planning = pl.id
    ORDER BY r.id DESC
    LIMIT 5");
$recent_rdv = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Gestion Clinique</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Nunito", sans-serif;
        }

        body {
            background: linear-gradient(135deg, #F8F1F1 0%, #e8e8e8 100%);
            min-height: 100vh;
        }
.stat-icon.gold {
    background: linear-gradient(135deg, #FFD700 0%, #FF8C00 100%);
}

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 280px;
            background: #19456B;
            padding: 30px 20px;
            box-shadow: 4px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
        }

        .logo {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(255,255,255,0.1);
        }

        .logo i {
            font-size: 48px;
            color: #16C79A;
            margin-bottom: 10px;
        }

        .logo h2 {
            color: white;
            font-size: 22px;
            font-weight: 700;
        }

        .logo p {
            color: #16C79A;
            font-size: 14px;
            margin-top: 5px;
        }

        .nav-menu {
            list-style: none;
        }

        .nav-item {
            margin-bottom: 10px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s;
            font-weight: 500;
        }

        .nav-link:hover, .nav-link.active {
            background: #16C79A;
            transform: translateX(5px);
        }

        .nav-link i {
            font-size: 20px;
            margin-right: 15px;
            width: 25px;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
        }

        .top-bar {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .welcome {
            flex: 1;
        }

        .welcome h1 {
            color: #19456B;
            font-size: 28px;
            margin-bottom: 5px;
        }

        .welcome p {
            color: #11698E;
            font-size: 14px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            background: #16C79A;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            font-weight: 700;
        }

        .logout-btn {
            padding: 10px 20px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .logout-btn:hover {
            background: #c82333;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: white;
        }

        .stat-icon.blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-icon.green { background: linear-gradient(135deg, #16C79A 0%, #11698E 100%); }
        .stat-icon.orange { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .stat-icon.purple { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .stat-icon.red { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }

        .stat-info h3 {
            color: #19456B;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-info p {
            color: #11698E;
            font-size: 14px;
            font-weight: 500;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #F8F1F1;
        }

        .card-title {
            font-size: 20px;
            font-weight: 700;
            color: #19456B;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .view-all {
            color: #16C79A;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }

        .view-all:hover {
            color: #11698E;
        }

        .rdv-item {
            padding: 15px;
            border-left: 4px solid #16C79A;
            background: #F8F1F1;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .rdv-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .patient-name {
            font-weight: 700;
            color: #19456B;
            font-size: 16px;
        }

        .rdv-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-en_attente { background: #ffc107; color: #000; }
        .status-confirmee { background: #16C79A; color: white; }

        .rdv-details {
            display: flex;
            gap: 20px;
            color: #11698E;
            font-size: 13px;
        }

        .rdv-details span {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .quick-actions {
            display: grid;
            gap: 15px;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s;
            font-weight: 600;
        }

        .action-btn:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .action-btn:nth-child(2) {
            background: linear-gradient(135deg, #16C79A 0%, #11698E 100%);
        }

        .action-btn:nth-child(3) {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .action-btn i {
            font-size: 24px;
        }

        @media (max-width: 1200px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo">
            <i class="fas fa-hospital"></i>
            <h2>Cabinet Admin</h2>
            <p>Système de gestion</p>
        </div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
            <a href="configuration.php" class="nav-link">
                <i class="fas fa-cogs"></i> <!-- icône pour configuration -->
                <span>Configuration</span>
            </a>
            </li>

            <li class="nav-item">
                <a href="gerer_medecins.php" class="nav-link">
                    <i class="fas fa-user-doctor"></i>
                    <span>Gérer Médecins</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="gerer_patients.php" class="nav-link">
                    <i class="fas fa-user-injured"></i>
                    <span>Gérer Patients</span>
                </a>
            </li>
             <li class="nav-item">
                <a href="gerer_employeur.php" class="nav-link">
                    <i class="fas fa-users"></i>
                    <span>Gérer Employeurs</span>
                </a>
            </li>
            
             <li class="nav-item">
                <a href="gestion_dossiers_medicaux.php" class="nav-link">
                    <i class="fa-solid fa-file-medical"></i>
                    <span>Dossier du patient</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="statistiques.php" class="nav-link">
                    <i class="fas fa-chart-line"></i>
                    <span>Statistiques</span>
                </a>
            </li>
                        <li class="nav-item">
                <a href="consultation.php" class="nav-link">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Consultation</span>
                </a>
            </li>

           
            <li class="nav-item">
                <a href="planning_medecin_chef.php" class="nav-link">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Planning</span>
                </a>
            </li>
      <li class="nav-item">
                <a href="ca_medecin.php" class="nav-link">
                    <i class="fas fa-coins"></i>
                    <span> CA par médecin</span>
                </a>
            </li>
             <li class="nav-item">
                <a href="gerer_salaire.php" class="nav-link">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Gestion des Salaires</span>
                </a>
            </li>
            
        </ul>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div class="welcome">
                <h1>Bienvenue, <?php echo htmlspecialchars($_SESSION['admin_nom'] ?? 'Admin'); ?> 👋</h1>
                <p>Voici un aperçu de votre cabinet aujourd'hui</p>
            </div>
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['admin_nom'] ?? 'A', 0, 1)); ?>
                </div>
                <a href="../../backend/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>

        <div class="stats-grid">
            <a href=comparaison.php style=" text-decoration: none;">
            <div class="stat-card">
    <div class="stat-icon gold">
        <i class="fas fa-coins"></i>
    </div>
    
    <div class="stat-info">
        <h3><?php echo number_format($stats['chiffre_affaires'], 2); ?> DH</h3>
        <p>Chiffre d'affaires total</p>
    </div>
</div>
    </a>

            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-user-doctor"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_medecins']; ?></h3>
                    <p>Médecins actifs</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-user-injured"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_patients']; ?></h3>
                    <p>Patients enregistrés</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_rdv']; ?></h3>
                    <p>Total rendez-vous</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['rdv_attente']; ?></h3>
                    <p>En attente</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon red">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['rdv_today']; ?></h3>
                    <p>Rendez-vous aujourd'hui</p>
                </div>
            </div>
        </div>

        <div class="content-grid">
  

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-bolt"></i>
                        Actions rapides
                    </h2>
                </div>
                <div class="quick-actions">
                    <a href="gerer_medecins.php?action=add" class="action-btn">
                        <i class="fas fa-user-plus"></i>
                        <span>Ajouter un médecin</span>
                    </a>
                    <a href="gerer_patients.php?action=add" class="action-btn">
                        <i class="fas fa-user-plus"></i>
                        <span>Ajouter un patient</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>