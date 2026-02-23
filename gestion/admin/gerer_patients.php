<?php
session_start();
include "../../backend/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../backend/login.php");
    exit;
}

$message = '';
$error = '';

// Handle Add/Edit/Delete
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    if(isset($_POST['action'])){
        switch($_POST['action']){
            case 'add':
                // Vérifier si le CIN existe déjà (seulement pour les adultes)
                if($_POST['type'] === 'adulte' && !empty($_POST['CIN'])){
                    $checkStmt = $pdo->prepare("SELECT id FROM patient WHERE CIN = ?");
                    $checkStmt->execute([$_POST['CIN']]);
                    if($checkStmt->fetch()){
                        $error = "Ce CIN existe déjà dans la base de données!";
                        break;
                    }
                }
                
                $cin = ($_POST['type'] === 'enfant') ? null : $_POST['CIN'];
                $stmt = $pdo->prepare("INSERT INTO patient (nom, prenom, CIN, email, telephone, adresse, type, date_naissance) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if($stmt->execute([$_POST['nom'], $_POST['prenom'], $cin, $_POST['email'], $_POST['telephone'], $_POST['adresse'], $_POST['type'], $_POST['date_naissance']])){
                    $message = "Patient ajouté avec succès!";
                } else {
                    $error = "Erreur lors de l'ajout";
                }
                break;
            
            case 'edit':
                // Vérifier si le CIN existe déjà (sauf pour le patient en cours de modification)
                if($_POST['type'] === 'adulte' && !empty($_POST['CIN'])){
                    $checkStmt = $pdo->prepare("SELECT id FROM patient WHERE CIN = ? AND id != ?");
                    $checkStmt->execute([$_POST['CIN'], $_POST['id']]);
                    if($checkStmt->fetch()){
                        $error = "Ce CIN existe déjà dans la base de données!";
                        break;
                    }
                }
                
                $cin = ($_POST['type'] === 'enfant') ? null : $_POST['CIN'];
                $stmt = $pdo->prepare("UPDATE patient SET nom=?, prenom=?, CIN=?, email=?, telephone=?, adresse=?, type=?, date_naissance=? WHERE id=?");
                if($stmt->execute([$_POST['nom'], $_POST['prenom'], $cin, $_POST['email'], $_POST['telephone'], $_POST['adresse'], $_POST['type'], $_POST['date_naissance'], $_POST['id']])){
                    $message = "Patient modifié avec succès!";
                } else {
                    $error = "Erreur lors de la modification";
                }
                break;
            
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM patient WHERE id=?");
                if($stmt->execute([$_POST['id']])){
                    $message = "Patient supprimé avec succès!";
                } else {
                    $error = "Erreur lors de la suppression";
                }
                break;
        }
    }
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$sql = "SELECT * FROM patient WHERE 1=1";
$params = [];

if(!empty($search)){
    $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR CIN LIKE ? OR telephone LIKE ?)";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
}

