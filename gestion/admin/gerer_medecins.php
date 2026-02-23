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
                $stmt = $pdo->prepare("INSERT INTO medecin (nom, username, password, specialite,num_serie) VALUES (?, ?, ?, ?,?)");
                if($stmt->execute([$_POST['nom'], $_POST['username'], $_POST['password'], $_POST['specialite'], $_POST['num_serie']])){
                    $message = "Médecin ajouté avec succès!";
                } else {
                    $error = "Erreur lors de l'ajout";
                }
                break;
            
            case 'edit':
                $stmt = $pdo->prepare("UPDATE medecin SET nom=?, username=?, specialite=?, num_serie=? WHERE id=?");
                if($stmt->execute([$_POST['nom'], $_POST['username'], $_POST['specialite'], $_POST['num_serie'], $_POST['id']])){
                    $message = "Médecin modifié avec succès!";
                } else {
                    $error = "Erreur lors de la modification";
                }
                break;
            
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM medecin WHERE id=?");
                if($stmt->execute([$_POST['id']])){
                    $message = "Médecin supprimé avec succès!";
                } else {
                    $error = "Erreur lors de la suppression";
                }
                break;
        }
    }
}

// Get all medecins
$medecins = $pdo->query("SELECT * FROM medecin ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer Médecins</title>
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
        .form-group select {
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #16C79A;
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
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-primary {
            background: #e3f2fd;
            color: #1976d2;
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
            max-width: 600px;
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
                gap: 15px;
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
            <h1><i class="fas fa-user-doctor"></i> Gérer Médecins</h1>
            <div class="btn-group">
                <button onclick="openAddModal()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Ajouter un médecin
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
            <h2 style="color: #19456B; margin-bottom: 20px;">
                <i class="fas fa-list"></i> Liste des médecins (<?php echo count($medecins); ?>)
            </h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Username</th>
                             <th>Numéro de série</th>
                            <th>Spécialité</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($medecins as $med): ?>
                        <tr>
                            <td><strong>#<?php echo $med['id']; ?></strong></td>
                            <td><i class="fas fa-user-doctor"></i> <?php echo htmlspecialchars($med['nom']); ?></td>
                            <td><?php echo htmlspecialchars($med['username']); ?></td>
                            <td><?php echo htmlspecialchars($med['num_serie']); ?></td>
                            <td><span class="badge badge-primary"><?php echo htmlspecialchars($med['specialite']); ?></span></td>
                            <td>
                                <button onclick='openEditModal(<?php echo json_encode($med); ?>)' class="btn btn-warning" style="padding: 8px 15px; font-size: 12px;">
                                    <i class="fas fa-edit"></i> Modifier
                                </button>
                                <button onclick="deleteMedecin(<?php echo $med['id']; ?>)" class="btn btn-danger" style="padding: 8px 15px; font-size: 12px;">
                                    <i class="fas fa-trash"></i> Supprimer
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
    <div id="medecinModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Ajouter un médecin</h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form method="POST" id="medecinForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="medecinId">
                
                <div class="form-group">
                    <label>Nom complet</label>
                    <input type="text" name="nom" id="medecinNom" required>
                </div>

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" id="medecinUsername" required>
                </div>
                <div class="form-group">
                    <label>Numéro de série du médecin</label>
                    <input type="text" name="num_serie" id="medecinnum_serie" required>
                </div>

                <div class="form-group" id="passwordGroup">
                    <label>Password</label>
                    <input type="password" name="password" id="medecinPassword">
                </div>

                <div class="form-group">
                    <label>Spécialité</label>
                    <input type="text" name="specialite" id="medecinSpecialite" required>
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
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Ajouter un médecin';
            document.getElementById('formAction').value = 'add';
            document.getElementById('medecinForm').reset();
            document.getElementById('passwordGroup').style.display = 'block';
            document.getElementById('medecinPassword').required = true;
            document.getElementById('medecinModal').classList.add('active');
        }

        function openEditModal(medecin) {
            document.getElementById('modalTitle').textContent = 'Modifier le médecin';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('medecinId').value = medecin.id;
            document.getElementById('medecinNom').value = medecin.nom;
            document.getElementById('medecinUsername').value = medecin.username;
            document.getElementById('medecinnum_serie').value = medecin.num_serie;
            document.getElementById('medecinSpecialite').value = medecin.specialite;
            document.getElementById('passwordGroup').style.display = 'none';
            document.getElementById('medecinPassword').required = false;
            document.getElementById('medecinModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('medecinModal').classList.remove('active');
        }

        function deleteMedecin(id) {
            if(confirm('Êtes-vous sûr de vouloir supprimer ce médecin?')) {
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

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('medecinModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>