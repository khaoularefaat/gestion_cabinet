<?php
session_start();
include '../../backend/db.php';

// Only medecin_chef can access
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin_service') {
    header("Location: ../login.php");
    exit;
}

$filter_search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_specialite = isset($_GET['specialite']) ? $_GET['specialite'] : '';
$filter_medecin = isset($_GET['medecin']) ? $_GET['medecin'] : '';
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';
$filter_statut = isset($_GET['statut']) ? $_GET['statut'] : '';

$sql = "SELECT 
    r.id as rdv_id,
    r.autre_date,
    r.statut,
    r.heure_selectionnee as heure,
    p.nom as patient_nom,
    p.prenom as patient_prenom,
    p.CIN as patient_cin,
    p.telephone as patient_tel,
    p.email as patient_email,
    p.adresse as patient_adresse,
    m.nom as medecin_nom,
    m.specialite as medecin_specialite,
    pl.heure_debut,
    pl.heure_fin,
    pl.date_planning
FROM rendez_vous r
INNER JOIN patient p ON r.id_patient = p.id
INNER JOIN medecin m ON r.id_medecin = m.id
LEFT JOIN planning pl ON r.id_planning = pl.id
WHERE 1=1";

$params = [];

if (!empty($filter_search)) {
    $sql .= " AND (p.CIN LIKE :search1 OR p.nom LIKE :search2 OR p.prenom LIKE :search3)";
    $params[':search1'] = "%$filter_search%";
    $params[':search2'] = "%$filter_search%";
    $params[':search3'] = "%$filter_search%";
}

if (!empty($filter_specialite)) {
    $sql .= " AND m.specialite = :specialite";
    $params[':specialite'] = $filter_specialite;
}

if (!empty($filter_medecin)) {
    $sql .= " AND r.id_medecin = :medecin";
    $params[':medecin'] = $filter_medecin;
}

if (!empty($filter_date)) {
    $sql .= " AND (pl.date_planning = :date OR r.autre_date = :date2)";
    $params[':date'] = $filter_date;
    $params[':date2'] = $filter_date;
}

if (!empty($filter_statut)) {
    $sql .= " AND r.statut = :statut";
    $params[':statut'] = $filter_statut;
}

$sql .= " ORDER BY 
    CASE 
        WHEN r.autre_date IS NOT NULL THEN r.autre_date 
        ELSE pl.date_planning 
    END DESC,
    CASE 
        WHEN r.heure_selectionnee IS NOT NULL THEN r.heure_selectionnee 
        ELSE pl.heure_debut 
    END ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rendez_vous = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique specialites
$stmt_specialites = $pdo->query("SELECT DISTINCT specialite FROM medecin WHERE specialite IS NOT NULL ORDER BY specialite");
$specialites = $stmt_specialites->fetchAll(PDO::FETCH_COLUMN);

