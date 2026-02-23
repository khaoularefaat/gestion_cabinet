<?php
session_start();
include "../../backend/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../backend/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $id_medecin = $_POST['id_medecin'];
    $date_planning = $_POST['date_planning'];
    $heure_debut = $_POST['heure_debut'];
    $heure_fin = $_POST['heure_fin'];
    
    $stmt = $pdo->prepare("INSERT INTO planning (id_medecin, date_planning, heure_debut, heure_fin) VALUES (?, ?, ?, ?)");
    $stmt->execute([$id_medecin, $date_planning, $heure_debut, $heure_fin]);
    
    header("Location: " . $_SERVER['PHP_SELF'] . "?specialite=" . $_POST['specialite'] . "&id_medecin=" . $id_medecin . "&week=" . ($_GET['week'] ?? date('Y-m-d')));
    exit();
}

if (isset($_GET['delete']) && isset($_GET['id_medecin'])) {
    $id = $_GET['delete'];
    $id_medecin = $_GET['id_medecin'];
    $stmt = $pdo->prepare("DELETE FROM planning WHERE id = ? AND id_medecin = ?");
    $stmt->execute([$id, $id_medecin]);
    
    header("Location: " . $_SERVER['PHP_SELF'] . "?specialite=" . $_GET['specialite'] . "&id_medecin=" . $id_medecin . "&week=" . ($_GET['week'] ?? date('Y-m-d')));
    exit();
}

$stmt = $pdo->query("SELECT DISTINCT specialite FROM medecin ORDER BY specialite");
$specialites = $stmt->fetchAll(PDO::FETCH_COLUMN);

$selected_specialite = $_GET['specialite'] ?? '';
$selected_medecin = $_GET['id_medecin'] ?? '';
$medecins = [];
$medecin_info = null;
$plannings = [];
$stats = ['total_slots' => 0, 'total_hours' => 0];

