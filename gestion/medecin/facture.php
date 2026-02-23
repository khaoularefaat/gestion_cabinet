<?php
session_start();
include "../../backend/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'medecin') {
    header("Location: ../../backend/login.php");
    exit;
}


function getInvoiceNumber($conn, $reservationId) {
    // Check if this reservation already has an invoice number
    $stmt = $conn->prepare("SELECT document_number FROM document_numbers WHERE rendez_vous_id = ? AND document_type = 'facture' LIMIT 1");
    $stmt->execute([$reservationId]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        return $existing['document_number'];
    }
    
    // Get the starting number and prefix from company settings
    $companyStmt = $conn->prepare("SELECT facture_number_start, facture_prefix FROM clinic_config LIMIT 1");
    $companyStmt->execute();
    $company = $companyStmt->fetch(PDO::FETCH_ASSOC);
    $startNumber = $company['facture_number_start'] ?? 1;
    $prefix = $company['facture_prefix'] ?? '';
    
    // Find the highest existing invoice number (extract just the numeric part)
    $maxStmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING_INDEX(document_number, '-', -1) AS UNSIGNED)) as max_num FROM document_numbers WHERE document_type = 'facture'");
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
    $insertStmt = $conn->prepare("INSERT INTO document_numbers (rendez_vous_id, document_type, document_number) VALUES (?, 'facture', ?)");
    $insertStmt->execute([$reservationId, $invoiceNumber]);
    
    return $invoiceNumber;
}
// Check if medecin_id is set in session
if (!isset($_SESSION['medecin_id'])) {
    die("Erreur: ID du médecin non trouvé dans la session");
}

$medecin_id = $_SESSION['medecin_id'];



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



$tvaRate = !empty($infoClinique['tva_rate']) ? (float)$infoClinique['tva_rate'] / 100 : 0.20;
$tva = $rendezVous['prix_visite'] * $tvaRate;
$total = $rendezVous['prix_visite'] + $tva;

if (isset($_POST['update_payment'])) {
    $payment_status = $_POST['payment_status'];
    $mode_paiement = $_POST['mode_paiement'] ?? null;
    
    if ($payment_status === 'payee') {
        $montant_paye = $total;
    } elseif ($payment_status === 'partiel') {
        $montant_paye = isset($_POST['montant_paye']) ? floatval($_POST['montant_paye']) : 0;
    } else {
        $montant_paye = 0;
    }
    
    $stmt = $pdo->prepare("UPDATE rendez_vous SET payment_status = ?, mode_paiement = ?, montant_paye = ? WHERE id = ?");
    $stmt->execute([$payment_status, $mode_paiement, $montant_paye, $id]);
    
    header("Location: facture.php?id=" . $id);
    exit;
}

$paymentStatus = $rendezVous['payment_status'] ?? 'non_payee';
$isPaid = ($paymentStatus === 'payee');

$montantPaye = isset($rendezVous['montant_paye']) ? floatval($rendezVous['montant_paye']) : 0;
$montantRestant = $total - $montantPaye;

