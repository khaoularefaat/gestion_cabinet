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

// Ajouter un salaire
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    try {
        $pdo->beginTransaction();
        
        // Calculer le salaire brut
        $salaire_jour = floatval($_POST['salaire_jour']);
        $jours_travailles = intval($_POST['jours_travailles']);
        $prime = floatval($_POST['prime']);
        $avantage_nature = floatval($_POST['avantage_nature']);
        
        $salaire_brut = ($salaire_jour * $jours_travailles) + $prime + $avantage_nature;
        
        // Insérer dans table_salaire
        $stmt = $pdo->prepare("INSERT INTO salaire (employee_id, salaire_jour, prime, avantage_nature, avance, pret, date_salaire, date_payee) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['employee_id'],
            $salaire_jour,
            $prime,
            $avantage_nature,
            floatval($_POST['avance']),
            floatval($_POST['pret']),
            $_POST['date_salaire'],
            $_POST['date_payee']
        ]);
        
        $salaire_id = $pdo->lastInsertId();
        
        // Insérer les taxes
        $stmt = $pdo->prepare("INSERT INTO taxe (id_salaire, taux_cnss, taux_retraite_cimr, taux_amo, taux_prelevement_igr) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $salaire_id,
            floatval($_POST['taux_cnss']),
            floatval($_POST['taux_retraite_cimr']),
            floatval($_POST['taux_amo']),
            floatval($_POST['taux_prelevement_igr'])
        ]);
        
        $pdo->commit();
        $message = "Salaire ajouté avec succès!";
        $messageType = "success";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Erreur: " . $e->getMessage();
        $messageType = "error";
    }
}

// Modifier un salaire
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("UPDATE salaire SET employee_id=?, salaire_jour=?, prime=?, avantage_nature=?, avance=?, pret=?, date_salaire=?, date_payee=? WHERE id=?");
        $stmt->execute([
            $_POST['employee_id'],
            floatval($_POST['salaire_jour']),
            floatval($_POST['prime']),
            floatval($_POST['avantage_nature']),
            floatval($_POST['avance']),
            floatval($_POST['pret']),
            $_POST['date_salaire'],
            $_POST['date_payee'],
            $_POST['salaire_id']
        ]);
        
        $stmt = $pdo->prepare("UPDATE taxe SET taux_cnss=?, taux_retraite_cimr=?, taux_amo=?, taux_prelevement_igr=? WHERE id_salaire=?");
        $stmt->execute([
            floatval($_POST['taux_cnss']),
            floatval($_POST['taux_retraite_cimr']),
            floatval($_POST['taux_amo']),
            floatval($_POST['taux_prelevement_igr']),
            $_POST['salaire_id']
        ]);
        
        $pdo->commit();
        $message = "Salaire modifié avec succès!";
        $messageType = "success";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Erreur: " . $e->getMessage();
        $messageType = "error";
    }
}

// Supprimer un salaire
if (isset($_GET['delete'])) {
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("DELETE FROM taxe WHERE id_salaire = ?");
        $stmt->execute([$_GET['delete']]);
        
        $stmt = $pdo->prepare("DELETE FROM salaire WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        
        $pdo->commit();
        $message = "Salaire supprimé avec succès!";
        $messageType = "success";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Erreur: " . $e->getMessage();
        $messageType = "error";
    }
}

