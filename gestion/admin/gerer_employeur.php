<?php
session_start();
include "../../backend/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../backend/login.php");
    exit;
}

// Traitement des actions
$message = '';
$messageType = '';

// Ajouter un employé
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    try {
        $stmt = $pdo->prepare("INSERT INTO employee (nom, date_embauche, metier, matricule, n_cirm, date_naissance, sf) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['nom'],
            $_POST['date_embauche'],
            $_POST['metier'],
            $_POST['matricule'],
            $_POST['n_cirm'],
            $_POST['date_naissance'],
            $_POST['sf']
        ]);
        
        $message = "Employé ajouté avec succès!";
        $messageType = "success";
    } catch (Exception $e) {
        $message = "Erreur: " . $e->getMessage();
        $messageType = "error";
    }
}

// Modifier un employé
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    try {
        $stmt = $pdo->prepare("UPDATE employee SET nom=?, date_embauche=?, metier=?, matricule=?, n_cirm=?, date_naissance=?, sf=? WHERE id=?");
        $stmt->execute([
            $_POST['nom'],
            $_POST['date_embauche'],
            $_POST['metier'],
            $_POST['matricule'],
            $_POST['n_cirm'],
            $_POST['date_naissance'],
            $_POST['sf'],
            $_POST['employee_id']
        ]);
        
        $message = "Employé modifié avec succès!";
        $messageType = "success";
    } catch (Exception $e) {
        $message = "Erreur: " . $e->getMessage();
        $messageType = "error";
    }
}

// Supprimer un employé
if (isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM employee WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        
        $message = "Employé supprimé avec succès!";
        $messageType = "success";
    } catch (Exception $e) {
        $message = "Erreur: " . $e->getMessage();
        $messageType = "error";
    }
}

