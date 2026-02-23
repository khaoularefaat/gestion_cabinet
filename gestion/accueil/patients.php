<?php
session_start();
include '../../backend/db.php';

// Only medecin_chef can access
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin_service') {
    header("Location: ../login.php");
    exit;
}


$filter_nom = isset($_GET['nom']) ? trim($_GET['nom']) : '';
$filter_prenom = isset($_GET['prenom']) ? trim($_GET['prenom']) : '';
$filter_cin = isset($_GET['cin']) ? trim($_GET['cin']) : '';


$sql = "SELECT id, nom, prenom, CIN, email, telephone, adresse FROM patient WHERE 1=1";
$params = [];

if (!empty($filter_nom)) {
    $sql .= " AND nom LIKE :nom";
    $params[':nom'] = "%$filter_nom%";
}

if (!empty($filter_prenom)) {
    $sql .= " AND prenom LIKE :prenom";
    $params[':prenom'] = "%$filter_prenom%";
}

if (!empty($filter_cin)) {
    $sql .= " AND CIN LIKE :cin";
    $params[':cin'] = "%$filter_cin%";
}

$sql .= " ORDER BY id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Patients</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/planning.css">
      <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">

    <style>
        
         .filter-section {
            font-family: "Nunito", sans-serif;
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
        
        .filter-group input {
            padding: 10px 15px;
            border: 1px solid #11698E;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .filter-group input:focus {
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
            padding: 12px 25px;
            background: #11698E;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: background 0.3s;
            white-space: nowrap;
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
        
        .patients-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
        }
        
        .patients-table thead {
            background: #19456B;
            color: white;
        }
        
        .patients-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
        }
        
        .patients-table tbody tr {
            border-bottom: 1px solid #F8F1F1;
            transition: background 0.2s;
        }
        
        .patients-table tbody tr:hover {
            background: #F8F1F1;
        }
        
        .patients-table td {
            padding: 15px;
            font-size: 14px;
            color: #19456B;
            white-space: nowrap;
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
        
        .patient-id {
            background: #16C79A;
            color: white;
            padding: 4px 10px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 12px;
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
            
            .header h1 {
                font-size: 20px;
            }
            
            .header p {
                font-size: 14px;
            }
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
         .btn-view {
            background: #16C79A;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s;
        }

        .btn-view:hover {
            background: #11698E;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(22, 199, 154, 0.3);
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
            overflow-y: auto;
        }

        .modal-content {
            background-color: #fff;
            margin: 30px auto;
            padding: 0;
            width: 90%;
            max-width: 1200px;
            border-radius: 10px;
            box-shadow: 0 5px 30px rgba(0,0,0,0.3);
        }

        .modal-header {
            background: linear-gradient(135deg, #11698E 0%, #16A085 100%);
            color: white;
            padding: 20px 30px;
            border-radius: 10px 10px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 24px;
        }

        .close {
            color: white;
            font-size: 32px;
            font-weight: bold;
            cursor: pointer;
            line-height: 1;
        }

        .close:hover {
            color: #f1f1f1;
        }

        .modal-body {
            padding: 30px;
            max-height: 70vh;
            overflow-y: auto;
        }

        .doc-section {
            margin-bottom: 30px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
        }

        .doc-section-header {
            background: #f8f9fa;
            padding: 15px 20px;
            border-bottom: 2px solid #11698E;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .doc-section-header i {
            color: #11698E;
            font-size: 20px;
        }

        .doc-section-header h3 {
            margin: 0;
            color: #333;
            font-size: 18px;
        }

        .doc-list {
            padding: 20px;
        }

        .doc-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            margin-bottom: 10px;
            background: #f9f9f9;
            border-radius: 6px;
            border-left: 4px solid #11698E;
        }

        .doc-item:hover {
            background: #f0f0f0;
        }

        .doc-info {
            display: flex;
            align-items: center;
            gap: 15px;
            flex: 1;
        }

        .doc-icon {
            font-size: 24px;
            color: #11698E;
        }

        .doc-details h4 {
            margin: 0 0 5px 0;
            color: #333;
            font-size: 16px;
        }

        .doc-details p {
            margin: 0;
            color: #666;
            font-size: 14px;
        }

        .doc-actions {
            display: flex;
            gap: 10px;
        }

        .btn-download, .btn-view-doc {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .btn-download {
            background: #11698E;
            color: white;
        }

        .btn-download:hover {
            background: #0d5270;
        }

        .btn-view-doc {
            background: #16A085;
            color: white;
        }

        .btn-view-doc:hover {
            background: #138f75;
        }

        .video-container {
            margin-top: 10px;
        }

        .video-container video {
            width: 100%;
            max-width: 600px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .no-docs {
            text-align: center;
            padding: 30px;
            color: #999;
        }

        .no-docs i {
            font-size: 48px;
            margin-bottom: 10px;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-pdf {
            background: #e74c3c;
            color: white;
        }

        .badge-image {
            background: #3498db;
            color: white;
        }

        .badge-video {
            background: #9b59b6;
            color: white;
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
                <h1><i class="fas fa-users"></i> Gestion des Patients</h1>
                <p>Consultez et recherchez les patients de la clinique</p>
                 <a href="accueil.php" class="btn-accueil">
                    <i class="fa fa-home"></i> Accueil
                </a>
            </div>
           
        </div>

        <div class="filter-section">
            <div class="filter-title">
                <i class="fas fa-search"></i> Rechercher un patient
            </div>
            <form method="GET" action="">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label for="nom"><i class="fas fa-user"></i> Nom</label>
                        <input type="text" id="nom" name="nom" placeholder="Entrez le nom" value="<?php echo htmlspecialchars($filter_nom); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="prenom"><i class="fas fa-user"></i> Prénom</label>
                        <input type="text" id="prenom" name="prenom" placeholder="Entrez le prénom" value="<?php echo htmlspecialchars($filter_prenom); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="cin"><i class="fas fa-id-card"></i> CIN</label>
                        <input type="text" id="cin" name="cin" placeholder="Entrez le CIN" value="<?php echo htmlspecialchars($filter_cin); ?>">
                    </div>
                </div>
                
                <div class="filter-buttons">
                    <button type="submit" class="btn-filter">
                        <i class="fas fa-search"></i> Rechercher
                    </button>
                    <button type="button" class="btn-reset" onclick="window.location.href='<?php echo $_SERVER['PHP_SELF']; ?>'">
                        <i class="fas fa-redo"></i> Réinitialiser
                    </button>
                </div>
            </form>
        </div>

        <div class="table-container">
            <div class="result-count">
                <i class="fas fa-list"></i> <?php echo count($patients); ?> patient(s) trouvé(s)
            </div>
            <?php if (count($patients) > 0): ?>
                <div class="table-wrapper">
                    <table class="patients-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th><i class="fas fa-user-injured"></i> Patient</th>
                                <th><i class="fas fa-id-card"></i> CIN</th>
                                <th><i class="fas fa-envelope"></i> Email</th>
                                <th><i class="fas fa-phone"></i> Téléphone</th>
                                <th><i class="fas fa-map-marker-alt"></i> Adresse</th>
                                <th><i class="fas fa-cog"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patients as $patient): ?>
                                <tr>
                                    <td>
                                        <span class="patient-id">#<?php echo htmlspecialchars($patient['id']); ?></span>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($patient['nom'] . ' ' . $patient['prenom']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($patient['CIN']); ?></td>
                                    <td><?php echo htmlspecialchars($patient['email'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($patient['telephone'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($patient['adresse'] ?: '-'); ?></td>
                                    <td>
                                        <a class="btn-view" href='voir_dossier_patient.php?id=<?php echo $patient['id']; ?>' style="text-decoration: none;"
><i class="fas fa-file-medical"></i> Documents</a>
                                        
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-user-slash" style="font-size: 48px; margin-bottom: 15px; color: #11698E;"></i>
                    <p>Aucun patient trouvé avec ces critères</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="documentsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-folder-open"></i> <span id="modalPatientName"></span></h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body" id="modalBody">
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #11698E;"></i>
                    <p>Chargement des documents...</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openDocumentsModal(patientId, patientName) {
            document.getElementById('documentsModal').style.display = 'block';
            document.getElementById('modalPatientName').textContent = 'Documents de ' + patientName;
            
        
            fetch('get_documents.php?patient_id=' + patientId)
                .then(response => response.json())
                .then(data => {
                    displayDocuments(data);
                })
                .catch(error => {
                    document.getElementById('modalBody').innerHTML = 
                        '<div class="no-docs"><i class="fas fa-exclamation-triangle"></i><p>Erreur lors du chargement des documents</p></div>';
                });
        }

        function displayDocuments(data) {
            let html = '';

           
            if (data.visites && data.visites.length > 0) {
                html += `
                    <div class="doc-section">
                        <div class="doc-section-header">
                            <i class="fas fa-stethoscope"></i>
                            <h3>Documents de Visite (${data.visites.length})</h3>
                        </div>
                        <div class="doc-list">`;
                
                data.visites.forEach(doc => {
                    const ext = doc.document.split('.').pop().toLowerCase();
                    const isPdf = ext === 'pdf';
                    const badge = isPdf ? '<span class="badge badge-pdf">PDF</span>' : '<span class="badge badge-image">Image</span>';
                    const icon = isPdf ? 'fa-file-pdf' : 'fa-image';
                    
                    html += `
                        <div class="doc-item">
                            <div class="doc-info">
                                <i class="fas ${icon} doc-icon"></i>
                                <div class="doc-details">
                                    <h4>${doc.type} ${badge}</h4>
                                    <p>Ajouté le: ${doc.date_ajout}</p>
                                </div>
                            </div>
                            <div class="doc-actions">
                                <a href="${doc.document}" target="_blank" class="btn-view-doc">
                                    <i class="fas fa-eye"></i> Voir
                                </a>
                                <a href="${doc.document}" download class="btn-download">
                                    <i class="fas fa-download"></i> Télécharger
                                </a>
                            </div>
                        </div>`;
                });
                
                html += `</div></div>`;
            }

            if (data.operations && data.operations.length > 0) {
                html += `
                    <div class="doc-section">
                        <div class="doc-section-header">
                            <i class="fas fa-procedures"></i>
                            <h3>Documents d'Opération</h3>
                        </div>
                        <div class="doc-list">`;
                
                data.operations.forEach(op => {
                    html += `
                        <div class="doc-item" style="flex-direction: column; align-items: flex-start;">
                            <div style="width: 100%; display: flex; justify-content: space-between; margin-bottom: 15px;">
                                <div class="doc-info">
                                    <i class="fas fa-procedures doc-icon"></i>
                                    <div class="doc-details">
                                        <h4>${op.nature_operation || 'Opération'}</h4>
                                        <p>${op.description || ''} - ${op.date}</p>
                                    </div>
                                </div>
                            </div>`;
                    
                    if (op.video_operation) {
                        html += `
                            <div style="width: 100%; margin-bottom: 15px;">
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                    <span class="badge badge-video">Vidéo</span>
                                    <strong>Vidéo de l'opération</strong>
                                </div>
                                <div class="video-container">
                                    <video controls>
                                        <source src="../../${op.video_operation}" type="video/mp4">
                                        Votre navigateur ne supporte pas la lecture de vidéos.
                                    </video>
                                </div>
                                <div style="margin-top: 10px;">
                                    <a href="${op.video_operation}" download class="btn-download">
                                        <i class="fas fa-download"></i> Télécharger la vidéo
                                    </a>
                                </div>
                            </div>`;
                    }
                    
                    if (op.documents && op.documents.length > 0) {
                        html += `<div style="width: 100%;"><strong style="margin-bottom: 10px; display: block;">Documents associés:</strong>`;
                        
                        op.documents.forEach(doc => {
                            const ext = doc.document.split('.').pop().toLowerCase();
                            const isPdf = ext === 'pdf';
                            const badge = isPdf ? '<span class="badge badge-pdf">PDF</span>' : '<span class="badge badge-image">Image</span>';
                            const icon = isPdf ? 'fa-file-pdf' : 'fa-image';
                            
                            html += `
                                <div class="doc-item" style="margin-left: 20px; margin-bottom: 10px;">
                                    <div class="doc-info">
                                        <i class="fas ${icon} doc-icon"></i>
                                        <div class="doc-details">
                                            <h4>Document ${badge}</h4>
                                        </div>
                                    </div>
                                    <div class="doc-actions">
                                        <a href="${doc.document}" target="_blank" class="btn-view-doc">
                                            <i class="fas fa-eye"></i> Voir
                                        </a>
                                        <a href="${doc.document}" download class="btn-download">
                                            <i class="fas fa-download"></i> Télécharger
                                        </a>
                                    </div>
                                </div>`;
                        });
                        
                        html += `</div>`;
                    }
                    
                    html += `</div>`;
                });
                
                html += `</div></div>`;
            }

         
            if (data.urgences && data.urgences.length > 0) {
                html += `
                    <div class="doc-section">
                        <div class="doc-section-header">
                            <i class="fas fa-ambulance"></i>
                            <h3>Documents d'Urgence</h3>
                        </div>
                        <div class="doc-list">`;
                
                data.urgences.forEach(urg => {
                    html += `
                        <div class="doc-item" style="flex-direction: column; align-items: flex-start;">
                            <div style="width: 100%; display: flex; justify-content: space-between; margin-bottom: 15px;">
                                <div class="doc-info">
                                    <i class="fas fa-ambulance doc-icon"></i>
                                    <div class="doc-details">
                                        <h4>Urgence</h4>
                                        <p>${urg.description || 'Pas de description'}</p>
                                    </div>
                                </div>
                            </div>`;
                    
                    if (urg.documents && urg.documents.length > 0) {
                        urg.documents.forEach(doc => {
                            const ext = doc.url.split('.').pop().toLowerCase();
                            let badge, icon;
                            
                            if (ext === 'pdf') {
                                badge = '<span class="badge badge-pdf">PDF</span>';
                                icon = 'fa-file-pdf';
                            } else if (['mp4', 'avi', 'mov'].includes(ext)) {
                                badge = '<span class="badge badge-video">Vidéo</span>';
                                icon = 'fa-video';
                            } else {
                                badge = '<span class="badge badge-image">Image</span>';
                                icon = 'fa-image';
                            }
                            
                            html += `
                                <div class="doc-item" style="margin-left: 20px; width: calc(100% - 20px);">
                                    <div class="doc-info">
                                        <i class="fas ${icon} doc-icon"></i>
                                        <div class="doc-details">
                                            <h4>Document ${badge}</h4>
                                        </div>
                                    </div>
                                    <div class="doc-actions">
                                        <a href="${doc.url}" target="_blank" class="btn-view-doc">
                                            <i class="fas fa-eye"></i> Voir
                                        </a>
                                        <a href="${doc.url}" download class="btn-download">
                                            <i class="fas fa-download"></i> Télécharger
                                        </a>
                                    </div>
                                </div>`;
                        });
                    }
                    
                    html += `</div>`;
                });
                
                html += `</div></div>`;
            }

            if (html === '') {
                html = '<div class="no-docs"><i class="fas fa-folder-open"></i><p>Aucun document disponible pour ce patient</p></div>';
            }

            document.getElementById('modalBody').innerHTML = html;
        }

        function closeModal() {
            document.getElementById('documentsModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('documentsModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>