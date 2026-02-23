<?php
session_start();
include '../../backend/db.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'medecin') {
    header("Location: ../../backend/login.php");
    exit;
}

// Vérifier que l'ID du patient est fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: gestion_dossiers_medicaux.php");
    exit;
}

$patient_id = intval($_GET['id']);

// Récupérer les informations du patient
$patient_query = "SELECT * FROM patient WHERE id = ?";
$stmt = $pdo->prepare($patient_query);
$stmt->execute([$patient_id]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$patient) {
    header("Location: gestion_dossiers_medicaux.php");
    exit;
}

// Récupérer tous les documents du patient
$documents_query = "SELECT * FROM document_patient WHERE id_patient = ? ORDER BY date_ajout DESC";
// Gérer la suppression d'un document
// Gérer la suppression d'un document
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $document_id = intval($_GET['delete']);
    
    // Vérifier que le document appartient bien au patient
    $check_query = "SELECT * FROM document_patient WHERE id = ? AND id_patient = ?";
    $stmt = $pdo->prepare($check_query);
    $stmt->execute([$document_id, $patient_id]);
    $document_to_delete = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($document_to_delete) {
        // Supprimer le fichier physique
        $file_path = '../../uploads/documents/' . $document_to_delete['document'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        
        // Supprimer l'enregistrement de la base de données
        $delete_query = "DELETE FROM document_patient WHERE id = ?";
        $stmt = $pdo->prepare($delete_query);
        $stmt->execute([$document_id]);
        
        // Rediriger vers la même page
        header("Location: voir_dossier_patient.php?id=" . $patient_id);
        exit;
    }
}
$stmt = $pdo->prepare($documents_query);
$stmt->execute([$patient_id]);
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organiser les documents par type
$documents_by_type = [];
foreach ($documents as $doc) {
    $type = $doc['type'];
    if (!isset($documents_by_type[$type])) {
        $documents_by_type[$type] = [];
    }
    $documents_by_type[$type][] = $doc;
}

