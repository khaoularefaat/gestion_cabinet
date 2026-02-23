<?php
session_start();
include '../../backend/db.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'medecin') {
    header("Location: ../../backend/login.php");
    exit;
}

// Traitement de l'ajout de document
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter_document') {
    $id_patient = $_POST['id_patient'];
    $type = $_POST['type_document'];
    $nom_document = $_POST['nom_document'];
    $notes = $_POST['notes'];
    $date_document = $_POST['date_document'];
    
    // Gestion de l'upload de fichiers
    $documents_uploaded = [];
    if (isset($_FILES['documents']) && !empty($_FILES['documents']['name'][0])) {
        $upload_dir = '../../uploads/documents/';
        
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        foreach ($_FILES['documents']['name'] as $key => $filename) {
            if ($_FILES['documents']['error'][$key] === 0) {
                $file_extension = pathinfo($filename, PATHINFO_EXTENSION);
                $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                $destination = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['documents']['tmp_name'][$key], $destination)) {
                    $documents_uploaded[] = $new_filename;
                }
            }
        }
    }
    
    if (!empty($documents_uploaded)) {
        foreach ($documents_uploaded as $doc) {
            $stmt = $pdo->prepare("INSERT INTO document_patient (id_patient, document, type, date_ajout) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$id_patient, $doc, $type]);
        }
        $success_message = "Document(s) ajouté(s) avec succès !";
    } else {
        $stmt = $pdo->prepare("INSERT INTO document_patient (id_patient, document, type, date_ajout) VALUES (?, ?, ?, NOW())");
        $doc_name = $nom_document . '.pdf';
        if ($stmt->execute([$id_patient, $doc_name, $type])) {
            $success_message = "Document ajouté avec succès !";
        }
    }
}

// Récupérer tous les patients
$patients_query = "SELECT * FROM patient ORDER BY nom, prenom";
$patients_stmt = $pdo->query($patients_query);
$all_patients = $patients_stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les patients avec leurs documents
$query = "SELECT p.*, COUNT(d.id) as total_documents 
          FROM patient p 
          LEFT JOIN document_patient d ON p.id = d.id_patient 
          GROUP BY p.id 
          ORDER BY p.nom, p.prenom";
$result = $pdo->query($query);
// Récupérer les valeurs ENUM de la colonne 'type' de la table 'document_patient'
$enum_query = "SHOW COLUMNS FROM document_patient WHERE Field = 'type'";
$enum_result = $pdo->query($enum_query)->fetch(PDO::FETCH_ASSOC);

