<?php
session_start();
include "../../backend/db.php";
// Check if user is logged in as medecin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'medecin') {
    header("Location: ../../backend/login.php");
    exit;
}
















function getInvoiceNumber($conn, $reservationId) {
    // Check if this reservation already has an invoice number
    $stmt = $conn->prepare("SELECT document_number FROM document_numbers WHERE rendez_vous_id = ? AND document_type = 'ordonnance' LIMIT 1");
    $stmt->execute([$reservationId]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        return $existing['document_number'];
    }
    
    // Get the starting number and prefix from company settings
    $companyStmt = $conn->prepare("SELECT ordonnance_number_start, ordonnance_prefix FROM clinic_config LIMIT 1");
    $companyStmt->execute();
    $company = $companyStmt->fetch(PDO::FETCH_ASSOC);
    $startNumber = $company['ordonnance_number_start'] ?? 1;
    $prefix = $company['ordonnance_prefix'] ?? '';
    
    // Find the highest existing invoice number (extract just the numeric part)
    $maxStmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING_INDEX(document_number, '-', -1) AS UNSIGNED)) as max_num FROM document_numbers WHERE document_type = 'ordonnance'");
    $maxStmt->execute();
    $maxResult = $maxStmt->fetch(PDO::FETCH_ASSOC);
    $maxNum = $maxResult['max_num'] ?? 0;
    
    // Use the higher of: (max existing number + 1) or (start number)
    $nextNumber = max($maxNum + 1, $startNumber);
    
    // Format with optional prefix: PREFIX-YYYY-NNNN (e.g., FA-2025-0001 or 2025-0001)
    $invoiceNumber = '';
    if (!empty($prefix)) {
        $invoiceNumber = strtoupper($prefix) . '-';
    }
    $invoiceNumber .=  str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    
    // Save this invoice number
    $insertStmt = $conn->prepare("INSERT INTO document_numbers (rendez_vous_id, document_type, document_number) VALUES (?, 'ordonnance', ?)");
    $insertStmt->execute([$reservationId, $invoiceNumber]);
    
    return $invoiceNumber;
}












$cliniqueStmt = $pdo->prepare("SELECT * FROM clinic_config LIMIT 1");
$cliniqueStmt->execute();
$infoClinique = $cliniqueStmt->fetch(PDO::FETCH_ASSOC);

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    die("ID de rendez-vous invalide.");
}

$rdvStmt = $pdo->prepare("SELECT * FROM rendez_vous WHERE id = ? LIMIT 1");
$rdvStmt->execute([$id]);
$rendezVous = $rdvStmt->fetch(PDO::FETCH_ASSOC);
if (!$rendezVous) die("Rendez-vous introuvable.");
$contractNumber = getInvoiceNumber($pdo, $id);
$patient = null;
if (!empty($rendezVous['id_patient'])) {
    $pStmt = $pdo->prepare("SELECT * FROM patient WHERE id = ? LIMIT 1");
    $pStmt->execute([$rendezVous['id_patient']]);
    $patient = $pStmt->fetch(PDO::FETCH_ASSOC);
}

$medecin = null;
if (!empty($rendezVous['id_medecin'])) {
    $mStmt = $pdo->prepare("SELECT * FROM medecin WHERE id = ? LIMIT 1");
    $mStmt->execute([$rendezVous['id_medecin']]);
    $medecin = $mStmt->fetch(PDO::FETCH_ASSOC);
}

$date = null;
if (!empty($rendezVous['id_planning'])) {
    $dStmt = $pdo->prepare("SELECT * FROM planning WHERE id = ? LIMIT 1");
    $dStmt->execute([$rendezVous['id_planning']]);
    $date = $dStmt->fetch(PDO::FETCH_ASSOC);
}


