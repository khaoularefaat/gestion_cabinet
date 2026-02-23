<?php
session_start();

// Check if user is logged in as medecin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'medecin') {
    header("Location: ../backend/login.php");
    exit;
}

// Check if medecin_id is set in session
if (!isset($_SESSION['medecin_id'])) {
    die("Erreur: ID du médecin non trouvé dans la session");
}

$medecin_id = $_SESSION['medecin_id'];

$host = "localhost";
$dbname = "clinique";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Get doctor information
$stmt = $pdo->prepare("SELECT nom, specialite FROM medecin WHERE id = ?");
$stmt->execute([$medecin_id]);
$medecin_info = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$medecin_info) {
    die("Médecin non trouvé");
}

// Handle adding new availability
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $date_planning = $_POST['date_planning'];
    $heure_debut = $_POST['heure_debut'];
    $heure_fin = $_POST['heure_fin'];
    
    // Check for overlapping slots
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM planning 
                                  WHERE id_medecin = ? 
                                  AND date_planning = ? 
                                  AND (
                                      (heure_debut <= ? AND heure_fin > ?) OR
                                      (heure_debut < ? AND heure_fin >= ?) OR
                                      (heure_debut >= ? AND heure_fin <= ?)
                                  )");
    $check_stmt->execute([
        $medecin_id, 
        $date_planning, 
        $heure_debut, $heure_debut,
        $heure_fin, $heure_fin,
        $heure_debut, $heure_fin
    ]);
    
    if($check_stmt->fetchColumn() > 0) {
        $error = "Ce créneau chevauche une disponibilité existante !";
    } else {
        $stmt = $pdo->prepare("INSERT INTO planning (id_medecin, date_planning, heure_debut, heure_fin) VALUES (?, ?, ?, ?)");
        $stmt->execute([$medecin_id, $date_planning, $heure_debut, $heure_fin]);
        
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Handle deletion
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Verify this planning belongs to the logged-in doctor
    $check_stmt = $pdo->prepare("SELECT id_medecin FROM planning WHERE id = ?");
    $check_stmt->execute([$id]);
    $planning = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if($planning && $planning['id_medecin'] == $medecin_id) {
        // Check if there are appointments linked to this planning
        $rdv_check = $pdo->prepare("SELECT COUNT(*) FROM rendez_vous WHERE id_planning = ?");
        $rdv_check->execute([$id]);
        
        if($rdv_check->fetchColumn() > 0) {
            $error = "Impossible de supprimer : des rendez-vous sont liés à ce créneau !";
        } else {
            $stmt = $pdo->prepare("DELETE FROM planning WHERE id = ?");
            $stmt->execute([$id]);
            
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }
}

// Get current week
$current_week = isset($_GET['week']) ? $_GET['week'] : date('Y-m-d');
$start_of_week = date('Y-m-d', strtotime('monday this week', strtotime($current_week)));
$week_dates = [];
for ($i = 0; $i < 7; $i++) {
    $week_dates[] = date('Y-m-d', strtotime("+$i days", strtotime($start_of_week)));
}

// Fetch plannings for the logged-in doctor
$stmt = $pdo->prepare("SELECT * FROM planning WHERE id_medecin = ? AND date_planning BETWEEN ? AND ? ORDER BY date_planning, heure_debut");
$stmt->execute([$medecin_id, $week_dates[0], $week_dates[6]]);
$plannings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_slots,
    SUM(TIME_TO_SEC(TIMEDIFF(heure_fin, heure_debut))) / 3600 as total_hours
    FROM planning 
    WHERE id_medecin = ? AND date_planning BETWEEN ? AND ?");
$stmt->execute([$medecin_id, $week_dates[0], $week_dates[6]]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Planning de Disponibilités</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .header-left h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }

        .header-left p {
            opacity: 0.9;
            font-size: 14px;
        }

        .doctor-info {
            background: rgba(255,255,255,0.2);
            padding: 15px;
            border-radius: 10px;
            margin-top: 15px;
        }

        .doctor-info strong {
            display: block;
            font-size: 18px;
        }

        .header-right {
            margin-top: 20px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: white;
            color: #667eea;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .btn-cancel {
            background: #e0e0e0;
            color: #333;
        }

        .calendar-controls {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .date-navigation {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-btn {
            background: #667eea;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s;
        }

        .nav-btn:hover {
            background: #764ba2;
            transform: scale(1.1);
        }

        .current-date {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .stats-info {
            display: flex;
            gap: 15px;
        }

        .stat-badge {
            background: #f0f4ff;
            color: #667eea;
            padding: 10px 20px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: 80px repeat(7, 1fr);
            gap: 0;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .time-column {
            background: #f8f9fa;
            border-right: 2px solid #e0e0e0;
        }

        .day-header {
            text-align: center;
            padding: 20px 10px;
            background: #667eea;
            color: white;
            font-weight: 600;
        }

        .day-header.today {
            background: #764ba2;
        }

        .day-name {
            font-size: 14px;
            margin-bottom: 5px;
        }

        .day-number {
            font-size: 24px;
        }

        .time-slot {
            height: 100px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 12px;
            color: #6b7280;
            padding: 8px;
        }

        .day-content {
            position: relative;
            height: 2400px;
            border-left: 1px solid #e5e7eb;
        }

        .day-column {
            border-right: 1px solid #e5e7eb;
        }

        .availability-slot {
            position: absolute;
            left: 6px;
            right: 6px;
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            border-left: 4px solid #10b981;
            border-radius: 10px;
            padding: 10px;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.2);
            cursor: pointer;
            transition: all 0.3s;
        }

        .availability-slot:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .slot-time {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            font-size: 13px;
            color: #065f46;
            margin-bottom: 5px;
        }

        .delete-slot {
            color: #dc2626;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            transition: all 0.3s;
        }

        .delete-slot:hover {
            background: rgba(220, 38, 38, 0.1);
        }

        .slot-status {
            font-size: 11px;
            color: #059669;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .modal-header {
            padding: 25px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 22px;
            color: #333;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }

        .close-modal:hover {
            color: #333;
        }

        .modal-body {
            padding: 25px;
        }

        .info-box {
            background: #f0f4ff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #667eea;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid #e0e0e0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .error-message {
            background: #fee;
            color: #c00;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c00;
        }

        @media (max-width: 768px) {
            .calendar-grid {
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-left">
                <h1><i class="fas fa-calendar-check"></i> Mon Planning de Disponibilités</h1>
                <p>Définissez vos créneaux de présence au cabinet</p>
                <div class="doctor-info">
                    <strong>Dr. <?php echo htmlspecialchars($medecin_info['nom']); ?></strong>
                    <span><?php echo htmlspecialchars($medecin_info['specialite']); ?></span>
                </div>
            </div>
            <div class="header-right">
                <button class="btn btn-primary" onclick="openModal()">
                    <i class="fas fa-plus"></i> Ajouter une Disponibilité
                </button>
                <a href="dashboard.php" class="btn btn-cancel" style="text-decoration: none; margin-left: 10px;">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
            </div>
        </div>

        <?php if(isset($error)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="calendar-controls">
            <div class="date-navigation">
                <a href="?week=<?php echo date('Y-m-d', strtotime('-7 days', strtotime($start_of_week))); ?>" class="nav-btn">
                    <i class="fas fa-chevron-left"></i>
                </a>
                <div class="current-date">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('d M Y', strtotime($start_of_week)) . ' - ' . date('d M Y', strtotime($week_dates[6])); ?>
                </div>
                <a href="?week=<?php echo date('Y-m-d', strtotime('+7 days', strtotime($start_of_week))); ?>" class="nav-btn">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </div>
            <div class="stats-info">
                <div class="stat-badge">
                    <i class="fas fa-clock"></i> <?php echo round($stats['total_hours'], 1); ?>h cette semaine
                </div>
                <div class="stat-badge">
                    <i class="fas fa-check-circle"></i> <?php echo $stats['total_slots']; ?> créneaux définis
                </div>
            </div>
        </div>

        <div class="calendar-grid">
            <div class="time-column">
                <div class="day-header" style="height: 90px;"></div>
                <?php for ($hour = 0; $hour <= 23; $hour++): ?>
                    <div class="time-slot"><?php echo sprintf('%02d:00', $hour); ?></div>
                <?php endfor; ?>
            </div>

            <?php 
            $days_fr = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
            foreach ($week_dates as $index => $date): 
                $is_today = $date === date('Y-m-d');
            ?>
            <div class="day-column">
                <div class="day-header <?php echo $is_today ? 'today' : ''; ?>">
                    <div class="day-name"><?php echo $days_fr[$index]; ?></div>
                    <div class="day-number"><?php echo date('d', strtotime($date)); ?></div>
                </div>
                <div class="day-content">
                    <?php 
                    foreach ($plannings as $planning) {
                        if ($planning['date_planning'] === $date) {
                            $start_hour = (int)substr($planning['heure_debut'], 0, 2);
                            $start_min = (int)substr($planning['heure_debut'], 3, 2);
                            $end_hour = (int)substr($planning['heure_fin'], 0, 2);
                            $end_min = (int)substr($planning['heure_fin'], 3, 2);
                            
                            $top = ($start_hour * 100) + ($start_min / 60 * 100);
                            $duration_hours = ($end_hour - $start_hour) + (($end_min - $start_min) / 60);
                            $height = $duration_hours * 100;
                    ?>
                    <div class="availability-slot" style="top: <?php echo $top; ?>px; height: <?php echo $height; ?>px;">
                        <div class="slot-time">
                            <span>
                                <i class="fas fa-clock"></i>
                                <?php echo substr($planning['heure_debut'], 0, 5); ?> - <?php echo substr($planning['heure_fin'], 0, 5); ?>
                            </span>
                            <a href="?delete=<?php echo $planning['id']; ?>" 
                               onclick="return confirm('Voulez-vous vraiment supprimer cette disponibilité ?')" 
                               class="delete-slot">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                        <div class="slot-status">
                            <i class="fas fa-check-circle"></i>
                            Disponible
                        </div>
                    </div>
                    <?php 
                        }
                    } 
                    ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="modal" id="availabilityModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-calendar-plus"></i> Ajouter une Disponibilité</h2>
                <button class="close-modal" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="info-box">
                        <p>
                            <i class="fas fa-info-circle"></i>
                            Définissez vos créneaux de présence au cabinet. Ces plages horaires indiqueront quand vous êtes disponible pour recevoir des patients.
                        </p>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-calendar-day"></i> Date</label>
                        <input type="date" name="date_planning" required min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Heure de début</label>
                            <input type="time" name="heure_debut" value="09:00" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Heure de fin</label>
                            <input type="time" name="heure_fin" value="12:00" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel" onclick="closeModal()">
                        <i class="fas fa-times"></i> Annuler
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('availabilityModal').classList.add('show');
        }

        function closeModal() {
            document.getElementById('availabilityModal').classList.remove('show');
        }

        window.onclick = function(event) {
            const modal = document.getElementById('availabilityModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>