$typeRendezVous = $rendezVous['type'] ?? 'visite';
$invoiceNumber = getInvoiceNumber($pdo, $id);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Facture #<?= htmlspecialchars($invoiceNumber) ?></title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    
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

    .payment-control {
      flex: 0 0 340px;
      background: #fff;
      padding: 24px;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
      border: 1px solid #e2e8f0;
      position: sticky;
      top: 20px;
    }

    .payment-control h3 {
      margin: 0 0 18px 0;
      font-size: 17px;
      color: #2c5282;
      font-weight: 700;
    }

    .payment-control select,
    .payment-control input {
      width: 100%;
      padding: 12px;
      margin-bottom: 14px;
      border: 2px solid #e8eaf6;
      border-radius: 10px;
      font-size: 14px;
      transition: all 0.3s;
      background: #fff;
    }

    .payment-control select:focus,
    .payment-control input:focus {
      outline: none;
      border-color: #2c5282;
      box-shadow: 0 0 0 3px rgba(44, 82, 130, 0.1);
    }

    .payment-control button {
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
    }

    .payment-control button:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(44, 82, 130, 0.3);
      background: #1e3a5f;
    }

    .payment-control label {
      display: block;
      margin-bottom: 6px;
      font-weight: 600;
      font-size: 13px;
      color: #4a5568;
    }

    .payment-control small {
      display: block;
      margin-top: -10px;
      margin-bottom: 14px;
      color: #718096;
      font-size: 12px;
    }

    .invoice {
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

    .header-badges {
      display: flex;
      flex-direction: column;
      gap: 12px;
      align-items: flex-end;
    }

    .status-badge {
      padding: 10px 22px;
      border-radius: 8px;
      font-weight: 700;
      font-size: 13px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .status-paid { 
      background: #48bb78;
      color: #fff;
    }
    .status-pending { 
      background: #ed8936;
      color: #fff;
    }
    .status-unpaid { 
      background: #e53e3e;
      color: #fff;
    }

    .type-badge {
      padding: 10px 20px;
      border-radius: 8px;
      font-weight: 700;
      font-size: 12px;
      text-transform: uppercase;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      letter-spacing: 0.5px;
    }

    .type-visite {
      background: #2c5282;
      color: #fff;
      box-shadow: 0 2px 8px rgba(44, 82, 130, 0.3);
    }

    .type-operation {
      background: #2b6cb0;
      color: #fff;
      box-shadow: 0 2px 8px rgba(43, 108, 176, 0.3);
    }

    .type-urgence {
      background: #e53e3e;
      color: #fff;
      box-shadow: 0 2px 8px rgba(229, 62, 62, 0.3);
      animation: pulse-glow 2s ease-in-out infinite;
    }

    @keyframes pulse-glow {
      0%, 100% { box-shadow: 0 2px 8px rgba(229, 62, 62, 0.3); }
      50% { box-shadow: 0 2px 15px rgba(229, 62, 62, 0.6); }
    }

    .company, .invoice-info, .client {
      margin-bottom: 30px;
    }

    .company strong, .client strong {
      display: block;
      margin-bottom: 10px;
      color: #2c5282;
      font-size: 17px;
      font-weight: 700;
    }

    .company p, .client p, .invoice-info p {
      margin: 6px 0;
      color: #4a5568;
      font-size: 14px;
      line-height: 1.6;
    }

    .company-legal {
      margin-top: 12px;
      padding-top: 12px;
      border-top: 1px solid #e2e8f0;
    }

    .company-legal p {
      font-size: 12px;
      color: #718096;
    }

    .invoice-info {
      text-align: right;
    }

    .invoice-info p strong {
      color: #2c5282;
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
    }

    tr:last-child td {
      border-bottom: none;
    }

    .right {
      text-align: right;
    }

    .total-row {
      background: #f7fafc;
      font-weight: 600;
    }

    .grand-total {
      background: #2c5282;
      color: #fff;
      font-size: 17px;
    }

    .grand-total td {
      border-bottom: none;
    }

    .notes {
      background: #fffaf0;
      padding: 22px;
      border-left: 5px solid #ed8936;
      margin: 35px 0;
      font-size: 13px;
      line-height: 1.7;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(237, 137, 54, 0.1);
    }

    .notes strong {
      display: block;
      margin-bottom: 12px;
      color: #d9534f;
      font-size: 15px;
    }

    .footer {
      text-align: center;
      margin-top: 45px;
      padding-top: 25px;
      border-top: 3px solid #2c5282;
      color: #718096;
      font-size: 13px;
    }

    @media print {
      body { background: #fff; padding: 0; }
      .print-btn, .payment-control { display: none; }
      .container { display: block; }
      .invoice { box-shadow: none; margin: 0; border-radius: 0; }
      .type-urgence { animation: none; }
    }

    @media (max-width: 1200px) {
      .container { flex-direction: column; }
      .payment-control { flex: 1; width: 100%; position: static; }
    }

    @media (max-width: 768px) {
      .header { flex-direction: column; }
      .header-badges { align-items: flex-start; margin-top: 15px; }
      .invoice-info { text-align: left; margin-top: 20px; }
      .invoice { padding: 30px 20px; }
    }
  </style>
</head>
<body>

<button class="print-btn" onclick="window.print()">🖨️ Imprimer / Télécharger PDF</button>

<div class="container">

  <div class="payment-control">
    <h3>💳 Statut de Paiement</h3>
    <p style="margin-bottom: 15px; font-size: 14px; color: #666; padding: 12px; background: #f7fafc; border-radius: 8px;">
      <strong style="color: #2c5282;">Montant total:</strong><br>
      <span style="font-size: 20px; color: #2c5282; font-weight: 700;"><?= number_format($total, 2, '.', ' ') ?> MAD</span>
    </p>
    <form method="post">
      <label>Statut:</label>
      <select name="payment_status" id="payment_status" onchange="togglePaymentFields()">
        <option value="non_payee" <?= $paymentStatus === 'non_payee' ? 'selected' : '' ?>>Non Payée</option>
        <option value="partiel" <?= $paymentStatus === 'partiel' ? 'selected' : '' ?>>Partiellement Payée</option>
        <option value="payee" <?= $paymentStatus === 'payee' ? 'selected' : '' ?>>Payée</option>
      </select>
      
      <div id="payment_method_div" style="<?= $paymentStatus === 'non_payee' ? 'display:none;' : '' ?>">
        <label>Mode de paiement:</label>
        <select name="mode_paiement">
          <option value="">Sélectionner...</option>
          <option value="Espèces" <?= ($rendezVous['mode_paiement'] ?? '') === 'Espèces' ? 'selected' : '' ?>>Espèces</option>
          <option value="Carte bancaire" <?= ($rendezVous['mode_paiement'] ?? '') === 'Carte bancaire' ? 'selected' : '' ?>>Carte bancaire</option>
          <option value="Virement" <?= ($rendezVous['mode_paiement'] ?? '') === 'Virement' ? 'selected' : '' ?>>Virement</option>
          <option value="Chèque" <?= ($rendezVous['mode_paiement'] ?? '') === 'Chèque' ? 'selected' : '' ?>>Chèque</option>
        </select>
      </div>
        
      <div id="montant_paye_div" style="<?= $paymentStatus !== 'partiel' ? 'display:none;' : '' ?>">
        <label>Montant payé (MAD):</label>
        <input type="number" 
               name="montant_paye" 
               id="montant_paye_input"
               step="0.01" 
               min="0.01" 
               max="<?= $total ?>"
               value="<?= $montantPaye > 0 ? $montantPaye : '' ?>"
               placeholder="Ex: <?= number_format($total / 2, 2) ?>"
               oninput="calculateRemaining()">
        <small>Max: <?= number_format($total, 2, '.', ' ') ?> MAD</small>
        
        <div id="remaining_amount" style="padding: 10px; background: #fffaf0; border-radius: 8px; margin-top: -5px; display: <?= $montantPaye > 0 ? 'block' : 'none' ?>;">
          <small style="color: #c53030; font-weight: 600;">Restant: <span id="remaining_value"><?= number_format($montantRestant, 2, '.', ' ') ?></span> MAD</small>
        </div>
      </div>
      
      <button type="submit" name="update_payment">✓ Mettre à jour</button>
    </form>
  </div>

  <div class="invoice">

    <div class="header">
      <div class="logo">
        <?php if ($infoClinique['logo']): ?>
          <img src="/clinique/<?= htmlspecialchars($infoClinique['logo']) ?>" alt="Logo">
        <?php endif; ?>
        <h2><?= htmlspecialchars($infoClinique['nom_clinique']) ?></h2>
      </div>
      <div class="header-badges">
        <div class="type-badge type-<?= htmlspecialchars($typeRendezVous) ?>">
          <?php 
            $typeLabels = [
              'visite' => 'VISITE',
              'operation' => 'OPÉRATION',
              'urgence' => 'URGENCE'
            ];
            
            echo ' ' . ($typeLabels[$typeRendezVous] ?? strtoupper($typeRendezVous));
          ?>
        </div>
        
        <div class="status-badge <?php 
          if ($paymentStatus === 'payee') echo 'status-paid';
          elseif ($paymentStatus === 'partiel') echo 'status-pending';
          else echo 'status-unpaid';
        ?>">
          <?php 
            if ($paymentStatus === 'payee') echo 'PAYÉE';
            elseif ($paymentStatus === 'partiel') echo 'PAIEMENT PARTIEL';
            else echo 'NON PAYÉE';
          ?>
        </div>
      </div>
    </div>

    <div class="company">
      <strong><?= htmlspecialchars($infoClinique['nom_clinique']) ?></strong>
      <p><?= htmlspecialchars($infoClinique['adresse']) ?></p>
      <p><?= htmlspecialchars($infoClinique['ville']) ?>, <?= htmlspecialchars($infoClinique['code_postal']) ?></p>
      <p><?= htmlspecialchars($infoClinique['pays']) ?></p>
      <p>Tél: <?= htmlspecialchars($infoClinique['telephone']) ?></p>
      <p>Email: <?= htmlspecialchars($infoClinique['email']) ?></p>
      <?php if ($infoClinique['ice'] || $infoClinique['rc']): ?>
      <div class="company-legal">
        <?php if ($infoClinique['ice']): ?><p>ICE: <?= htmlspecialchars($infoClinique['ice']) ?></p><?php endif; ?>
        <?php if ($infoClinique['rc']): ?><p>RC: <?= htmlspecialchars($infoClinique['rc']) ?></p><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>

    <div class="invoice-info">
      <p><strong>Facture #<?= htmlspecialchars($invoiceNumber) ?></strong></p>
      <p>Date de facturation : <?= htmlspecialchars($date['date_planning']) ?></p>
      <p>Date d'échéance : <?= htmlspecialchars($date['date_planning']) ?></p>
    </div>

    <div class="client">
      <strong>Facturé à :</strong>
      <?php if ($patient): ?>
        <p><?= htmlspecialchars($patient['prenom'] ?? '') ?> <?= htmlspecialchars($patient['nom'] ?? '') ?></p>
        <?php if (!empty($patient['adresse'])): ?>
          <p><?= htmlspecialchars($patient['adresse']) ?></p>
        <?php endif; ?>
        <?php if (!empty($patient['telephone'])): ?>
          <p>Tél: <?= htmlspecialchars($patient['telephone']) ?></p>
        <?php endif; ?>
        <?php if (!empty($patient['email'])): ?>
          <p>Email: <?= htmlspecialchars($patient['email']) ?></p>
        <?php endif; ?>
      <?php else: ?>
        <p>Patient non spécifié</p>
      <?php endif; ?>
    </div>

    <h3 class="section-title">Détails de la Consultation</h3>
    <table>
      <thead>
        <tr>
          <th>Description</th>
          <th style="width: 120px; text-align: right;">Montant</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>
            <strong><?= htmlspecialchars($medecin['nom']) ?></strong>
            <br>
            <small>Spécialité: <?= htmlspecialchars($medecin['specialite'] ?? 'N/A') ?></small>
            <br>
            
            <small>Numéro de série: <?= htmlspecialchars($medecin['num_serie'] ?? 'N/A') ?></small>
            <br>
            <small>Date: <?= htmlspecialchars($date['date_planning'] ?? 'N/A') ?></small>
            <br>
            <small>Type: <span class="type-badge type-<?= htmlspecialchars($typeRendezVous) ?>" style="padding: 4px 12px; font-size: 11px;">
              <?= $typeLabels[$typeRendezVous] ?? strtoupper($typeRendezVous) ?>
            </span></small>
          </td>
          <td class="right"><?= htmlspecialchars($rendezVous['prix_visite']) ?> MAD</td>
        </tr>
        
        <tr>
          <td class="right"><strong>Sous-total</strong></td>
          <td class="right"><?= htmlspecialchars($rendezVous['prix_visite']) ?> MAD</td>
        </tr>
        
        <tr>
          <td class="right">TVA (<?= number_format($tvaRate * 100, 0) ?>%)</td>
          <td class="right"><?= number_format($tva, 2, '.', ' ') ?> MAD</td>
        </tr>
        
        <tr class="grand-total">
          <td class="right"><strong>TOTAL TTC</strong></td>
          <td class="right"><strong><?= number_format($total, 2, '.', ' ') ?> MAD</strong></td>
        </tr>
      </tbody>
    </table>

    <h3 class="section-title">Informations de Paiement</h3>
    <table>
      <thead>
        <tr>
          <th>Date</th>
          <th>Mode de paiement</th>
          <th>Statut</th>
          <th style="text-align: right;">Montant</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($paymentStatus === 'payee'): ?>
        <tr>
          <td><?= htmlspecialchars($date['date_planning'] ?? 'N/A') ?></td>
          <td><?= htmlspecialchars($rendezVous['mode_paiement'] ?? 'Non spécifié') ?></td>
          <td><span style="color: #48bb78; font-weight: 600;">✓ Payé</span></td>
          <td class="right"><?= number_format($total, 2, '.', ' ') ?> MAD</td>
        </tr>
        <tr class="total-row">
          <td colspan="3" class="right"><strong>Solde</strong></td>
          <td class="right"><strong style="color: #48bb78;">0.00 MAD</strong></td>
        </tr>
        
        <?php elseif ($paymentStatus === 'partiel'): ?>
        <tr>
          <td><?= htmlspecialchars($date['date_planning'] ?? 'N/A') ?></td>
          <td><?= htmlspecialchars($rendezVous['mode_paiement'] ?? 'Non spécifié') ?></td>
          <td><span style="color: #ed8936; font-weight: 600;">⚠ Partiel</span></td>
          <td class="right"><?= number_format($montantPaye, 2, '.', ' ') ?> MAD</td>
        </tr>
        <tr class="total-row">
          <td colspan="3" class="right"><strong>Montant restant dû</strong></td>
          <td class="right"><strong style="color: #ed8936;"><?= number_format($montantRestant, 2, '.', ' ') ?> MAD</strong></td>
        </tr>
        
        <?php else: ?>
        <tr>
          <td colspan="4" style="text-align: center; color: #e53e3e; font-weight: 600; padding: 20px;">
            ✗ Aucun paiement enregistré
          </td>
        </tr>
        <tr class="total-row">
          <td colspan="3" class="right"><strong>Montant total dû</strong></td>
          <td class="right"><strong style="color: #e53e3e;"><?= number_format($total, 2, '.', ' ') ?> MAD</strong></td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <div class="footer">
      <p><strong><?= htmlspecialchars($infoClinique['nom_clinique']) ?></strong></p>
      <p>Merci de votre confiance !</p>
      <p style="margin-top: 10px;">Document généré le <?= date('d/m/Y à H:i') ?></p>
    </div>

  </div>

</div>

<script>
function togglePaymentFields() {
  const status = document.getElementById('payment_status').value;
  const methodDiv = document.getElementById('payment_method_div');
  const montantDiv = document.getElementById('montant_paye_div');
  
  if (status === 'non_payee') {
    methodDiv.style.display = 'none';
    montantDiv.style.display = 'none';
  } else if (status === 'partiel') {
    methodDiv.style.display = 'block';
    montantDiv.style.display = 'block';
  } else {
    methodDiv.style.display = 'block';
    montantDiv.style.display = 'none';
  }
}

function calculateRemaining() {
  const total = <?= $total ?>;
  const paid = parseFloat(document.getElementById('montant_paye_input').value) || 0;
  const remaining = total - paid;
  
  const remainingDiv = document.getElementById('remaining_amount');
  const remainingValue = document.getElementById('remaining_value');
  
  if (paid > 0 && paid < total) {
    remainingDiv.style.display = 'block';
    remainingValue.textContent = remaining.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$& ');
  } else {
    remainingDiv.style.display = 'none';
  }
}
</script>

</body>
</html>