$medicamentsStmt = $pdo->prepare("SELECT * FROM ordonnance_medicaments WHERE id_rendez_vous = ?");
$medicamentsStmt->execute([$id]);
$medicaments = $medicamentsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ordonnance #<?= htmlspecialchars($contractNumber) ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
        
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #e8ecf1;
            padding: 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }

        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #2c5282;
            color: #fff;
            border: none;
            padding: 14px 28px;
            font-size: 15px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(44, 82, 130, 0.3);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .print-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(44, 82, 130, 0.4);
            background: #1e3a5f;
        }

        .gestion-panel {
            flex: 0 0 340px;
            background: #fff;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
            position: sticky;
            top: 20px;
        }

        .panel-header h2 {
            margin: 0 0 15px 0;
            font-size: 17px;
            color: #2c5282;
            font-weight: 700;
        }

        .patient-mini {
            font-size: 13px;
            color: #4a5568;
            line-height: 1.7;
            padding: 12px;
            background: #f7fafc;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .patient-mini strong {
            color: #2c5282;
        }

        .btn {
            width: 100%;
            padding: 14px;
            background: #2c5282;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(44, 82, 130, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(44, 82, 130, 0.3);
            background: #1e3a5f;
        }

        .medicaments-list {
            margin-top: 20px;
        }

        .medicaments-list h3 {
            font-size: 15px;
            color: #2c5282;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
            font-weight: 700;
        }

        .med-item {
            background: #f7fafc;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            border-left: 3px solid #2c5282;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .med-item-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 8px;
        }

        .med-name {
            font-weight: 600;
            color: #2c5282;
            font-size: 14px;
        }

        .med-actions {
            display: flex;
            gap: 5px;
        }

        .btn-icon {
            padding: 5px 10px;
            border: 1px solid #e2e8f0;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.2s;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .btn-icon:hover {
            background: #2c5282;
            color: white;
            border-color: #2c5282;
            transform: translateY(-1px);
        }

        .med-details {
            font-size: 12px;
            color: #4a5568;
            line-height: 1.6;
        }

        .empty-state {
            text-align: center;
            padding: 30px 20px;
            color: #718096;
            font-size: 13px;
        }

        .ordonnance-wrapper {
            flex: 1;
            background: #fff;
            padding: 50px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            border-radius: 12px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 40px;
            padding-bottom: 25px;
            border-bottom: 3px solid #2c5282;
        }

        .logo {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .logo img {
            max-width: 130px;
            max-height: 90px;
            margin-bottom: 12px;
            border-radius: 8px;
        }

        .logo h2 {
            color: #2c5282;
            font-size: 26px;
            margin: 0;
            font-weight: 700;
        }

        .clinic-info {
            flex: 1;
        }

        .clinic-name {
            font-size: 26px;
            color: #2c5282;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .clinic-details {
            font-size: 13px;
            line-height: 1.8;
            color: #4a5568;
        }

        .header-logo img {
            max-width: 130px;
            max-height: 90px;
            margin-bottom: 12px;
            border-radius: 8px;
        }

        .section-title {
            color: #2c5282;
            font-size: 19px;
            margin: 35px 0 18px 0;
            padding-bottom: 10px;
            border-bottom: 3px solid #2c5282;
            font-weight: 700;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 25px;
            overflow: hidden;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        th, td {
            padding: 14px;
            text-align: left;
        }

        th {
            background: #2c5282;
            color: #fff;
            font-weight: 600;
            font-size: 14px;
            letter-spacing: 0.3px;
        }

        td {
            border-bottom: 1px solid #e2e8f0;
            background: #fff;
            color: #4a5568;
            font-size: 14px;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .patient-table td:first-child {
            font-weight: 600;
            color: #2c5282;
            width: 30%;
        }

        .prescription-table td:first-child {
            text-align: center;
            font-weight: bold;
            width: 8%;
            color: #2c5282;
        }

        .prescription-table td strong {
            color: #2c5282;
        }

        .footer-area {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 50px;
            padding-top: 25px;
            border-top: 3px solid #2c5282;
        }

        .date-info {
            font-size: 13px;
            color: #4a5568;
        }

        .date-info strong {
            display: block;
            color: #2c5282;
            margin-bottom: 5px;
            font-size: 15px;
        }

        .signature-area {
            text-align: center;
            min-width: 200px;
        }

        .signature-box {
            height: 80px;
            border: 2px dashed #2c5282;
            border-radius: 8px;
            margin-bottom: 10px;
            background: #f7fafc;
        }

        .signature-label {
            font-size: 12px;
            color: #2c5282;
            font-weight: 600;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            padding: 20px 25px;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #2c5282;
            color: white;
            border-radius: 12px 12px 0 0;
        }

        .modal-header h3 {
            font-size: 18px;
            color: white;
            font-weight: 600;
        }

        .close {
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: white;
            line-height: 1;
        }

        .close:hover {
            color: #e2e8f0;
        }

        .modal-body {
            padding: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #2c5282;
            font-weight: 600;
            font-size: 13px;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #2c5282;
            box-shadow: 0 0 0 3px rgba(44, 82, 130, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 80px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 25px;
        }

        .btn-modal {
            padding: 12px 24px;
            border: 2px solid #2c5282;
            background: white;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            color: #2c5282;
            transition: all 0.3s;
        }

        .btn-modal:hover {
            background: #f7fafc;
        }

        .btn-modal-primary {
            background: #2c5282;
            color: white;
        }

        .btn-modal-primary:hover {
            background: #1e3a5f;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(44, 82, 130, 0.3);
        }

        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            display: none;
            font-size: 13px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }

        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .container {
                display: block;
            }

            .gestion-panel {
                display: none;
            }

            .print-btn {
                display: none;
            }

            .ordonnance-wrapper {
                box-shadow: none;
                border-radius: 0;
            }
        }

        @media (max-width: 1200px) {
            .container {
                flex-direction: column;
            }

            .gestion-panel {
                flex: 1;
                width: 100%;
                position: static;
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
            }
            
            .ordonnance-wrapper {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">🖨️ Imprimer / Télécharger PDF</button>

    <div class="container">
        <div class="gestion-panel">
            <div class="panel-header">
                <h2>🏥 Gestion de l'Ordonnance</h2>
                <div class="patient-mini">
                    <strong>Patient:</strong> <?= htmlspecialchars($patient['prenom'] ?? '') ?> <?= htmlspecialchars($patient['nom'] ?? '') ?><br>
                    <strong>Dossier:</strong> #<?= htmlspecialchars($contractNumber) ?>
                </div>
            </div>

            <div class="panel-content">
                <div id="alertBox" class="alert"></div>

                <button class="btn" onclick="ouvrirModal()">
                    ➕ Ajouter un Médicament
                </button>

                <div class="medicaments-list">
                    <h3>Médicaments (<?= count($medicaments) ?>)</h3>
                    
                    <div id="listeMedicaments">
                        <?php if (empty($medicaments)): ?>
                            <div class="empty-state">
                                Aucun médicament ajouté
                            </div>
                        <?php else: ?>
                            <?php foreach ($medicaments as $med): ?>
                            <div class="med-item" id="med-<?= $med['id'] ?>">
                                <div class="med-item-header">
                                    <div class="med-name"><?= htmlspecialchars($med['medicament']) ?></div>
                                    <div class="med-actions">
                                        <button class="btn-icon" onclick="modifierMedicament(<?= $med['id'] ?>)" title="Modifier">✏️</button>
                                        <button class="btn-icon" onclick="supprimerMedicament(<?= $med['id'] ?>)" title="Supprimer">🗑️</button>
                                    </div>
                                </div>
                                <div class="med-details">
                                    <?php if($med['forme']): ?>
                                        <strong>Forme:</strong> <?= htmlspecialchars($med['forme']) ?><br>
                                    <?php endif; ?>
                                    <strong>Posologie:</strong> <?= htmlspecialchars($med['posologie']) ?><br>
                                    <?php if($med['duree']): ?>
                                        <strong>Durée:</strong> <?= htmlspecialchars($med['duree']) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="ordonnance-wrapper">
            <div class="header">
                <div class="clinic-info">
                    <div class="clinic-name"><?= htmlspecialchars($infoClinique['nom_clinique']) ?></div>
                    <div class="clinic-details">
                        <?= htmlspecialchars($infoClinique['adresse']) ?><br>
                        <?= htmlspecialchars($infoClinique['ville']) ?>, <?= htmlspecialchars($infoClinique['pays']) ?><br>
                        ☎ <?= htmlspecialchars($infoClinique['telephone']) ?><br>
                        ✉ <?= htmlspecialchars($infoClinique['email']) ?>
                    </div>
                </div>
                <div class="header-logo">
                    <?php if ($infoClinique['logo']): ?>
                        <img src="/clinique/<?= htmlspecialchars($infoClinique['logo']) ?>" alt="Logo">
                    <?php endif; ?>
                </div>
            </div>

            <h3 class="section-title">📋 Informations du Patient</h3>
            <table class="patient-table">
                <tbody>
                    <tr>
                        <td>Nom Complet</td>
                        <td><?= htmlspecialchars($patient['prenom'] ?? '') ?> <?= htmlspecialchars($patient['nom'] ?? '') ?></td>
                    </tr>
                    <?php if (!empty($patient['adresse'])): ?>
                    <tr>
                        <td>Adresse</td>
                        <td><?= htmlspecialchars($patient['adresse']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td>Numéro de Dossier</td>
                        <td><?= htmlspecialchars($contractNumber) ?></td>
                    </tr>
                    <tr>
                        <td>Date de Consultation</td>
                        <td><?= htmlspecialchars($date['date_planning'] ?? 'N/A') ?></td>
                    </tr>
                </tbody>
            </table>

            <h3 class="section-title">💊 Prescription Médicale</h3>
            <table class="prescription-table">
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Médicament</th>
                        <th>Posologie & Instructions</th>
                        <th>Durée</th>
                    </tr>
                </thead>
                <tbody id="tableauPrescription">
                    <?php if (!empty($medicaments)): ?>
                        <?php $i = 1; ?>
                        <?php foreach ($medicaments as $med): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td>
                                <strong><?= htmlspecialchars($med['medicament']) ?></strong>
                                <?php if($med['forme']): ?>
                                    <br><small><?= htmlspecialchars($med['forme']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($med['posologie']) ?></td>
                            <td><?= htmlspecialchars($med['duree']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #718096; padding: 20px;">
                                Aucun médicament prescrit
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="footer-area">
                <div class="date-info">
                    <strong>Fait à <?= htmlspecialchars($infoClinique['ville']) ?></strong>
                    Le <?= date('d/m/Y') ?>
                </div>
                <div class="signature-area">
                    <div class="signature-box"></div>
                    <div class="signature-label">Signature et Cachet du Médecin</div>
                </div>
            </div>
        </div>
    </div>

    <div id="modalMedicament" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitre">Ajouter un Médicament</h3>
                <span class="close" onclick="fermerModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="formMedicament">
                    <input type="hidden" id="medicamentId" name="id">
                    <input type="hidden" name="id_rendez_vous" value="<?= $id ?>">

                    <div class="form-group">
                        <label for="medicament">Nom du Médicament *</label>
                        <input type="text" class="form-control" id="medicament" name="medicament" required>
                    </div>

                    <div class="form-group">
                        <label for="forme">Forme</label>
                        <input type="text" class="form-control" id="forme" name="forme" placeholder="Comprimé, Sirop, Gélule...">
                    </div>

                    <div class="form-group">
                        <label for="posologie">Posologie & Instructions *</label>
                        <textarea class="form-control" id="posologie" name="posologie" required placeholder="Ex: 1 comprimé 3 fois par jour après les repas"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="duree">Durée du Traitement</label>
                        <input type="text" class="form-control" id="duree" name="duree" placeholder="Ex: 7 jours, 2 semaines...">
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn-modal" onclick="fermerModal()">Annuler</button>
                        <button type="submit" class="btn-modal btn-modal-primary" id="btnSoumettre">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const modal = document.getElementById('modalMedicament');
        const form = document.getElementById('formMedicament');
        let modeEdition = false;

        function ouvrirModal() {
            modeEdition = false;
            document.getElementById('modalTitre').textContent = 'Ajouter un Médicament';
            form.reset();
            document.getElementById('medicamentId').value = '';
            modal.style.display = 'block';
        }

        function fermerModal() {
            modal.style.display = 'none';
            form.reset();
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                fermerModal();
            }
        }

        function afficherAlerte(message, type) {
            const alertBox = document.getElementById('alertBox');
            alertBox.className = 'alert alert-' + type;
            alertBox.textContent = message;
            alertBox.style.display = 'block';
            setTimeout(() => {
                alertBox.style.display = 'none';
            }, 4000);
        }

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(form);
            formData.append('action', modeEdition ? 'modifier' : 'ajouter');

            fetch('ajax_medicaments.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    afficherAlerte(data.message, 'success');
                    fermerModal();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    afficherAlerte(data.message, 'danger');
                }
            })
            .catch(error => {
                afficherAlerte('Erreur de connexion', 'danger');
            });
        });

        function modifierMedicament(id) {
            modeEdition = true;
            document.getElementById('modalTitre').textContent = 'Modifier le Médicament';

            const formData = new FormData();
            formData.append('action', 'get');
            formData.append('id', id);

            fetch('ajax_medicaments.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('medicamentId').value = data.data.id;
                    document.getElementById('medicament').value = data.data.medicament;
                    document.getElementById('forme').value = data.data.forme;
                    document.getElementById('posologie').value = data.data.posologie;
                    document.getElementById('duree').value = data.data.duree;
                    modal.style.display = 'block';
                } else {
                    afficherAlerte(data.message, 'danger');
                }
            });
        }

        function supprimerMedicament(id) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer ce médicament ?')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'supprimer');
            formData.append('id', id);

            fetch('ajax_medicaments.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    afficherAlerte(data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    afficherAlerte(data.message, 'danger');
                }
            });
        }
    </script>
</body>
</html>