$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer Patients</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700&display=swap" rel="stylesheet">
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
            padding: 30px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header h1 {
            color: #19456B;
            font-size: 28px;
        }

        .btn-group {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #16C79A;
            color: white;
        }

        .btn-primary:hover {
            background: #11698E;
        }

        .btn-secondary {
            background: #11698E;
            color: white;
        }

        .btn-secondary:hover {
            background: #19456B;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-warning {
            background: #ffc107;
            color: #000;
        }

        .btn-info {
            background: #17a2b8;
            color: white;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
        }

        .search-bar input {
            flex: 1;
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .search-bar input:focus {
            outline: none;
            border-color: #16C79A;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            color: #19456B;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
            font-family: "Nunito", sans-serif;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #16C79A;
        }

        .form-group.hidden {
            display: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #19456B;
            color: white;
        }

        th, td {
            padding: 15px;
            text-align: left;
        }

        tbody tr {
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.2s;
        }

        tbody tr:hover {
            background: #F8F1F1;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-adulte {
            background: #16C79A;
            color: white;
        }

        .badge-enfant {
            background: #ffc107;
            color: #000;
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
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 800px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .modal-header h2 {
            color: #19456B;
        }

        .close-modal {
            font-size: 28px;
            cursor: pointer;
            color: #999;
        }

        .close-modal:hover {
            color: #333;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            table {
                font-size: 12px;
            }

            th, td {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-user-injured"></i> Gérer Patients</h1>
            <div class="btn-group">
                <button onclick="openAddModal()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Ajouter un patient
                </button>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
            </div>
        </div>

        <?php if($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="search-bar">
                <input type="text" id="searchInput" placeholder="Rechercher par nom, prénom, CIN ou téléphone..." value="<?php echo htmlspecialchars($search); ?>">
                <button onclick="searchPatients()" class="btn btn-primary">
                    <i class="fas fa-search"></i> Rechercher
                </button>
                <button onclick="clearSearch()" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Effacer
                </button>
            </div>

            <h2 style="color: #19456B; margin-bottom: 20px;">
                <i class="fas fa-list"></i> Liste des patients (<?php echo count($patients); ?>)
            </h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Type</th>
                            <th>Date Naissance</th>
                            <th>CIN</th>
                            <th>Téléphone</th>
                            <th>Email</th>
                            <th>Adresse</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($patients as $patient): ?>
                        <tr>
                            <td><strong>#<?php echo $patient['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($patient['nom']); ?></td>
                            <td><?php echo htmlspecialchars($patient['prenom']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $patient['type']; ?>">
                                    <?php echo ucfirst($patient['type']); ?>
                                </span>
                            </td>
                            <td><?php echo $patient['date_naissance'] ? date('d/m/Y', strtotime($patient['date_naissance'])) : '-'; ?></td>
                            <td><?php echo htmlspecialchars($patient['CIN']) ?: '-'; ?></td>
                            <td><i class="fas fa-phone"></i> <?php echo htmlspecialchars($patient['telephone']); ?></td>
                            <td><?php echo htmlspecialchars($patient['email']) ?: '-'; ?></td>
                            <td><?php echo htmlspecialchars($patient['adresse']) ?: '-'; ?></td>
                            <td>
                                <button onclick='openEditModal(<?php echo json_encode($patient); ?>)' class="btn btn-warning" style="padding: 8px 15px; font-size: 12px;">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="deletePatient(<?php echo $patient['id']; ?>)" class="btn btn-danger" style="padding: 8px 15px; font-size: 12px;">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div id="patientModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Ajouter un patient</h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form method="POST" id="patientForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="patientId">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Type de patient <span style="color: red;">*</span></label>
                        <select name="type" id="patientType" required onchange="toggleCINField()">
                            <option value="">-- Sélectionner --</option>
                            <option value="adulte">Adulte</option>
                            <option value="enfant">Enfant</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Nom <span style="color: red;">*</span></label>
                        <input type="text" name="nom" id="patientNom" required>
                    </div>

                    <div class="form-group">
                        <label>Prénom <span style="color: red;">*</span></label>
                        <input type="text" name="prenom" id="patientPrenom" required>
                    </div>

                    <div class="form-group">
                        <label>Date de Naissance <span style="color: red;">*</span></label>
                        <input type="date" name="date_naissance" id="patientDateNaissance" required>
                    </div>

                    <div class="form-group" id="cinGroup">
                        <label>CIN <span style="color: red;" id="cinRequired">*</span></label>
                        <input type="text" name="CIN" id="patientCIN">
                    </div>

                    <div class="form-group">
                        <label>Téléphone <span style="color: red;">*</span></label>
                        <input type="tel" name="telephone" id="patientTelephone" required>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="patientEmail">
                    </div>

                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label>Adresse</label>
                        <textarea name="adresse" id="patientAdresse" rows="3"></textarea>
                    </div>
                </div>

                <div class="btn-group" style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleCINField() {
            const type = document.getElementById('patientType').value;
            const cinGroup = document.getElementById('cinGroup');
            const cinInput = document.getElementById('patientCIN');
            const cinRequired = document.getElementById('cinRequired');
            
            if (type === 'enfant') {
                cinGroup.classList.add('hidden');
                cinInput.required = false;
                cinInput.value = '';
            } else if (type === 'adulte') {
                cinGroup.classList.remove('hidden');
                cinInput.required = true;
            } else {
                cinGroup.classList.remove('hidden');
                cinInput.required = false;
            }
        }

        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Ajouter un patient';
            document.getElementById('formAction').value = 'add';
            document.getElementById('patientForm').reset();
            document.getElementById('cinGroup').classList.remove('hidden');
            document.getElementById('patientModal').classList.add('active');
        }

        function openEditModal(patient) {
            document.getElementById('modalTitle').textContent = 'Modifier le patient';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('patientId').value = patient.id;
            document.getElementById('patientNom').value = patient.nom;
            document.getElementById('patientPrenom').value = patient.prenom;
            document.getElementById('patientType').value = patient.type;
            document.getElementById('patientDateNaissance').value = patient.date_naissance || '';
            document.getElementById('patientCIN').value = patient.CIN || '';
            document.getElementById('patientTelephone').value = patient.telephone;
            document.getElementById('patientEmail').value = patient.email || '';
            document.getElementById('patientAdresse').value = patient.adresse || '';
            
            // Toggle CIN field based on type
            toggleCINField();
            
            document.getElementById('patientModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('patientModal').classList.remove('active');
        }

        function deletePatient(id) {
            if(confirm('Êtes-vous sûr de vouloir supprimer ce patient?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function searchPatients() {
            const search = document.getElementById('searchInput').value;
            window.location.href = '?search=' + encodeURIComponent(search);
        }

        function clearSearch() {
            window.location.href = window.location.pathname;
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('patientModal');
            if (event.target === modal) {
                closeModal();
            }
        }

        // Search on Enter key
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if(e.key === 'Enter') {
                searchPatients();
            }
        });
    </script>
</body>
</html>