// Extraire les valeurs ENUM
preg_match("/^enum\(\'(.*)\'\)$/", $enum_result['Type'], $matches);
$types_documents = explode("','", $matches[1]);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Gestion des Dossiers Médicaux</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #F8F1F1;
            min-height: 100vh;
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

        .header-content h1 {
            font-size: 28px;
            font-weight: 600;
            color: white;
            display: flex;
            align-items: center;
            gap: 12px;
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

        /* Messages */
        .alert {
            padding: 16px 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            animation: slideDown 0.4s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }

        .alert-success {
            background: #16C79A;
            color: white;
            box-shadow: 0 4px 15px rgba(22, 199, 154, 0.3);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Toolbar */
        .toolbar {
            background: white;
            padding: 24px 30px;
            border-radius: 16px;
            margin-bottom: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-container {
            flex: 1;
            min-width: 300px;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 14px 50px 14px 20px;
            border: 2px solid #F8F1F1;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: white;
        }

        .search-input:focus {
            outline: none;
            border-color: #11698E;
            box-shadow: 0 0 0 4px rgba(17, 105, 142, 0.1);
        }

        .search-icon {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #11698E;
            font-size: 18px;
        }

        .add-document-btn {
            background: linear-gradient(135deg, #16C79A 0%, #11698E 100%);
            color: white;
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(22, 199, 154, 0.4);
            white-space: nowrap;
        }

        .add-document-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(22, 199, 154, 0.6);
        }

        /* Statistiques */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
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

        /* Grille de dossiers */
        .folders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 24px;
            padding: 20px 0;
        }

        .folder-item {
            background: white;
            border-radius: 20px;
            padding: 32px 24px 24px 24px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            position: relative;
            overflow: visible;
        }

        .folder-item:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(17, 105, 142, 0.2);
        }

        .folder-icon {
            font-size: 80px;
            margin-bottom: 16px;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.1));
            display: block;
        }

        .folder-name {
            font-size: 16px;
            font-weight: 600;
            color: #19456B;
            margin-bottom: 12px;
            word-wrap: break-word;
            min-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .folder-info {
            display: flex;
            justify-content: center;
            gap: 12px;
            font-size: 13px;
            color: #11698E;
            margin-top: 12px;
        }

        .doc-badge {
            background: #667eea;
            color: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            z-index: 1000;
            animation: fadeIn 0.3s ease;
            overflow-y: auto;
        }

        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            width: 100%;
            max-width: 700px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            background: linear-gradient(135deg, #19456B 0%, #11698E 100%);
            color: white;
            padding: 28px 32px;
            border-radius: 20px 20px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 24px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .modal-close {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 24px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 32px;
        }

        .patient-search-section {
            background: #F8F1F1;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            border: 2px solid #11698E;
        }

        .search-box {
            position: relative;
        }

        .search-results {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 2px solid #11698E;
            border-top: none;
            border-radius: 0 0 12px 12px;
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }

        .search-results.active {
            display: block;
        }

        .search-result-item {
            padding: 16px 20px;
            cursor: pointer;
            transition: all 0.2s ease;
            border-bottom: 1px solid #F8F1F1;
        }

        .search-result-item:hover {
            background: #F8F1F1;
        }

        .result-name {
            font-weight: 600;
            color: #19456B;
            margin-bottom: 6px;
        }

        .result-details {
            font-size: 13px;
            color: #11698E;
            display: flex;
            gap: 15px;
        }

        .selected-patient {
            background: linear-gradient(135deg, #16C79A 0%, #11698E 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: none;
        }

        .selected-patient.active {
            display: block;
        }

        .selected-patient h3 {
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .selected-patient-details {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            font-size: 14px;
            opacity: 0.95;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #19456B;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px 16px;
            border: 2px solid #F8F1F1;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background-color: white;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #11698E;
            box-shadow: 0 0 0 4px rgba(17, 105, 142, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
            font-family: inherit;
        }

        .required {
            color: #e53e3e;
        }

        .file-upload-area {
            border: 2px dashed #11698E;
            border-radius: 12px;
            padding: 32px;
            text-align: center;
            background-color: #F8F1F1;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 24px;
        }

        .file-upload-area:hover {
            background-color: #e8e1e1;
            border-color: #19456B;
        }

        .file-upload-area input[type="file"] {
            display: none;
        }

        .file-upload-label {
            cursor: pointer;
            color: #11698E;
            font-weight: 600;
        }

        .file-list {
            margin-top: 16px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .file-item {
            background: #11698E;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .file-item .remove-file {
            background: rgba(255, 255, 255, 0.3);
            border: none;
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .file-item .remove-file:hover {
            background: rgba(255, 255, 255, 0.5);
        }

        .btn-primary {
            background: linear-gradient(135deg, #16C79A 0%, #11698E 100%);
            color: white;
            padding: 14px 32px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(22, 199, 154, 0.4);
            width: 100%;
            justify-content: center;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(22, 199, 154, 0.6);
        }

        .btn-primary:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #19456B;
        }

        .empty-state-icon {
            font-size: 80px;
            margin-bottom: 24px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 24px;
            margin-bottom: 12px;
            color: #19456B;
        }

        .empty-state p {
            font-size: 16px;
            opacity: 0.7;
            color: #11698E;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .toolbar {
                flex-direction: column;
            }

            .search-container {
                width: 100%;
            }

            .add-document-btn {
                width: 100%;
                justify-content: center;
            }

            .folders-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 16px;
            }

            .folder-icon {
                font-size: 48px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-content">
            <h1><i class="fas fa-folder-open"></i> Gestion des Dossiers Médicaux</h1>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Retour au Tableau de Bord
            </a>
        </div>
    </header>

    <!-- Container Principal -->
    <div class="container">
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <!-- Statistiques -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-number">
                    <?php
                    $total_patients = $pdo->query("SELECT COUNT(*) as total FROM patient")->fetch(PDO::FETCH_ASSOC)['total'];
                    echo $total_patients;
                    ?>
                </div>
                <div class="stat-label">Total Patients</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php
                    $total_documents = $pdo->query("SELECT COUNT(*) as total FROM document_patient")->fetch(PDO::FETCH_ASSOC)['total'];
                    echo $total_documents;
                    ?>
                </div>
                <div class="stat-label">Total Documents</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php
                    $today_documents = $pdo->query("SELECT COUNT(*) as total FROM document_patient WHERE DATE(date_ajout) = CURDATE()")->fetch(PDO::FETCH_ASSOC)['total'];
                    echo $today_documents;
                    ?>
                </div>
                <div class="stat-label">Ajoutés Aujourd'hui</div>
            </div>
        </div>

        <!-- Barre d'outils -->
        <div class="toolbar">
            <div class="search-container">
                <input type="text" 
                       class="search-input" 
                       id="mainSearch" 
                       placeholder="Rechercher un patient par nom ou prénom..."
                       autocomplete="off">
                <i class="fas fa-search search-icon"></i>
            </div>
            <button class="add-document-btn" onclick="openAddDocumentModal()">
                <i class="fas fa-plus-circle"></i> Ajouter un Document
            </button>
        </div>

        <!-- Grille de dossiers -->
        <div class="folders-grid" id="foldersGrid">
            <?php 
            $patients = $result->fetchAll(PDO::FETCH_ASSOC);
            if (count($patients) > 0): 
                foreach ($patients as $patient): 
            ?>
                <div class="folder-item" 
                     data-patient-name="<?php echo strtolower($patient['nom'] . ' ' . $patient['prenom']); ?>"
                     onclick="window.location.href='voir_dossier_patient.php?id=<?php echo $patient['id']; ?>'">
                    <div class="folder-icon">📁</div>
                    <div class="folder-name">
                        <?php echo htmlspecialchars($patient['nom'] . ' ' . $patient['prenom']); ?>
                    </div>
                    <div class="folder-info">
                        <span class="doc-badge">
                            <i class="fas fa-file-medical"></i>
                            <?php echo $patient['total_documents']; ?>
                        </span>
                    </div>
                </div>
            <?php 
                endforeach;
            else: 
            ?>
                <div class="empty-state" style="grid-column: 1/-1;">
                    <div class="empty-state-icon">📂</div>
                    <h3>Aucun patient trouvé</h3>
                    <p>Commencez par ajouter des patients pour gérer leurs dossiers médicaux</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal d'ajout de document -->
    <div class="modal" id="addDocumentModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-file-medical"></i> Ajouter un Document Médical</h2>
                <button class="modal-close" onclick="closeAddDocumentModal()">×</button>
            </div>
            <div class="modal-body">
                <!-- Recherche de patient -->
                <div class="patient-search-section">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600; color: #2d3748;">
                        <i class="fas fa-user-search"></i> Rechercher et sélectionner un patient <span class="required">*</span>
                    </label>
                    <div class="search-box">
                        <input type="text" 
                               class="search-input" 
                               id="patientSearch" 
                               placeholder="Rechercher par nom, prénom, CIN ou téléphone..."
                               autocomplete="off">
                        <i class="fas fa-search search-icon"></i>
                        <div class="search-results" id="searchResults"></div>
                    </div>
                </div>

                <!-- Patient sélectionné -->
                <div class="selected-patient" id="selectedPatient">
                    <h3><i class="fas fa-check-circle"></i> Patient sélectionné</h3>
                    <div class="selected-patient-details" id="selectedPatientDetails"></div>
                </div>

                <!-- Formulaire -->
                <form id="documentForm" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="ajouter_document">
                    <input type="hidden" name="id_patient" id="selectedPatientId">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="type_document">Type de Document <span class="required">*</span></label>
                           <select name="type_document" id="type_document" required>
    <option value="">Sélectionner...</option>
    <?php foreach ($types_documents as $type): ?>
        <option value="<?php echo htmlspecialchars($type); ?>">
            <?php echo ucfirst(htmlspecialchars($type)); ?>
        </option>
    <?php endforeach; ?>
</select>
                        </div>
                        <div class="form-group">
                            <label for="date_document">Date du Document <span class="required">*</span></label>
                            <input type="date" name="date_document" id="date_document" required>
                        </div>
                        <div class="form-group">
                            <label for="nom_document">Nom du Document</label>
                            <input type="text" name="nom_document" id="nom_document" placeholder="Ex: Analyse sanguine">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="notes">Notes / Observations</label>
                        <textarea name="notes" id="notes" placeholder="Ajouter des notes importantes..."></textarea>
                    </div>

                    <div class="file-upload-area" onclick="document.getElementById('fileInput').click()">
                        <input type="file" name="documents[]" id="fileInput" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        <div class="file-upload-label">
                            <i class="fas fa-cloud-upload-alt" style="font-size: 48px; margin-bottom: 12px; display: block;"></i>
                            Cliquez pour ajouter des documents<br>
                            <small style="opacity: 0.7;">PDF, Images, Word acceptés</small>
                        </div>
                    </div>

                    <div class="file-list" id="fileList"></div>

                    <button type="submit" class="btn-primary" id="submitBtn" disabled>
                        <i class="fas fa-save"></i> Enregistrer le Document
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        const patients = <?php echo json_encode($all_patients); ?>;
        let selectedPatient = null;

        // Recherche principale
        document.getElementById('mainSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const folders = document.querySelectorAll('.folder-item');
            
            folders.forEach(folder => {
                const patientName = folder.getAttribute('data-patient-name');
                if (patientName.includes(searchTerm)) {
                    folder.style.display = 'block';
                } else {
                    folder.style.display = 'none';
                }
            });
        });

        // Ouvrir modal d'ajout
        function openAddDocumentModal() {
            document.getElementById('addDocumentModal').classList.add('active');
        }

        // Fermer modal d'ajout
        function closeAddDocumentModal() {
            document.getElementById('addDocumentModal').classList.remove('active');
            document.getElementById('documentForm').reset();
            document.getElementById('selectedPatient').classList.remove('active');
            document.getElementById('submitBtn').disabled = true;
            selectedPatient = null;
        }

        // Recherche de patient dans le modal
        document.getElementById('patientSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const resultsContainer = document.getElementById('searchResults');
            
            if (searchTerm.length < 2) {
                resultsContainer.classList.remove('active');
                return;
            }

            const filteredPatients = patients.filter(patient => 
                patient.nom.toLowerCase().includes(searchTerm) ||
                patient.prenom.toLowerCase().includes(searchTerm) ||
                (patient.CIN && patient.CIN.toLowerCase().includes(searchTerm)) ||
                (patient.telephone && patient.telephone.includes(searchTerm))
            );

            if (filteredPatients.length > 0) {
                resultsContainer.innerHTML = filteredPatients.map(patient => `
                    <div class="search-result-item" onclick="selectPatient(${patient.id})">
                        <div class="result-name">${patient.nom} ${patient.prenom}</div>
                        <div class="result-details">
                            ${patient.CIN ? `<span><i class="fas fa-id-card"></i> ${patient.CIN}</span>` : ''}
                            ${patient.telephone ? `<span><i class="fas fa-phone"></i> ${patient.telephone}</span>` : ''}
                        </div>
                    </div>
                `).join('');
                resultsContainer.classList.add('active');
            } else {
                resultsContainer.innerHTML = '<div class="search-result-item">Aucun patient trouvé</div>';
                resultsContainer.classList.add('active');
            }
        });

        // Sélectionner un patient
        function selectPatient(patientId) {
            selectedPatient = patients.find(p => p.id == patientId);
            
            if (selectedPatient) {
                document.getElementById('selectedPatientId').value = selectedPatient.id;
                document.getElementById('patientSearch').value = `${selectedPatient.nom} ${selectedPatient.prenom}`;
                document.getElementById('searchResults').classList.remove('active');
                
                document.getElementById('selectedPatientDetails').innerHTML = `
                    <span><strong>Nom:</strong> ${selectedPatient.nom} ${selectedPatient.prenom}</span>
                    ${selectedPatient.CIN ? `<span><strong>CIN:</strong> ${selectedPatient.CIN}</span>` : ''}
                    ${selectedPatient.telephone ? `<span><strong>Tél:</strong> ${selectedPatient.telephone}</span>` : ''}
                `;
                
                document.getElementById('selectedPatient').classList.add('active');
                document.getElementById('submitBtn').disabled = false;
            }
        }

        // Fermer résultats de recherche
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.search-box')) {
                document.getElementById('searchResults').classList.remove('active');
            }
        });

        // Date par défaut
        document.getElementById('date_document').value = new Date().toISOString().split('T')[0];

        // Gestion des fichiers
        document.getElementById('fileInput').addEventListener('change', function(e) {
            const fileList = document.getElementById('fileList');
            fileList.innerHTML = '';
            
            Array.from(e.target.files).forEach((file, index) => {
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item';
                fileItem.innerHTML = `
                    <i class="fas fa-file"></i> ${file.name}
                    <button type="button" class="remove-file" onclick="removeFile(${index})">×</button>
                `;
                fileList.appendChild(fileItem);
            });
        });

        function removeFile(index) {
            const input = document.getElementById('fileInput');
            const dt = new DataTransfer();
            const files = Array.from(input.files);
            
            files.forEach((file, i) => {
                if (i !== index) dt.items.add(file);
            });
            
            input.files = dt.files;
            input.dispatchEvent(new Event('change'));
        }

        // Fermer modal en cliquant à l'extérieur
        document.getElementById('addDocumentModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddDocumentModal();
            }
        });

        // Fermer avec Échap
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAddDocumentModal();
            }
        });
    </script>
</body>
</html>