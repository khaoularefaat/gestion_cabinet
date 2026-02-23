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

// Database connection
$host = 'localhost';
$dbname = 'gestion_clinique';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Handle patient update
if(isset($_POST['update_patient'])) {
    $patient_id = $_POST['patient_id'];
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $cin = $_POST['cin'];
    $telephone = $_POST['telephone'];
    $email = $_POST['email'];
    $adresse = $_POST['adresse'];
    
    $stmt = $pdo->prepare("UPDATE patient SET 
        nom = ?, prenom = ?, CIN = ?, telephone = ?, email = ?, adresse = ?
        WHERE id = ?");
    
    if($stmt->execute([$nom, $prenom, $cin, $telephone, $email, $adresse, $patient_id])) {
        $success_msg = "Patient mis à jour avec succès !";
    } else {
        $error_msg = "Erreur lors de la mise à jour du patient.";
    }
}

// Handle adding new patient
if(isset($_POST['add_patient'])) {
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $cin = $_POST['cin'];
    $telephone = $_POST['telephone'];
    $email = $_POST['email'];
    $adresse = $_POST['adresse'];
    
    $stmt = $pdo->prepare("INSERT INTO patient 
        (nom, prenom, CIN, telephone, email, adresse) 
        VALUES (?, ?, ?, ?, ?, ?)");
    
    if($stmt->execute([$nom, $prenom, $cin, $telephone, $email, $adresse])) {
        $success_msg = "Patient ajouté avec succès !";
    } else {
        $error_msg = "Erreur lors de l'ajout du patient.";
    }
}

// Get filter parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'nom';

// Build the SQL query for patients who have appointments with this doctor
$sql = "SELECT DISTINCT p.*, 
        COUNT(DISTINCT rv.id) as total_rdv,
        MAX(rv.autre_date) as derniere_visite
        FROM patient p
        INNER JOIN rendez_vous rv ON p.id = rv.id_patient
        WHERE rv.id_medecin = ?";

$params = [$medecin_id];

// Apply search filter
if(!empty($search)) {
    $sql .= " AND (p.nom LIKE ? OR p.prenom LIKE ? OR p.telephone LIKE ? OR p.email LIKE ? OR p.CIN LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$sql .= " GROUP BY p.id";

// Apply sorting
switch($sort_by) {
    case 'nom':
        $sql .= " ORDER BY p.nom ASC, p.prenom ASC";
        break;
    case 'recent':
        $sql .= " ORDER BY derniere_visite DESC";
        break;
    case 'rdv':
        $sql .= " ORDER BY total_rdv DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_stmt = $pdo->prepare("SELECT 
    COUNT(DISTINCT p.id) as total_patients,
    COUNT(DISTINCT rv.id) as total_rdv
    FROM patient p
    INNER JOIN rendez_vous rv ON p.id = rv.id_patient
    WHERE rv.id_medecin = ?");
$stats_stmt->execute([$medecin_id]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Patients</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@200..1000&display=swap" rel="stylesheet">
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
        }

        .header {
            background: linear-gradient(135deg, #19456B 0%, #11698E 100%);
            padding: 30px;
            color: white;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 700;
        }

        .back-btn {
            background-color: white;
            color: #19456B;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .container {
            max-width: 1600px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-icon.total { background: #E3F2FD; color: #1976D2; }
        .stat-icon.rdv { background: #E8F5E9; color: #388E3C; }

        .stat-info h3 {
            font-size: 32px;
            font-weight: 700;
            color: #19456B;
        }

        .stat-info p {
            color: #666;
            font-size: 14px;
        }

        .filters-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .filters-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .filters-header h2 {
            font-size: 20px;
            color: #19456B;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: #16C79A;
            color: white;
        }

        .btn-primary:hover {
            background: #13a77f;
            transform: translateY(-2px);
        }

        .filters-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            font-size: 14px;
            font-weight: 600;
            color: #19456B;
        }

        .filter-group input,
        .filter-group select {
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border 0.3s;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #11698E;
        }

        .patients-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .patient-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
        }

        .patient-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        }

        .patient-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .patient-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
            color: white;
        }

        .patient-name {
            flex: 1;
        }

        .patient-name h3 {
            font-size: 18px;
            color: #19456B;
            margin-bottom: 5px;
        }

        .patient-name .cin-badge {
            display: inline-block;
            padding: 4px 10px;
            background: #FFF3E0;
            color: #F57C00;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .patient-info {
            display: grid;
            gap: 12px;
        }

        .info-row {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }

        .info-row i {
            width: 20px;
            color: #11698E;
        }

        .patient-stats {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid #f0f0f0;
        }

        .mini-stat {
            flex: 1;
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .mini-stat .number {
            font-size: 20px;
            font-weight: 700;
            color: #19456B;
        }

        .mini-stat .label {
            font-size: 11px;
            color: #666;
            margin-top: 3px;
        }

        .patient-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-small {
            flex: 1;
            padding: 8px 12px;
            font-size: 13px;
            justify-content: center;
        }

        .btn-edit {
            background: #11698E;
            color: white;
        }

        .btn-edit:hover {
            background: #0d5270;
        }

        .btn-view {
            background: #f0f0f0;
            color: #333;
        }

        .btn-view:hover {
            background: #e0e0e0;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            overflow-y: auto;
            padding: 20px;
        }

        .modal.show {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            width: 100%;
            max-width: 700px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 50px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            padding: 25px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 24px;
            color: #19456B;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #999;
            transition: color 0.3s;
        }

        .close-modal:hover {
            color: #333;
        }

        .modal-body {
            padding: 25px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group-full {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #19456B;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: "Nunito", sans-serif;
            transition: border 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #11698E;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .modal-footer {
            padding: 25px;
            border-top: 2px solid #f0f0f0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .no-patients {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
            color: #999;
        }

        .no-patients i {
            font-size: 64px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
            }

            .filters-grid {
                grid-template-columns: 1fr;
            }

            .patients-grid {
                grid-template-columns: 1fr;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fa-solid fa-users"></i> Mes Patients</h1>
        <a href="dashboard.php" class="back-btn">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <div class="container">
        <?php if(isset($success_msg)): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <?php echo $success_msg; ?>
            </div>
        <?php endif; ?>

        <?php if(isset($error_msg)): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?php echo $error_msg; ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_patients']; ?></h3>
                    <p>Total Patients</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon rdv">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_rdv']; ?></h3>
                    <p>Total Rendez-vous</p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-section">
            <div class="filters-header">
                <h2><i class="fa-solid fa-filter"></i> Filtres & Recherche</h2>
                
            </div>
            <form method="GET" action="">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label><i class="fa-solid fa-search"></i> Rechercher</label>
                        <input type="text" name="search" placeholder="Nom, prénom, téléphone, email, CIN..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <label><i class="fa-solid fa-sort"></i> Trier par</label>
                        <select name="sort">
                            <option value="nom" <?php echo $sort_by == 'nom' ? 'selected' : ''; ?>>Nom</option>
                            <option value="recent" <?php echo $sort_by == 'recent' ? 'selected' : ''; ?>>Récent</option>
                            <option value="rdv" <?php echo $sort_by == 'rdv' ? 'selected' : ''; ?>>Nb. RDV</option>
                        </select>
                    </div>
                </div>
                <div style="margin-top: 15px; display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-search"></i> Rechercher
                    </button>
                    <a href="?" class="btn btn-view">
                        <i class="fa-solid fa-rotate-right"></i> Réinitialiser
                    </a>
                </div>
            </form>
        </div>

        <!-- Patients Grid -->
        <?php if(empty($patients)): ?>
            <div class="no-patients">
                <i class="fa-solid fa-user-slash"></i>
                <h3>Aucun patient trouvé</h3>
                <p>Aucun patient ne correspond à vos critères de recherche.</p>
            </div>
        <?php else: ?>
            <div class="patients-grid">
                <?php foreach($patients as $patient): ?>
                    <div class="patient-card">
                        <div class="patient-header">
                            <div class="patient-avatar">
                                <?php echo strtoupper(substr($patient['prenom'], 0, 1) . substr($patient['nom'], 0, 1)); ?>
                            </div>
                            <div class="patient-name">
                                <h3><?php echo htmlspecialchars($patient['nom'] . ' ' . $patient['prenom']); ?></h3>
                                <?php if($patient['CIN']): ?>
                                    <span class="cin-badge">
                                        CIN: <?php echo htmlspecialchars($patient['CIN']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="patient-info">
                            <div class="info-row">
                                <i class="fa-solid fa-phone"></i>
                                <span><?php echo htmlspecialchars($patient['telephone']); ?></span>
                            </div>
                            <?php if($patient['email']): ?>
                                <div class="info-row">
                                    <i class="fa-solid fa-envelope"></i>
                                    <span><?php echo htmlspecialchars($patient['email']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if($patient['adresse']): ?>
                                <div class="info-row">
                                    <i class="fa-solid fa-location-dot"></i>
                                    <span><?php echo htmlspecialchars($patient['adresse']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="patient-stats">
                            <div class="mini-stat">
                                <div class="number"><?php echo $patient['total_rdv']; ?></div>
                                <div class="label">RDV Total</div>
                            </div>
                            <div class="mini-stat">
                                <div class="number">
                                    <?php 
                                    if($patient['derniere_visite']) {
                                        echo date('d/m/Y', strtotime($patient['derniere_visite'])); 
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </div>
                                <div class="label">Dernière visite</div>
                            </div>
                        </div>

                        <div class="patient-actions">
                            
                            <button class="btn btn-view btn-small" onclick="openViewModal(<?php echo htmlspecialchars(json_encode($patient)); ?>)">
                                <i class="fa-solid fa-eye"></i> Détails
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Edit Modal -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fa-solid fa-user-pen"></i> Modifier Patient</h2>
                <button class="close-modal" onclick="closeModal('editModal')">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="patient_id" id="edit_patient_id">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label><i class="fa-solid fa-user"></i> Nom</label>
                            <input type="text" name="nom" id="edit_nom" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-user"></i> Prénom</label>
                            <input type="text" name="prenom" id="edit_prenom" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-id-card"></i> CIN</label>
                            <input type="text" name="cin" id="edit_cin">
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-phone"></i> Téléphone</label>
                            <input type="tel" name="telephone" id="edit_telephone" required>
                        </div>
                        <div class="form-group form-group-full">
                            <label><i class="fa-solid fa-envelope"></i> Email</label>
                            <input type="email" name="email" id="edit_email">
                        </div>
                        <div class="form-group form-group-full">
                            <label><i class="fa-solid fa-location-dot"></i> Adresse</label>
                            <input type="text" name="adresse" id="edit_adresse">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-view" onclick="closeModal('editModal')">
                        <i class="fa-solid fa-times"></i> Annuler
                    </button>
                    <button type="submit" name="update_patient" class="btn btn-primary">
                        <i class="fa-solid fa-save"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Modal -->
    <div class="modal" id="addModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fa-solid fa-user-plus"></i> Nouveau Patient</h2>
                <button class="close-modal" onclick="closeModal('addModal')">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label><i class="fa-solid fa-user"></i> Nom</label>
                            <input type="text" name="nom" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-user"></i> Prénom</label>
                            <input type="text" name="prenom" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-id-card"></i> CIN</label>
                            <input type="text" name="cin">
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-phone"></i> Téléphone</label>
                            <input type="tel" name="telephone" required>
                        </div>
                        <div class="form-group form-group-full">
                            <label><i class="fa-solid fa-envelope"></i> Email</label>
                            <input type="email" name="email">
                        </div>
                        <div class="form-group form-group-full">
                            <label><i class="fa-solid fa-location-dot"></i> Adresse</label>
                            <input type="text" name="adresse">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-view" onclick="closeModal('addModal')">
                        <i class="fa-solid fa-times"></i> Annuler
                    </button>
                    <button type="submit" name="add_patient" class="btn btn-primary">
                        <i class="fa-solid fa-plus"></i> Ajouter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Details Modal -->
    <div class="modal" id="viewModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fa-solid fa-user"></i> Détails du Patient</h2>
                <button class="close-modal" onclick="closeModal('viewModal')">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="viewModalContent">
                <!-- Content will be populated by JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-view" onclick="closeModal('viewModal')">
                    <i class="fa-solid fa-times"></i> Fermer
                </button>
            </div>
        </div>
    </div>

    <script>
        function openEditModal(patient) {
            document.getElementById('edit_patient_id').value = patient.id;
            document.getElementById('edit_nom').value = patient.nom;
            document.getElementById('edit_prenom').value = patient.prenom;
            document.getElementById('edit_cin').value = patient.CIN || '';
            document.getElementById('edit_telephone').value = patient.telephone;
            document.getElementById('edit_email').value = patient.email || '';
            document.getElementById('edit_adresse').value = patient.adresse || '';
            
            document.getElementById('editModal').classList.add('show');
        }

        function openAddModal() {
            document.getElementById('addModal').classList.add('show');
        }

        function openViewModal(patient) {
            const content = `
                <div style="display: grid; gap: 20px;">
                    <div style="display: flex; align-items: center; gap: 20px; padding: 20px; background: #f8f9fa; border-radius: 12px;">
                        <div class="patient-avatar" style="width: 80px; height: 80px; font-size: 32px;">
                            ${patient.prenom.charAt(0).toUpperCase()}${patient.nom.charAt(0).toUpperCase()}
                        </div>
                        <div>
                            <h3 style="font-size: 24px; color: #19456B; margin-bottom: 5px;">${patient.nom} ${patient.prenom}</h3>
                            ${patient.CIN ? `<p style="color: #666;">CIN: ${patient.CIN}</p>` : ''}
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div>
                            <strong style="color: #19456B;"><i class="fa-solid fa-phone"></i> Téléphone:</strong><br>
                            ${patient.telephone}
                        </div>
                        ${patient.email ? `
                        <div>
                            <strong style="color: #19456B;"><i class="fa-solid fa-envelope"></i> Email:</strong><br>
                            ${patient.email}
                        </div>` : ''}
                    </div>

                    ${patient.adresse ? `
                    <div>
                        <strong style="color: #19456B;"><i class="fa-solid fa-location-dot"></i> Adresse:</strong><br>
                        ${patient.adresse}
                    </div>` : ''}

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; padding-top: 15px; border-top: 2px solid #f0f0f0;">
                        <div style="text-align: center; padding: 15px; background: #E3F2FD; border-radius: 8px;">
                            <div style="font-size: 28px; font-weight: 700; color: #1976D2;">${patient.total_rdv}</div>
                            <div style="font-size: 14px; color: #666;">Rendez-vous total</div>
                        </div>
                        <div style="text-align: center; padding: 15px; background: #E8F5E9; border-radius: 8px;">
                            <div style="font-size: 18px; font-weight: 700; color: #388E3C;">${patient.derniere_visite ? new Date(patient.derniere_visite).toLocaleDateString('fr-FR') : 'Aucune'}</div>
                            <div style="font-size: 14px; color: #666;">Dernière visite</div>
                        </div>
                    </div>
                </div>
            `;
            
            document.getElementById('viewModalContent').innerHTML = content;
            document.getElementById('viewModal').classList.add('show');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        }
    </script>
</body>
</html>