// Statistiques
$total_documents = count($documents);
$types_count = count($documents_by_type);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Dossier de <?php echo htmlspecialchars($patient['nom'] . ' ' . $patient['prenom']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #F8F1F1;
            color: #19456B;
        }

        /* Header */
        header {
            background: linear-gradient(135deg, #19456B 0%, #11698E 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-title h1 {
            font-size: 28px;
            font-weight: 600;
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

        /* Container principal */
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 30px;
        }

        /* Info patient */
        .patient-info-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .patient-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #F8F1F1;
        }

        .patient-name-section h2 {
            color: #19456B;
            font-size: 28px;
            margin-bottom: 5px;
        }

        .patient-id {
            color: #11698E;
            font-size: 14px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            background: #F8F1F1;
            border-radius: 10px;
        }

        .info-item i {
            color: #11698E;
            font-size: 18px;
            width: 24px;
        }

        .info-item-content {
            flex: 1;
        }

        .info-label {
            font-size: 12px;
            color: #11698E;
            margin-bottom: 2px;
        }

        .info-value {
            font-weight: 600;
            color: #19456B;
            font-size: 14px;
        }

        /* Statistiques */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 42px;
            font-weight: 700;
            color: #16C79A;
            margin-bottom: 8px;
        }

        .stat-label {
            color: #11698E;
            font-size: 14px;
            font-weight: 500;
        }

        /* Section par type */
        .documents-section {
            margin-bottom: 40px;
        }

        .section-header {
            background: linear-gradient(135deg, #19456B 0%, #11698E 100%);
            color: white;
            padding: 20px 25px;
            border-radius: 12px 12px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-title {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 20px;
            font-weight: 600;
        }

        .section-count {
            background: rgba(255, 255, 255, 0.2);
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        .documents-grid {
            background: white;
            padding: 25px;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 20px;
        }

        /* Document card */
        .document-card {
            background: #F8F1F1;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .document-card:hover {
            transform: translateY(-5px);
            border-color: #11698E;
            box-shadow: 0 8px 20px rgba(17, 105, 142, 0.2);
        }

        .document-thumbnail {
            width: 100%;
            height: 150px;
            border-radius: 8px;
            margin-bottom: 12px;
            object-fit: cover;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #e2e8f0;
        }

        .document-thumbnail img {
            max-width: 100%;
            max-height: 100%;
            border-radius: 6px;
        }

        .document-icon {
            font-size: 64px;
            color: #11698E;
            opacity: 0.7;
        }

        .document-name {
            font-size: 13px;
            font-weight: 600;
            color: #19456B;
            margin-bottom: 8px;
            word-wrap: break-word;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            min-height: 36px;
        }

        .document-date {
            font-size: 12px;
            color: #11698E;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .document-actions {
            margin-top: 12px;
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .action-btn {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-view {
            background: #16C79A;
            color: white;
        }

        .btn-view:hover {
            background: #13a881;
        }

        .btn-download {
            background: #11698E;
            color: white;
        }

        .btn-download:hover {
            background: #0d5270;
        }

        /* Type icons */
        .type-icon {
            font-size: 24px;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #11698E;
        }

        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: #19456B;
        }

        .empty-state p {
            font-size: 14px;
            opacity: 0.7;
        }

        /* Modal preview */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content-preview {
            max-width: 90%;
            max-height: 90%;
            position: relative;
        }

        .modal-content-preview img {
            max-width: 100%;
            max-height: 90vh;
            border-radius: 8px;
        }

        .modal-close-preview {
            position: absolute;
            top: -40px;
            right: 0;
            background: white;
            color: #19456B;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 24px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .patient-header {
                flex-direction: column;
                gap: 15px;
            }

            .documents-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 15px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }
        .btn-delete {
    background: #e74c3c;
    color: white;
}

.btn-delete:hover {
    background: #c0392b;
}


    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-content">
            <div class="header-title">
                <i class="fas fa-folder-open" style="font-size: 32px;"></i>
                <h1>Dossier Médical</h1>
            </div>
            <a href="gestion_dossiers_medicaux.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Retour aux Dossiers
            </a>
        </div>
    </header>

    <!-- Container Principal -->
    <div class="container">
        <!-- Informations du patient -->
        <div class="patient-info-card">
            <div class="patient-header">
                <div class="patient-name-section">
                    <h2><?php echo htmlspecialchars($patient['nom'] . ' ' . $patient['prenom']); ?></h2>
                    <p class="patient-id">ID Patient: #<?php echo $patient['id']; ?></p>
                </div>
            </div>
            <div class="info-grid">
                <?php if ($patient['CIN']): ?>
                <div class="info-item">
                    <i class="fas fa-id-card"></i>
                    <div class="info-item-content">
                        <div class="info-label">CIN</div>
                        <div class="info-value"><?php echo htmlspecialchars($patient['CIN']); ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($patient['date_naissance']): ?>
                <div class="info-item">
                    <i class="fas fa-birthday-cake"></i>
                    <div class="info-item-content">
                        <div class="info-label">Date de naissance</div>
                        <div class="info-value"><?php echo date('d/m/Y', strtotime($patient['date_naissance'])); ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($patient['telephone']): ?>
                <div class="info-item">
                    <i class="fas fa-phone"></i>
                    <div class="info-item-content">
                        <div class="info-label">Téléphone</div>
                        <div class="info-value"><?php echo htmlspecialchars($patient['telephone']); ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($patient['email']): ?>
                <div class="info-item">
                    <i class="fas fa-envelope"></i>
                    <div class="info-item-content">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($patient['email']); ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="info-item">
                    <i class="fas fa-user-tag"></i>
                    <div class="info-item-content">
                        <div class="info-label">Type</div>
                        <div class="info-value"><?php echo ucfirst($patient['type']); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_documents; ?></div>
                <div class="stat-label">Documents Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $types_count; ?></div>
                <div class="stat-label">Types de Documents</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php 
                    $recent_docs = array_filter($documents, function($doc) {
                        return strtotime($doc['date_ajout']) > strtotime('-7 days');
                    });
                    echo count($recent_docs);
                    ?>
                </div>
                <div class="stat-label">Ajoutés (7 derniers jours)</div>
            </div>
        </div>

        <!-- Documents par type -->
        <?php 
        

        if (count($documents_by_type) > 0):
            foreach ($documents_by_type as $type => $docs):
        ?>
            <div class="documents-section">
                <div class="section-header">
                    <div class="section-title">
                       
                        <?php echo ucfirst($type); ?>
                    </div>
                    <span class="section-count"><?php echo count($docs); ?> document(s)</span>
                </div>
                <div class="documents-grid">
                    <?php foreach ($docs as $doc): 
                        $file_path = '../../uploads/documents/' . $doc['document'];
                        $file_extension = strtolower(pathinfo($doc['document'], PATHINFO_EXTENSION));
                        $is_image = in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                    ?>
                        <div class="document-card">
                            <div class="document-thumbnail">
                                <?php if ($is_image): ?>
                                    <img src="<?php echo $file_path; ?>" alt="<?php echo htmlspecialchars($doc['document']); ?>" onclick="previewImage('<?php echo $file_path; ?>')">
                                <?php elseif ($file_extension === 'pdf'): ?>
                                    <i class="fas fa-file-pdf document-icon" style="color: #e74c3c;"></i>
                                <?php else: ?>
                                    <i class="fas fa-file document-icon"></i>
                                <?php endif; ?>
                            </div>
                            <div class="document-name" title="<?php echo htmlspecialchars($doc['document']); ?>">
                                <?php echo htmlspecialchars($doc['document']); ?>
                            </div>
                            <div class="document-date">
                                <i class="far fa-calendar"></i>
                                <?php echo date('d/m/Y', strtotime($doc['date_ajout'])); ?>
                            </div>
                            <div class="document-actions">
                                <a href="<?php echo $file_path; ?>" target="_blank" class="action-btn btn-view" style="text-decoration: none;">
                                    <i class="fas fa-eye"></i> 
                                </a>
                                <a href="<?php echo $file_path; ?>" download class="action-btn btn-download">
                                    <i class="fas fa-download"></i>
                                </a>
                               <a href="?id=<?php echo $patient_id; ?>&delete=<?php echo $doc['id']; ?>" 
   onclick="return confirm('Voulez-vous vraiment supprimer ce document ?')" 
   class="action-btn btn-delete">
    <i class="fas fa-trash"></i>
</a>
                                 
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php 
            endforeach;
        else:
        ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <h3>Aucun document disponible</h3>
                <p>Ce patient n'a pas encore de documents médicaux dans son dossier.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal de prévisualisation -->
    <div class="modal" id="imageModal">
        <div class="modal-content-preview">
            <button class="modal-close-preview" onclick="closeImageModal()">×</button>
            <img id="modalImage" src="" alt="Preview">
        </div>
    </div>

    <script>
        function previewImage(imagePath) {
            document.getElementById('modalImage').src = imagePath;
            document.getElementById('imageModal').classList.add('active');
        }

        function closeImageModal() {
            document.getElementById('imageModal').classList.remove('active');
        }

        // Fermer avec Échap
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeImageModal();
            }
        });

        // Fermer en cliquant sur le fond
        document.getElementById('imageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeImageModal();
            }
        });
    </script>
</body>
</html>