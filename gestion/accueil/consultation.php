<?php
session_start();
include '../../backend/db.php';

// Check if user is logged in as medecin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin_service') {
    header("Location: ../../backend/login.php");
    exit;
}






// Handle status updates with price
if(isset($_POST['update_status']) && isset($_POST['rdv_id'])){
    $rdv_id = $_POST['rdv_id'];
    $new_status = $_POST['update_status'];
    
    
    
    
        // If status is being set to 'confirmee' and price is provided, update both
        if($new_status == 'confirmee' && isset($_POST['prix_visite']) && !empty($_POST['prix_visite'])) {
            $prix_visite = floatval($_POST['prix_visite']);
            $stmt = $pdo->prepare("UPDATE rendez_vous SET statut = ?, prix_visite = ? WHERE id = ?");
            $stmt->execute([$new_status, $prix_visite, $rdv_id]);
            $success = "Statut mis à jour avec succès avec un prix de {$prix_visite} DH !";
        } else {
        // Just update status without price
        $stmt = $pdo->prepare("UPDATE rendez_vous SET statut = ? WHERE id = ?");
        $stmt->execute([$new_status, $rdv_id]);
        
      
        
        $success = "Statut mis à jour avec succès !";
    }
   
}

// Handle consultation edit/update
if(isset($_POST['edit_consultation']) && isset($_POST['rdv_id'])){
    $rdv_id = $_POST['rdv_id'];
    $edit_date = $_POST['edit_date'];
    $edit_heure = $_POST['edit_heure'];
    $edit_prix = !empty($_POST['edit_prix']) ? floatval($_POST['edit_prix']) : null;
    
    // Verify this appointment belongs to the logged-in doctor
    $check_stmt = $pdo->prepare("SELECT id_medecin, id_planning FROM rendez_vous WHERE id = ?");
    $check_stmt->execute([$rdv_id]);
    $rdv = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    
        try {
            $pdo->beginTransaction();
            
            // Update planning date
            $stmt_planning = $pdo->prepare("UPDATE planning SET date_planning = ? WHERE id = ?");
            $stmt_planning->execute([$edit_date, $rdv['id_planning']]);
            
            // Update rendez-vous
            $stmt_rdv = $pdo->prepare("UPDATE rendez_vous SET heure_selectionnee = ?, prix_visite = ? WHERE id = ?");
            $stmt_rdv->execute([$edit_heure, $edit_prix, $rdv_id]);
            
            $pdo->commit();
            $success = "Consultation modifiée avec succès !";
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "Erreur lors de la modification : " . $e->getMessage();
        }
    
}

// Fetch reservations ONLY for the logged-in doctor
$sql = "SELECT 
            rv.id as rdv_id,
            rv.statut,
            rv.heure_selectionnee,
            rv.autre_date,
            rv.prix_visite,
            p.date_planning,
            p.heure_debut,
            p.heure_fin,
            pat.nom as patient_nom,
            pat.prenom as patient_prenom,
            pat.telephone,
            m.nom as medecin_nom,
            m.specialite
        FROM rendez_vous rv
        INNER JOIN planning p ON rv.id_planning = p.id
        INNER JOIN patient pat ON rv.id_patient = pat.id
        INNER JOIN medecin m ON rv.id_medecin = m.id
        ORDER BY p.date_planning DESC, rv.heure_selectionnee ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Consultations</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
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

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    text-align: center;
}

.stat-number {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 5px;
}

.stat-label {
    color: #666;
    font-size: 14px;
}