// Récupérer tous les employés
$employees = $pdo->query("SELECT * FROM employee ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Statistiques par métier
$stats_metier = $pdo->query("
    SELECT metier, COUNT(*) as count 
    FROM employee 
    GROUP BY metier
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Employés - RH</title>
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
            max-width: 1600px;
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
            font-size: 12px;
            padding: 8px 15px;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-warning {
            background: #ffc107;
            color: #000;
            font-size: 12px;
            padding: 8px 15px;
        }

        .btn-info {
            background: #17a2b8;
            color: white;
            font-size: 12px;
            padding: 8px 15px;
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
        .form-group select {
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
            font-family: "Nunito", sans-serif;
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
            padding: 12px;
            text-align: left;
            font-size: 13px;
        }

        tbody tr {
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.2s;
        }

        tbody tr:hover {
            background: #F8F1F1;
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
            max-width: 900px;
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

        .section-title {
            color: #19456B;
            font-size: 18px;
            margin: 20px 0 10px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #16C79A;
        }

        .badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }

        .stat-card.green {
            background: linear-gradient(135deg, #16C79A 0%, #11698E 100%);
        }

        .stat-card.blue {
            background: linear-gradient(135deg, #11698E 0%, #19456B 100%);
        }

        .stat-card h3 {
            font-size: 14px;
            margin-bottom: 10px;
            opacity: 0.9;
        }

        .stat-card .value {
            font-size: 24px;
            font-weight: 700;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            table {
                font-size: 11px;
            }

            th, td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-users"></i> Gestion des Employés</h1>
            <div class="btn-group">
                <button onclick="openAddModal()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Ajouter Employé
                </button>
                
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card green">
                <h3>Total Employés</h3>
                <div class="value"><?php echo count($employees); ?></div>
            </div>
            <?php foreach ($stats_metier as $stat): ?>
            <div class="stat-card blue">
                <h3><?php echo $stat['metier']; ?></h3>
                <div class="value"><?php echo $stat['count']; ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <h2 style="color: #19456B; margin-bottom: 20px;">
                <i class="fas fa-list"></i> Liste des Employés (<?php echo count($employees); ?>)
            </h2>

            <div class="search-bar">
                <input type="text" id="searchInput" placeholder="Rechercher par nom, matricule, métier..." onkeyup="searchTable()">
            </div>

            <div style="overflow-x: auto;">
                <table id="employeeTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Matricule</th>
                            <th>Métier</th>
                            <th>Date Embauche</th>
                            <th>Date Naissance</th>
                            <th>N° CIRM</th>
                            <th>Situation Familiale</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $employee): ?>
                        <tr>
                            <td><?php echo $employee['id']; ?></td>
                            <td><?php echo htmlspecialchars($employee['nom']); ?></td>
                            <td><?php echo htmlspecialchars($employee['matricule']); ?></td>
                            <td>
                                <span class="badge badge-info">
                                    <?php echo htmlspecialchars($employee['metier']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($employee['date_embauche'])); ?></td>
                            <td><?php echo $employee['date_naissance'] ? date('d/m/Y', strtotime($employee['date_naissance'])) : '-'; ?></td>
                            <td><?php echo htmlspecialchars($employee['n_cirm'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($employee['sf'] ?? '-'); ?></td>
                            <td>
                                <button onclick='viewDetails(<?php echo json_encode($employee); ?>)' class="btn btn-info" title="Détails">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick='openEditModal(<?php echo json_encode($employee); ?>)' class="btn btn-warning" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?delete=<?php echo $employee['id']; ?>" class="btn btn-danger" onclick="return confirm('Supprimer cet employé?')" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Ajouter/Modifier -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Ajouter un Employé</h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            
            <form method="POST" id="employeeForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="employee_id" id="employee_id">

                <div class="section-title"><i class="fas fa-user"></i> Informations Personnelles</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nom Complet *</label>
                        <input type="text" name="nom" id="nom" required>
                    </div>
                    <div class="form-group">
                        <label>Matricule *</label>
                        <input type="text" name="matricule" id="matricule" required>
                    </div>
                    <div class="form-group">
                        <label>Date de Naissance</label>
                        <input type="date" name="date_naissance" id="date_naissance">
                    </div>
                    <div class="form-group">
                        <label>Situation Familiale</label>
                        <select name="sf" id="sf">
                            <option value="">Sélectionner...</option>
                            <option value="Célibataire">Célibataire</option>
                            <option value="Marié(e)">Marié(e)</option>
                            <option value="Divorcé(e)">Divorcé(e)</option>
                            <option value="Veuf / Veuve">Veuf / Veuve</option>
                        </select>
                    </div>
                </div>

                <div class="section-title"><i class="fas fa-briefcase"></i> Informations Professionnelles</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Métier *</label>
                        <select name="metier" id="metier" required>
                            <option value="">Sélectionner...</option>
                            <option value="Médecin">Médecin</option>
                            <option value="Infirmier">Infirmier</option>
                            <option value="Secrétaire">Secrétaire</option>
                            <option value="Pharmacien">Pharmacien</option>
                            <option value="Technicien de laboratoire">Technicien de laboratoire</option>
                            <option value="Agent d'accueil">Agent d'accueil</option>
                            <option value="Comptable">Comptable</option>
                            <option value="Aide-soignant">Aide-soignant</option>
                            <option value="Personnel de nettoyage">Personnel de nettoyage</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date d'Embauche *</label>
                        <input type="date" name="date_embauche" id="date_embauche" required>
                    </div>
                    <div class="form-group">
                        <label>N° CIRM</label>
                        <input type="text" name="n_cirm" id="n_cirm">
                    </div>
                </div>

                <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">Annuler</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Détails -->
    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Détails de l'Employé</h2>
                <span class="close-modal" onclick="closeDetailsModal()">&times;</span>
            </div>
            <div id="detailsContent"></div>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Ajouter un Employé';
            document.getElementById('formAction').value = 'add';
            document.getElementById('employeeForm').reset();
            document.getElementById('modal').classList.add('active');
        }

        function openEditModal(data) {
            document.getElementById('modalTitle').textContent = 'Modifier l\'Employé';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('employee_id').value = data.id;
            document.getElementById('nom').value = data.nom;
            document.getElementById('matricule').value = data.matricule;
            document.getElementById('metier').value = data.metier;
            document.getElementById('date_embauche').value = data.date_embauche;
            document.getElementById('date_naissance').value = data.date_naissance || '';
            document.getElementById('n_cirm').value = data.n_cirm || '';
            document.getElementById('sf').value = data.sf || '';
            document.getElementById('modal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('modal').classList.remove('active');
        }

        function viewDetails(data) {
            const anciennete = calculateAnciennete(data.date_embauche);
            const age = data.date_naissance ? calculateAge(data.date_naissance) : 'N/A';

            const html = `
                <div style="background: linear-gradient(135deg, #16C79A 0%, #11698E 100%); color: white; padding: 25px; border-radius: 10px; margin-bottom: 20px;">
                    <h3 style="font-size: 24px; margin-bottom: 10px;"><i class="fas fa-user-circle"></i> ${data.nom}</h3>
                    <p style="opacity: 0.9; font-size: 18px;">${data.metier}</p>
                    <p style="opacity: 0.8; margin-top: 5px;">Matricule: ${data.matricule}</p>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 20px;">
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 10px;">
                        <h4 style="color: #19456B; margin-bottom: 15px;"><i class="fas fa-info-circle"></i> Informations Personnelles</h4>
                        <p><strong>Date de naissance:</strong><br>${data.date_naissance ? new Date(data.date_naissance).toLocaleDateString('fr-FR') : 'Non renseignée'}</p>
                        <p style="margin-top: 10px;"><strong>Âge:</strong><br>${age} ans</p>
                        <p style="margin-top: 10px;"><strong>Situation familiale:</strong><br>${data.sf || 'Non renseignée'}</p>
                        <p style="margin-top: 10px;"><strong>N° CIRM:</strong><br>${data.n_cirm || 'Non renseigné'}</p>
                    </div>

                    <div style="background: #f8f9fa; padding: 20px; border-radius: 10px;">
                        <h4 style="color: #19456B; margin-bottom: 15px;"><i class="fas fa-briefcase"></i> Informations Professionnelles</h4>
                        <p><strong>Métier:</strong><br><span class="badge badge-info" style="display: inline-block; margin-top: 5px;">${data.metier}</span></p>
                        <p style="margin-top: 15px;"><strong>Date d'embauche:</strong><br>${new Date(data.date_embauche).toLocaleDateString('fr-FR')}</p>
                        <p style="margin-top: 10px;"><strong>Ancienneté:</strong><br>${anciennete}</p>
                    </div>
                </div>
            `;

            document.getElementById('detailsContent').innerHTML = html;
            document.getElementById('detailsModal').classList.add('active');
        }

        function closeDetailsModal() {
            document.getElementById('detailsModal').classList.remove('active');
        }

        function calculateAnciennete(dateEmbauche) {
            const debut = new Date(dateEmbauche);
            const maintenant = new Date();
            const diff = maintenant - debut;
            const annees = Math.floor(diff / (1000 * 60 * 60 * 24 * 365));
            const mois = Math.floor((diff % (1000 * 60 * 60 * 24 * 365)) / (1000 * 60 * 60 * 24 * 30));
            return `${annees} an${annees > 1 ? 's' : ''} et ${mois} mois`;
        }

        function calculateAge(dateNaissance) {
            const naissance = new Date(dateNaissance);
            const maintenant = new Date();
            let age = maintenant.getFullYear() - naissance.getFullYear();
            const m = maintenant.getMonth() - naissance.getMonth();
            if (m < 0 || (m === 0 && maintenant.getDate() < naissance.getDate())) {
                age--;
            }
            return age;
        }

        function searchTable() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('employeeTable');
            const tr = table.getElementsByTagName('tr');

            for (let i = 1; i < tr.length; i++) {
                const td = tr[i].getElementsByTagName('td');
                let found = false;
                
                for (let j = 0; j < td.length; j++) {
                    if (td[j]) {
                        const txtValue = td[j].textContent || td[j].innerText;
                        if (txtValue.toLowerCase().indexOf(filter) > -1) {
                            found = true;
                            break;
                        }
                    }
                }
                
                tr[i].style.display = found ? '' : 'none';
            }
        }

        // Fermer les modals en cliquant en dehors
        window.onclick = function(event) {
            const modal = document.getElementById('modal');
            const detailsModal = document.getElementById('detailsModal');
            if (event.target == modal) {
                closeModal();
            }
            if (event.target == detailsModal) {
                closeDetailsModal();
            }
        }
    </script>
</body>
</html>