if ($selected_specialite) {
    $stmt = $pdo->prepare("SELECT id, nom, specialite FROM medecin WHERE specialite = ? ORDER BY nom");
    $stmt->execute([$selected_specialite]);
    $medecins = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($selected_medecin) {
    $stmt = $pdo->prepare("SELECT nom, specialite FROM medecin WHERE id = ?");
    $stmt->execute([$selected_medecin]);
    $medecin_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $current_week = isset($_GET['week']) ? $_GET['week'] : date('Y-m-d');
    $start_of_week = date('Y-m-d', strtotime('monday this week', strtotime($current_week)));
    $week_dates = [];
    for ($i = 0; $i < 7; $i++) {
        $week_dates[] = date('Y-m-d', strtotime("+$i days", strtotime($start_of_week)));
    }
    
    $stmt = $pdo->prepare("SELECT * FROM planning WHERE id_medecin = ? AND date_planning BETWEEN ? AND ? ORDER BY date_planning, heure_debut");
    $stmt->execute([$selected_medecin, $week_dates[0], $week_dates[6]]);
    $plannings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT 
        COUNT(*) as total_slots,
        SUM(TIME_TO_SEC(TIMEDIFF(heure_fin, heure_debut))) / 3600 as total_hours
        FROM planning 
        WHERE id_medecin = ? AND date_planning BETWEEN ? AND ?");
    $stmt->execute([$selected_medecin, $week_dates[0], $week_dates[6]]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Planning </title>
      <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
    <!-- css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/planning.css">
    <style>
        .search-section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .search-title {
            font-size: 20px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .search-form {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 20px;
            align-items: end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: 500;
            color: #374151;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .form-group select {
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            background: white;
        }
        
        .form-group select:focus {
            outline: none;
            border-color: #3b82f6;
        }
        
        .btn-search {
            padding: 12px 30px;
            background: #16C79A;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-search:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }
        
        .medecin-info-banner {
            background: linear-gradient(135deg, #11698E 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .medecin-info-left h2 {
            margin: 0 0 5px 0;
            font-size: 24px;
        }
        
        .medecin-info-left p {
            margin: 0;
            opacity: 0.9;
        }
        
        .time-slot {
            height: 100px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 12px;
            color: #6b7280;
            padding-top: 4px;
            box-sizing: border-box;
        }

        .day-content {
            position: relative;
            height: 2400px;
            border-left: 1px solid #e5e7eb;
        }

        .availability-slot {
            position: absolute;
            left: 6px;
            right: 6px;
            background: #d1fae5;
            border-left: 4px solid #10b981;
            border-radius: 10px;
            padding: 8px;
            box-sizing: border-box;
        }

        .day-column {
            border-right: 1px solid #e5e7eb;
        }

        .calendar-grid {
            grid-template-columns: 80px repeat(7, 1fr);
        }
        
        .no-planning {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }
        
        .no-planning i {
            font-size: 64px;
            margin-bottom: 20px;
            color: #d1d5db;
        }
        
        .no-planning h3 {
            font-size: 20px;
            margin-bottom: 10px;
        }
        .btn-accueil{
    display:inline-flex;
    align-items:center;
    gap:8px;
    background:#11698E;
    color:white;
    padding:10px 16px;
    border-radius:10px;
    text-decoration:none;
    font-weight:600;
    transition:0.3s;
}
.btn-accueil:hover{
    background:#19456B;
}

    </style>
</head>
<body>
    
    <div class="container">
        <div class="header">
            <div class="header-left">
                <h1><i class="fas fa-user-md"></i> Gestion Planning</h1>
                <p>Consultez et gérez les plannings de disponibilité des médecins</p>
                <a href="dashboard.php" class="btn-accueil">
    <i class="fa fa-home"></i> Accueil
</a>

            </div>
          
        </div>

        <div class="search-section">
            <div class="search-title">
                <i class="fas fa-search"></i>
                Rechercher un planning médecin
            </div>
            <form method="GET" class="search-form" id="searchForm">
                <div class="form-group">
                    <label><i class="fas fa-stethoscope"></i> Spécialité</label>
                    <select name="specialite" id="specialite" required onchange="this.form.submit()">
                        <option value="">-- Sélectionner une spécialité --</option>
                        <?php foreach ($specialites as $spec): ?>
                            <option value="<?php echo htmlspecialchars($spec); ?>" 
                                    <?php echo $selected_specialite === $spec ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($spec); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user-doctor"></i> Médecin</label>
                    <select name="id_medecin" id="id_medecin" required <?php echo empty($medecins) ? 'disabled' : ''; ?>>
                        <option value="">-- Sélectionner un médecin --</option>
                        <?php foreach ($medecins as $med): ?>
                            <option value="<?php echo $med['id']; ?>" 
                                    <?php echo $selected_medecin == $med['id'] ? 'selected' : ''; ?>>
                                Dr. <?php echo htmlspecialchars($med['nom']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                <button type="submit" class="btn-search" <?php echo empty($medecins) ? 'disabled' : ''; ?>>
                    <i class="fas fa-search"></i>
                    Rechercher
                    
                </button>
                        </div>
            </form>
        </div>

        <?php if ($medecin_info): ?>
        <div class="medecin-info-banner">
            <div class="medecin-info-left">
                <h2><i class="fas fa-user-doctor"></i> Dr. <?php echo htmlspecialchars($medecin_info['nom']); ?></h2>
                <p><i class="fas fa-stethoscope"></i> <?php echo htmlspecialchars($medecin_info['specialite']); ?></p>
            </div>
            <button class="btn btn-primary" onclick="openModal()">
                <i class="fas fa-plus"></i> Ajouter une Disponibilité
            </button>
        </div>

        <div class="calendar-controls">
            <div class="date-navigation">
                <a href="?specialite=<?php echo urlencode($selected_specialite); ?>&id_medecin=<?php echo $selected_medecin; ?>&week=<?php echo date('Y-m-d', strtotime('-7 days', strtotime($start_of_week))); ?>" class="nav-btn">
                    <i class="fas fa-chevron-left"></i>
                </a>
                <div class="current-date">
                    <i class="fas fa-calendar"></i>
                    <?php echo strftime('%d %B, %Y', strtotime($start_of_week)); ?>
                </div>
                <a href="?specialite=<?php echo urlencode($selected_specialite); ?>&id_medecin=<?php echo $selected_medecin; ?>&week=<?php echo date('Y-m-d', strtotime('+7 days', strtotime($start_of_week))); ?>" class="nav-btn">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </div>
            <div class="stats-info">
                <div class="stat-badge">
                    <i class="fas fa-clock"></i> <?php echo round($stats['total_hours'] ?? 0, 1); ?>h cette semaine
                </div>
                <div class="stat-badge">
                    <i class="fas fa-check-circle"></i> <?php echo $stats['total_slots'] ?? 0; ?> créneaux définis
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
                            <a href="?specialite=<?php echo urlencode($selected_specialite); ?>&id_medecin=<?php echo $selected_medecin; ?>&delete=<?php echo $planning['id']; ?>&week=<?php echo $current_week; ?>" 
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
        <?php else: ?>
        <div class="no-planning">
            <i class="fas fa-calendar-xmark"></i>
            <h3>Aucun planning sélectionné</h3>
            <p>Veuillez sélectionner une spécialité et un médecin pour afficher son planning</p>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($medecin_info): ?>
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
                <input type="hidden" name="id_medecin" value="<?php echo $selected_medecin; ?>">
                <input type="hidden" name="specialite" value="<?php echo htmlspecialchars($selected_specialite); ?>">
                <div class="modal-body">
                    <div class="info-box">
                        <p>
                            <i class="fas fa-info-circle"></i>
                            Vous ajoutez une disponibilité pour Dr. <?php echo htmlspecialchars($medecin_info['nom']); ?> (<?php echo htmlspecialchars($medecin_info['specialite']); ?>)
                        </p>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-calendar-day"></i> Date</label>
                        <input type="date" name="date_planning" required>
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
    <?php endif; ?>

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