// Get all medecins
$stmt_medecins = $pdo->query("SELECT id, nom, specialite FROM medecin ORDER BY nom");
$tous_medecins = $stmt_medecins->fetchAll(PDO::FETCH_ASSOC);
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
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-left {
            flex: 1;
        }

        .header h1 {
            color: #19456B;
            font-size: 24px;
            margin-bottom: 5px;
        }

        .header p {
            color: #11698E;
            font-size: 14px;
        }

        .filter-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .filter-title {
            font-size: 18px;
            font-weight: 600;
            color: #19456B;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            font-size: 14px;
            font-weight: 500;
            color: #19456B;
            margin-bottom: 8px;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 10px 15px;
            border: 1px solid #11698E;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #16C79A;
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .btn-filter {
            padding: 10px 25px;
            background: #16C79A;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: background 0.3s;
        }
        
        .btn-filter:hover {
            background: #11698E;
        }
        
        .btn-reset {
            padding: 10px 25px;
            background: #11698E;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: background 0.3s;
        }
        
        .btn-reset:hover {
            background: #19456B;
        }
        
        .table-container {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .table-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .rdv-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }
        
        .rdv-table thead {
            background: #19456B;
            color: white;
        }
        
        .rdv-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
        }
        
        .rdv-table tbody tr {
            border-bottom: 1px solid #F8F1F1;
            transition: background 0.2s;
        }
        
        .rdv-table tbody tr:hover {
            background: #F8F1F1;
        }
        
        .rdv-table td {
            padding: 15px;
            font-size: 14px;
            color: #19456B;
            white-space: nowrap;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .status-en_attente {
            background: #ffc107;
            color: #000;
        }
        
        .status-confirmee {
            background: #16C79A;
            color: white;
        }
        
        .status-annulee {
            background: #dc3545;
            color: white;
        }

        .status-refuser {
            background: #6c757d;
            color: white;
        }

        .status-completer {
            background: #007bff;
            color: white;
        }
        
        .type-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
        }

        .type-visite {
            background: #e3f2fd;
            color: #1976d2;
        }

        .type-operation {
            background: #fff3e0;
            color: #f57c00;
        }

        .type-urgence {
            background: #ffebee;
            color: #c62828;
        }

        .no-results {
            text-align: center;
            padding: 40px;
            color: #11698E;
            font-size: 16px;
        }
        
        .result-count {
            padding: 15px 25px;
            background: #F8F1F1;
            color: #19456B;
            font-weight: 500;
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
        }

        .btn-logout:hover {
            background-color: #19456B;
        }

        .patient-id {
            background: #16C79A;
            color: white;
            padding: 4px 10px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 12px;
        }

        .date-highlight {
            background: #fff3cd;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .filter-section {
                padding: 15px;
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-buttons {
                flex-direction: column;
            }
            
            .btn-filter,
            .btn-reset {
                width: 100%;
            }
            
            .header {
                flex-direction: column;
                text-align: center;
            }

            .header h1 {
                font-size: 20px;
            }
            
            .header p {
                font-size: 14px;
            }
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
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-left">
                <h1><i class="fas fa-calendar-alt"></i> Gestion des Rendez-vous</h1>
                <p>Consultez et filtrez tous les rendez-vous du cabinet</p>
                <a href="accueil.php" class="btn-accueil">
                    <i class="fa fa-home"></i> Accueil
                </a>
            </div>
            
        </div>

        <div class="filter-section">
            <div class="filter-title">
                <i class="fas fa-filter"></i> Filtrer les rendez-vous
            </div>
            <form method="GET" action="">
                <div class="filter-grid">
                     <div class="filter-group">
    <label for="search"><i class="fas fa-search"></i> Rechercher Patient</label>
    <input type="text" id="search" name="search" placeholder="Nom, Prénom ou CIN" value="<?php echo htmlspecialchars($filter_search); ?>">
</div>
                    
                    <div class="filter-group">
                        <label for="specialite"><i class="fas fa-stethoscope"></i> Spécialité</label>
                        <select id="specialite" name="specialite">
                            <option value="">-- Toutes les spécialités --</option>
                            <?php foreach($specialites as $spec): ?>
                                <option value="<?php echo htmlspecialchars($spec); ?>" <?php echo $filter_specialite == $spec ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($spec); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="medecin"><i class="fas fa-user-doctor"></i> Médecin</label>
                        <select id="medecin" name="medecin">
                            <option value="">-- Tous les médecins --</option>
                            <?php foreach($tous_medecins as $med): ?>
                                <option value="<?php echo $med['id']; ?>" <?php echo $filter_medecin == $med['id'] ? 'selected' : ''; ?>>
                                    Dr. <?php echo htmlspecialchars($med['nom']); ?> (<?php echo htmlspecialchars($med['specialite']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="date"><i class="fas fa-calendar"></i> Date</label>
                        <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>">
                    </div>

                    <div class="filter-group">
                        <label for="statut"><i class="fas fa-info-circle"></i> Statut</label>
                        <select id="statut" name="statut">
                            <option value="">-- Tous les statuts --</option>
                            <option value="en_attente" <?php echo $filter_statut == 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                            <option value="confirmee" <?php echo $filter_statut == 'confirmee' ? 'selected' : ''; ?>>Confirmée</option>
                            <option value="annulee" <?php echo $filter_statut == 'annulee' ? 'selected' : ''; ?>>Annulée</option>
                            <option value="refuser" <?php echo $filter_statut == 'refuser' ? 'selected' : ''; ?>>Refusée</option>
                            <option value="completer" <?php echo $filter_statut == 'completer' ? 'selected' : ''; ?>>Complétée</option>
                        </select>
                    </div>
                </div>
                
                <div class="filter-buttons">
                    <button type="submit" class="btn-filter">
                        <i class="fas fa-search"></i> Filtrer
                    </button>
                    <button type="button" class="btn-reset" onclick="window.location.href='<?php echo $_SERVER['PHP_SELF']; ?>'">
                        <i class="fas fa-redo"></i> Réinitialiser
                    </button>
                </div>
            </form>
        </div>

        <div class="table-container">
            <div class="result-count">
                <i class="fas fa-list"></i> <?php echo count($rendez_vous); ?> rendez-vous trouvé(s)
            </div>
            <?php if (count($rendez_vous) > 0): ?>
                <div class="table-wrapper">
                    <table class="rdv-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th><i class="fas fa-user-injured"></i> Patient</th>
                                <th><i class="fas fa-id-card"></i> CIN</th>
                                <th><i class="fas fa-phone"></i> Téléphone</th>
                                <th><i class="fas fa-user-doctor"></i> Médecin</th>
                                <th><i class="fas fa-stethoscope"></i> Spécialité</th>
                                <th><i class="fas fa-calendar"></i> Date</th>
                                <th><i class="fas fa-clock"></i> Heure</th>
                                <th><i class="fas fa-tag"></i> Type</th>
                                <th><i class="fas fa-info-circle"></i> Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rendez_vous as $rdv): ?>
                                <tr>
                                    <td>
                                        <span class="patient-id">#<?php echo htmlspecialchars($rdv['rdv_id']); ?></span>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($rdv['patient_nom'] . ' ' . $rdv['patient_prenom']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($rdv['patient_cin']) ?: '-'; ?></td>
                                    <td><?php echo htmlspecialchars($rdv['patient_tel']); ?></td>
                                    <td><strong>Dr. <?php echo htmlspecialchars($rdv['medecin_nom']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($rdv['medecin_specialite']); ?></td>
                                    <td>
                                        <?php 
                                        $display_date = $rdv['autre_date'] ?: $rdv['date_planning'];
                                        if($rdv['autre_date']) {
                                            echo '<span class="date-highlight" title="Date proposée par le patient">';
                                            echo date('d/m/Y', strtotime($display_date));
                                            echo ' <i class="fas fa-user-clock"></i></span>';
                                        } else {
                                            echo date('d/m/Y', strtotime($display_date));
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo $rdv['heure'] ? date('H:i', strtotime($rdv['heure'])) : ($rdv['heure_debut'] ? date('H:i', strtotime($rdv['heure_debut'])) : '-'); ?></td>
                                    <td>visite
                                      
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $rdv['statut']; ?>">
                                            <?php 
                                            $statuts = [
                                                'en_attente' => 'En attente',
                                                'confirmee' => 'Confirmée',
                                                'annulee' => 'Annulée',
                                                'refuser' => 'Refusée',
                                                'completer' => 'Complétée'
                                            ];
                                            echo $statuts[$rdv['statut']] ?? ucfirst($rdv['statut']);
                                            ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; color: #11698E;"></i>
                    <p>Aucun rendez-vous trouvé avec ces critères</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>