.stat-en_attente .stat-number { color: #ffc107; }
.stat-confirmee .stat-number { color: #28a745; }
.stat-refuser .stat-number { color: #dc3545; }
.stat-completer .stat-number { color: #6c757d; }

.table-container {
    background: white;
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #19456B;
    color: white;
    padding: 15px;
    text-align: left;
    font-weight: 600;
    position: sticky;
    top: 0;
}

td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
}

tr:hover {
    background: #f8f9fa;
}

.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: inline-block;
}

.status-en_attente {
    background: #fff3cd;
    color: #856404;
}

.status-confirmee {
    background: #d4edda;
    color: #155724;
}

.status-refuser, .status-annulee {
    background: #f8d7da;
    color: #721c24;
}

.status-completer {
    background: #d1ecf1;
    color: #0c5460;
}

.action-buttons {
    display: flex;
    gap: 8px;
    align-items: center;
}

.btn {
    border: none;
    padding: 8px 12px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.3s ease;
    font-weight: 600;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.btn-accept {
    background: #28a745;
    color: white;
}

.btn-reject {
    background: #dc3545;
    color: white;
}

.btn-complete {
    background: #17a2b8;
    color: white;
}

.btn-cancel {
    background: #6c757d;
    color: white;
}

.btn-edit {
    background: #ffc107;
    color: #000;
}

.btn-edit:hover {
    background: #e0a800;
}

.hour-badge {
    background: #16C79A;
    color: white;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
}

.autre-date-badge {
    background: #ffc107;
    color: #000;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

.price-badge {
    background: #007bff;
    color: white;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
}

.success-message {
    background: #d4edda;
    color: #155724;
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    border-left: 4px solid #28a745;
}

.error-message {
    background: #f8d7da;
    color: #721c24;
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    border-left: 4px solid #dc3545;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    animation: fadeIn 0.3s ease;
    overflow-y: auto;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background-color: white;
    margin: 3% auto;
    padding: 25px;
    border-radius: 16px;
    width: 90%;
    max-width: 500px;
    max-height: 95vh;
    overflow-y: auto;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
}

.modal-header h2 {
    color: #19456B;
    font-size: 22px;
}

.close {
    color: #999;
    font-size: 32px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s ease;
    line-height: 1;
}

.close:hover {
    color: #333;
    transform: scale(1.1);
}

.modal-body {
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
    font-size: 14px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 15px;
    transition: all 0.3s ease;
    font-family: "Nunito", sans-serif;
    background-color: white;
    color: #333;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #19456B;
    box-shadow: 0 0 0 3px rgba(25, 69, 107, 0.1);
}

.form-group input[type="date"]::-webkit-calendar-picker-indicator,
.form-group input[type="time"]::-webkit-calendar-picker-indicator {
    cursor: pointer;
    font-size: 18px;
}

.modal-footer {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.btn-modal {
    padding: 10px 20px;
    border-radius: 8px;
    border: none;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 15px;
}

.btn-modal-cancel {
    background: #f0f0f0;
    color: #666;
}

.btn-modal-cancel:hover {
    background: #e0e0e0;
}

.btn-modal-submit {
    background: #28a745;
    color: white;
}

.btn-modal-submit:hover {
    background: #218838;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
}

.btn-facture {
    background: #007bff;
    color: white;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.btn-facture:hover {
    background: #0056b3;
}

.btn-ordonnance {
    background: #6f42c1;
    color: white;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.btn-ordonnance:hover {
    background: #5a32a3;
}

@media (max-width: 768px) {
    .header {
        flex-direction: column;
        gap: 15px;
    }

    .table-container {
        overflow-x: scroll;
    }

    .modal-content {
        margin: 2% auto;
        width: 95%;
        padding: 20px;
        max-height: 96vh;
    }
    
    .form-group {
        margin-bottom: 12px;
    }
    
    .modal-header h2 {
        font-size: 18px;
    }
    
    .btn-modal {
        padding: 8px 16px;
        font-size: 14px;
    }
}
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fa-solid fa-calendar-check"></i> Consultations</h1>
        <a href="accueil.php" class="back-btn">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <div class="container">
        <?php if(isset($success)): ?>
            <div class="success-message">
                <i class="fa-solid fa-circle-check"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="error-message">
                <i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat-card stat-en_attente">
                <div class="stat-number">
                    <?php echo count(array_filter($reservations, fn($r) => $r['statut'] == 'en_attente')); ?>
                </div>
                <div class="stat-label">En Attente</div>
            </div>
            <div class="stat-card stat-confirmee">
                <div class="stat-number">
                    <?php echo count(array_filter($reservations, fn($r) => $r['statut'] == 'confirmee')); ?>
                </div>
                <div class="stat-label">Confirmées</div>
            </div>
            <div class="stat-card stat-refuser">
                <div class="stat-number">
                    <?php echo count(array_filter($reservations, fn($r) => $r['statut'] == 'refuser')); ?>
                </div>
                <div class="stat-label">Refusées</div>
            </div>
            <div class="stat-card stat-completer">
                <div class="stat-number">
                    <?php echo count(array_filter($reservations, fn($r) => $r['statut'] == 'completer')); ?>
                </div>
                <div class="stat-label">Complétées</div>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Patient</th>
                        <th>Téléphone</th>
                        <th>Date Planning</th>
                        <th>Heure Sélectionnée</th>
                        <th>Autre Date</th>
                        <th>Type</th>
                        <th>Prix</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($reservations)): ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 30px; color: #999;">
                                <i class="fa-solid fa-calendar-xmark" style="font-size: 48px; margin-bottom: 10px;"></i>
                                <br>Aucune consultation pour le moment
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($reservations as $rdv): ?>
                            <tr>
                                <td><?php echo $rdv['rdv_id']; ?></td>
                                <td><?php echo htmlspecialchars($rdv['patient_nom'] . ' ' . $rdv['patient_prenom']); ?></td>
                                <td><?php echo htmlspecialchars($rdv['telephone']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($rdv['date_planning'])); ?></td>
                                <td>
                                    <?php if($rdv['heure_selectionnee']): ?>
                                        <span class="hour-badge">
                                            <?php echo substr($rdv['heure_selectionnee'], 0, 5); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#999;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($rdv['autre_date']): ?>
                                        <span class="autre-date-badge">
                                            <?php echo date('d/m/Y', strtotime($rdv['autre_date'])); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#999;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>visite</td>
                                <td>
                                    <?php if($rdv['prix_visite']): ?>
                                        <span class="price-badge">
                                            <?php echo number_format($rdv['prix_visite'], 2); ?> DH
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#999;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $rdv['statut']; ?>">
                                        <?php 
                                        $statuts = [
                                            'en_attente' => 'En Attente',
                                            'confirmee' => 'Confirmée',
                                            'refuser' => 'Refusée',
                                            'annulee' => 'Annulée',
                                            'completer' => 'Complétée'
                                        ];
                                        echo $statuts[$rdv['statut']] ?? $rdv['statut'];
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <!-- Edit button available for all statuses -->
                                        <button type="button" class="btn btn-edit" 
                                            onclick="openEditModal(<?php echo htmlspecialchars(json_encode($rdv), ENT_QUOTES, 'UTF-8'); ?>)" 
                                            title="Modifier">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        
                                        <?php if($rdv['statut'] == 'en_attente'): ?>
                                            <button type="button" class="btn btn-accept" 
                                                onclick="openPriceModal(<?php echo $rdv['rdv_id']; ?>, '<?php echo htmlspecialchars($rdv['patient_nom'] . ' ' . $rdv['patient_prenom']); ?>')" 
                                                title="Accepter">
                                                <i class="fa-solid fa-check"></i>
                                            </button>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="rdv_id" value="<?php echo $rdv['rdv_id']; ?>">
                                                <button type="submit" name="update_status" value="refuser" class="btn btn-reject" title="Refuser" 
                                                    onclick="return confirm('Êtes-vous sûr de vouloir refuser ce rendez-vous ?')">
                                                    <i class="fa-solid fa-times"></i>
                                                </button>
                                            </form>
                                        <?php elseif($rdv['statut'] == 'confirmee'): ?>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="rdv_id" value="<?php echo $rdv['rdv_id']; ?>">
                                                <button type="submit" name="update_status" value="completer" class="btn btn-complete" title="Marquer comme complétée">
                                                    <i class="fa-solid fa-check-double"></i>
                                                </button>
                                            </form>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="rdv_id" value="<?php echo $rdv['rdv_id']; ?>">
                                                <button type="submit" name="update_status" value="annulee" class="btn btn-cancel" title="Annuler"
                                                    onclick="return confirm('Êtes-vous sûr de vouloir annuler ce rendez-vous ?')">
                                                    <i class="fa-solid fa-ban"></i>
                                                </button>
                                            </form>
                                        <?php elseif($rdv['statut'] == 'completer'): ?>
            <!-- Boutons pour Facture et Ordonnance -->
            <a href="facture.php?id=<?php echo $rdv['rdv_id']; ?>" 
               class="btn btn-facture" 
               title="Voir la facture"
               target="_blank">
                <i class="fa-solid fa-file-invoice-dollar"></i> Facture
            </a>
            <a href="ordonnance.php?id=<?php echo $rdv['rdv_id']; ?>" 
               class="btn btn-ordonnance" 
               title="Voir l'ordonnance"
               target="_blank">
                <i class="fa-solid fa-prescription"></i> Ordonnance
            </a>
        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fa-solid fa-pen-to-square"></i> Modifier la consultation</h2>
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            <form method="post" id="editForm">
                <div class="modal-body">
                    <p style="color: #666; margin-bottom: 20px; font-size: 14px;">
                        Patient: <strong id="editPatientName"></strong>
                    </p>
                    
                    <div class="form-group">
                        <label for="edit_date">
                            <i class="fa-solid fa-calendar"></i> Date de la consultation
                        </label>
                        <input type="date" 
                               id="edit_date" 
                               name="edit_date" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_heure">
                            <i class="fa-solid fa-clock"></i> Heure
                        </label>
                        <input type="time" 
                               id="edit_heure" 
                               name="edit_heure" 
                               required>
                    </div>
                    
                   
                    
                    <div class="form-group">
                        <label for="edit_prix">
                            <i class="fa-solid fa-coins"></i> Prix de la visite (DH)
                        </label>
                        <input type="number" 
                               id="edit_prix" 
                               name="edit_prix" 
                               step="0.01" 
                               min="0" 
                               placeholder="Ex: 200.00">
                    </div>
                    
                    <input type="hidden" name="rdv_id" id="edit_rdv_id">
                    <input type="hidden" name="edit_consultation" value="1">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modal btn-modal-cancel" onclick="closeEditModal()">
                        <i class="fa-solid fa-times"></i> Annuler
                    </button>
                    <button type="submit" class="btn-modal btn-modal-submit">
                        <i class="fa-solid fa-save"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Price Modal -->
    <div id="priceModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fa-solid fa-money-bill-wave"></i> Définir le prix</h2>
                <span class="close" onclick="closePriceModal()">&times;</span>
            </div>
            <form method="post" id="priceForm">
                <div class="modal-body">
                    <p style="color: #666; margin-bottom: 20px; font-size: 14px;">
                        Patient: <strong id="patientName"></strong>
                    </p>
                    <div class="form-group">
                        <label for="prix_visite">
                            <i class="fa-solid fa-coins"></i> Prix de la visite (DH)
                        </label>
                        <input type="number" 
                               id="prix_visite" 
                               name="prix_visite" 
                               step="0.01" 
                               min="0" 
                               placeholder="Ex: 200.00"
                               required>
                    </div>
                    <input type="hidden" name="rdv_id" id="modal_rdv_id">
                    <input type="hidden" name="update_status" value="confirmee">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modal btn-modal-cancel" onclick="closePriceModal()">
                        <i class="fa-solid fa-times"></i> Annuler
                    </button>
                    <button type="submit" class="btn-modal btn-modal-submit">
                        <i class="fa-solid fa-check"></i> Confirmer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openPriceModal(rdvId, patientName) {
            document.getElementById('priceModal').style.display = 'block';
            document.getElementById('modal_rdv_id').value = rdvId;
            document.getElementById('patientName').textContent = patientName;
            document.getElementById('prix_visite').focus();
        }

        function closePriceModal() {
            document.getElementById('priceModal').style.display = 'none';
            document.getElementById('priceForm').reset();
        }

        function openEditModal(rdvData) {
            document.getElementById('editModal').style.display = 'block';
            document.getElementById('edit_rdv_id').value = rdvData.rdv_id;
            document.getElementById('editPatientName').textContent = rdvData.patient_nom + ' ' + rdvData.patient_prenom;
            document.getElementById('edit_date').value = rdvData.date_planning;
            document.getElementById('edit_heure').value = rdvData.heure_selectionnee ? rdvData.heure_selectionnee.substring(0, 5) : '';
            
            document.getElementById('edit_prix').value = rdvData.prix_visite || '';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            document.getElementById('editForm').reset();
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const priceModal = document.getElementById('priceModal');
            const editModal = document.getElementById('editModal');
            if (event.target == priceModal) {
                closePriceModal();
            }
            if (event.target == editModal) {
                closeEditModal();
            }
        }

        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closePriceModal();
                closeEditModal();
            }
        });
    </script>
</body>
</html>