// Récupérer tous les employés
$employees = $pdo->query("SELECT * FROM employee ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer tous les salaires avec les informations des employés
$salaires = $pdo->query("
    SELECT 
        s.id,
        s.employee_id,
        s.salaire_jour,
        s.prime,
        s.avantage_nature,
        s.avance,
        s.pret,
        s.date_salaire,
        s.date_payee,
        e.nom,
        e.matricule,
        e.metier,
        e.date_embauche,
        t.taux_cnss,
        t.taux_retraite_cimr,
        t.taux_amo,
        t.taux_prelevement_igr
    FROM salaire s
    JOIN employee e ON s.employee_id = e.id
    LEFT JOIN taxe t ON s.id = t.id_salaire
    ORDER BY s.date_salaire DESC, e.nom
")->fetchAll(PDO::FETCH_ASSOC);

// Fonction pour calculer le salaire net
function calculerSalaireNet($salaire) {
    $jours_mois = 26; // Nombre de jours travaillés standard par mois
    $salaire_brut = ($salaire['salaire_jour'] * $jours_mois) + $salaire['prime'] + $salaire['avantage_nature'];
    
    $cnss = $salaire_brut * ($salaire['taux_cnss'] / 100);
    $retraite = $salaire_brut * ($salaire['taux_retraite_cimr'] / 100);
    $amo = $salaire_brut * ($salaire['taux_amo'] / 100);
    $igr = $salaire_brut * ($salaire['taux_prelevement_igr'] / 100);
    
    $total_deductions = $cnss + $retraite + $amo + $igr + $salaire['avance'] + $salaire['pret'];
    $salaire_net = $salaire_brut - $total_deductions;
    
    return [
        'brut' => $salaire_brut,
        'net' => $salaire_net,
        'deductions' => [
            'cnss' => $cnss,
            'retraite' => $retraite,
            'amo' => $amo,
            'igr' => $igr
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Salaires - RH</title>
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
        .form-group select,
        .form-group textarea {
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
            font-family: "Nunito", sans-serif;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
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

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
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
            <h1><i class="fas fa-money-bill-wave"></i> Gestion des Salaires</h1>
            <div class="btn-group">
                <button onclick="openAddModal()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Ajouter Salaire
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
            <div class="stat-card blue">
                <h3>Salaires Ce Mois</h3>
                <div class="value">
                    <?php 
                    $current_month = date('Y-m');
                    $count = 0;
                    foreach($salaires as $s) {
                        if(strpos($s['date_salaire'], $current_month) === 0) $count++;
                    }
                    echo $count;
                    ?>
                </div>
            </div>
            <div class="stat-card">
                <h3>Masse Salariale</h3>
                <div class="value">
                    <?php 
                    $total = 0;
                    foreach($salaires as $s) {
                        if(strpos($s['date_salaire'], $current_month) === 0) {
                            $calc = calculerSalaireNet($s);
                            $total += $calc['brut'];
                        }
                    }
                    echo number_format($total, 2) . ' DH';
                    ?>
                </div>
            </div>
        </div>

        <div class="card">
            <h2 style="color: #19456B; margin-bottom: 20px;">
                <i class="fas fa-list"></i> Liste des Salaires (<?php echo count($salaires); ?>)
            </h2>

            <div class="search-bar">
                <input type="text" id="searchInput" placeholder="Rechercher par nom, matricule..." onkeyup="searchTable()">
            </div>

            <div style="overflow-x: auto;">
                <table id="salaireTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Employé</th>
                            <th>Matricule</th>
                            <th>Métier</th>
                            <th>Date Embauche</th>
                            <th>Salaire Brut</th>
                            <th>Salaire Net</th>
                            <th>Date Salaire</th>
                            <th>Date Paiement</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($salaires as $salaire): 
                            $calc = calculerSalaireNet($salaire);
                            $isPaid = !empty($salaire['date_payee']);
                        ?>
                        <tr>
                            <td><?php echo $salaire['id']; ?></td>
                            <td><?php echo htmlspecialchars($salaire['nom']); ?></td>
                            <td><?php echo htmlspecialchars($salaire['matricule']); ?></td>
                            <td><?php echo htmlspecialchars($salaire['metier']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($salaire['date_embauche'])); ?></td>
                            <td><?php echo number_format($calc['brut'], 2); ?> DH</td>
                            <td><?php echo number_format($calc['net'], 2); ?> DH</td>
                            <td><?php echo date('m/Y', strtotime($salaire['date_salaire'])); ?></td>
                            <td><?php echo $isPaid ? date('d/m/Y', strtotime($salaire['date_payee'])) : '-'; ?></td>
                            <td>
                                <span class="badge <?php echo $isPaid ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo $isPaid ? 'Payé' : 'En attente'; ?>
                                </span>
                            </td>
                            <td>
                                <button onclick='viewDetails(<?php echo json_encode($salaire); ?>)' class="btn btn-info" title="Détails">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick='openEditModal(<?php echo json_encode($salaire); ?>)' class="btn btn-warning" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?delete=<?php echo $salaire['id']; ?>" class="btn btn-danger" onclick="return confirm('Supprimer ce salaire?')" title="Supprimer">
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
                <h2 id="modalTitle">Ajouter un Salaire</h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            
            <form method="POST" id="salaireForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="salaire_id" id="salaire_id">

                <div class="section-title"><i class="fas fa-user"></i> Informations Employé</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Employé *</label>
                        <select name="employee_id" id="employee_id" required>
                            <option value="">Sélectionner un employé</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?php echo $emp['id']; ?>">
                                    <?php echo htmlspecialchars($emp['nom']) . ' - ' . $emp['matricule']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date Salaire (Mois) *</label>
                        <input type="month" name="date_salaire" id="date_salaire" required>
                    </div>
                    <div class="form-group">
                        <label>Date de Paiement</label>
                        <input type="date" name="date_payee" id="date_payee">
                    </div>
                </div>

                <div class="section-title"><i class="fas fa-coins"></i> Composantes du Salaire</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Salaire par Jour (DH) *</label>
                        <input type="number" step="0.01" name="salaire_jour" id="salaire_jour" required>
                    </div>
                    <div class="form-group">
                        <label>Jours Travaillés *</label>
                        <input type="number" name="jours_travailles" id="jours_travailles" value="26" required>
                    </div>
                    <div class="form-group">
                        <label>Prime (DH)</label>
                        <input type="number" step="0.01" name="prime" id="prime" value="0">
                    </div>
                    <div class="form-group">
                        <label>Avantage en Nature (DH)</label>
                        <input type="number" step="0.01" name="avantage_nature" id="avantage_nature" value="0">
                    </div>
                    <div class="form-group">
                        <label>Avance (DH)</label>
                        <input type="number" step="0.01" name="avance" id="avance" value="0">
                    </div>
                    <div class="form-group">
                        <label>Prêt (DH)</label>
                        <input type="number" step="0.01" name="pret" id="pret" value="0">
                    </div>
                </div>

                <div class="section-title"><i class="fas fa-percent"></i> Taxes et Cotisations (%)</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>CNSS (%)</label>
                        <input type="number" step="0.01" name="taux_cnss" id="taux_cnss" value="4.48">
                    </div>
                    <div class="form-group">
                        <label>Retraite CIMR (%)</label>
                        <input type="number" step="0.01" name="taux_retraite_cimr" id="taux_retraite_cimr" value="3">
                    </div>
                    <div class="form-group">
                        <label>AMO (%)</label>
                        <input type="number" step="0.01" name="taux_amo" id="taux_amo" value="2.26">
                    </div>
                    <div class="form-group">
                        <label>IGR - Prélèvement (%)</label>
                        <input type="number" step="0.01" name="taux_prelevement_igr" id="taux_prelevement_igr" value="0">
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
                <h2>Détails du Salaire</h2>
                <span class="close-modal" onclick="closeDetailsModal()">&times;</span>
            </div>
            <div id="detailsContent"></div>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Ajouter un Salaire';
            document.getElementById('formAction').value = 'add';
            document.getElementById('salaireForm').reset();
            document.getElementById('modal').classList.add('active');
        }

        function openEditModal(data) {
            document.getElementById('modalTitle').textContent = 'Modifier le Salaire';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('salaire_id').value = data.id;
            document.getElementById('employee_id').value = data.employee_id;
            document.getElementById('salaire_jour').value = data.salaire_jour;
            document.getElementById('prime').value = data.prime;
            document.getElementById('avantage_nature').value = data.avantage_nature;
            document.getElementById('avance').value = data.avance;
            document.getElementById('pret').value = data.pret;
            document.getElementById('date_salaire').value = data.date_salaire.substring(0, 7);
            document.getElementById('date_payee').value = data.date_payee || '';
            document.getElementById('taux_cnss').value = data.taux_cnss;
            document.getElementById('taux_retraite_cimr').value = data.taux_retraite_cimr;
            document.getElementById('taux_amo').value = data.taux_amo;
            document.getElementById('taux_prelevement_igr').value = data.taux_prelevement_igr;
            document.getElementById('modal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('modal').classList.remove('active');
        }

        function viewDetails(data) {
            const jours = 26;
            const brut = (data.salaire_jour * jours) + parseFloat(data.prime) + parseFloat(data.avantage_nature);
            const cnss = brut * (data.taux_cnss / 100);
            const retraite = brut * (data.taux_retraite_cimr / 100);
            const amo = brut * (data.taux_amo / 100);
            const igr = brut * (data.taux_prelevement_igr / 100);
            const totalDeductions = cnss + retraite + amo + igr + parseFloat(data.avance) + parseFloat(data.pret);
            const net = brut - totalDeductions;

            const html = `
                <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                    <h3 style="color: #19456B; margin-bottom: 15px;"><i class="fas fa-user"></i> ${data.nom}</h3>
                    <p><strong>Matricule:</strong> ${data.matricule}</p>
                    <p><strong>Métier:</strong> ${data.metier}</p>
                    <p><strong>Date d'embauche:</strong> ${new Date(data.date_embauche).toLocaleDateString('fr-FR')}</p>
                </div>

                <div class="section-title">Calcul du Salaire</div>
                <table style="width: 100%; margin-bottom: 20px;">
                    <tr>
                        <td><strong>Salaire journalier:</strong></td>
                        <td>${parseFloat(data.salaire_jour).toFixed(2)} DH × ${jours} jours</td>
                        <td style="text-align: right;">${(data.salaire_jour * jours).toFixed(2)} DH</td>
                    </tr>
                    <tr>
                        <td><strong>Prime:</strong></td>
                        <td></td>
                        <td style="text-align: right;">${parseFloat(data.prime).toFixed(2)} DH</td>
                    </tr>
                    <tr>
                        <td><strong>Avantage en nature:</strong></td>
                        <td></td>
                        <td style="text-align: right;">${parseFloat(data.avantage_nature).toFixed(2)} DH</td>
                    </tr>
                    <tr style="background: #e3f2fd; font-weight: bold;">
                        <td colspan="2"><strong>Salaire Brut:</strong></td>
                        <td style="text-align: right;">${brut.toFixed(2)} DH</td>
                    </tr>
                </table>

                <div class="section-title">Déductions</div>
                <table style="width: 100%; margin-bottom: 20px;">
                    <tr>
                        <td><strong>CNSS (${data.taux_cnss}%):</strong></td>
                        <td style="text-align: right; color: #dc3545;">-${cnss.toFixed(2)} DH</td>
                    </tr>
                    <tr>
                        <td><strong>Retraite CIMR (${data.taux_retraite_cimr}%):</strong></td>
                        <td style="text-align: right; color: #dc3545;">-${retraite.toFixed(2)} DH</td>
                    </tr>
                    <tr>
                        <td><strong>AMO (${data.taux_amo}%):</strong></td>
                        <td style="text-align: right; color: #dc3545;">-${amo.toFixed(2)} DH</td>
                    </tr>
                    <tr>
                        <td><strong>IGR (${data.taux_prelevement_igr}%):</strong></td>
                        <td style="text-align: right; color: #dc3545;">-${igr.toFixed(2)} DH</td>
                    </tr>
                    <tr>
                        <td><strong>Avance:</strong></td>
                        <td style="text-align: right; color: #dc3545;">-${parseFloat(data.avance).toFixed(2)} DH</td>
                    </tr>
                    <tr>
                        <td><strong>Prêt:</strong></td>
                        <td style="text-align: right; color: #dc3545;">-${parseFloat(data.pret).toFixed(2)} DH</td>
                    </tr>
                    <tr style="background: #ffebee; font-weight: bold;">
                        <td><strong>Total Déductions:</strong></td>
                        <td style="text-align: right; color: #dc3545;">-${totalDeductions.toFixed(2)} DH</td>
                    </tr>
                </table>

                <div style="background: linear-gradient(135deg, #16C79A 0%, #11698E 100%); color: white; padding: 20px; border-radius: 10px; text-align: center;">
                    <h3 style="margin-bottom: 10px;">Salaire Net à Payer</h3>
                    <div style="font-size: 32px; font-weight: bold;">${net.toFixed(2)} DH</div>
                    <p style="margin-top: 10px; opacity: 0.9;">Période: ${new Date(data.date_salaire).toLocaleDateString('fr-FR', {month: 'long', year: 'numeric'})}</p>
                    ${data.date_payee ? `<p style="margin-top: 5px; opacity: 0.9;">Payé le: ${new Date(data.date_payee).toLocaleDateString('fr-FR')}</p>` : '<p style="margin-top: 5px; opacity: 0.9;">Non encore payé</p>'}
                </div>
            `;

            document.getElementById('detailsContent').innerHTML = html;
            document.getElementById('detailsModal').classList.add('active');
        }

        function closeDetailsModal() {
            document.getElementById('detailsModal').classList.remove('active');
        }

        function searchTable() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('salaireTable');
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