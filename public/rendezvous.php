<?php
include "../backend/db.php";

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST' ){
    
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $phone = $_POST['phone'];
    $specialite = $_POST['specialite'];
    $doctor_id = $_POST['doctor'];
    $planning_id = !empty($_POST['planning_id']) ? $_POST['planning_id'] : null;
    $heure_selectionnee = !empty($_POST['heure_selectionnee']) ? $_POST['heure_selectionnee'] : null;
    $autre_date = !empty($_POST['autre_date']) ? $_POST['autre_date'] : null;
    $message = $_POST['message'];

    // Check if selected hour already has 4 reservations (only if not autre_date and planning_id exists)
    if(!$autre_date && $heure_selectionnee && $planning_id){
        $check = $pdo->prepare("SELECT COUNT(*) FROM rendez_vous WHERE id_planning = ? AND heure_selectionnee = ? AND statut != 'refuser'");
        $check->execute([$planning_id, $heure_selectionnee]);
        $count = $check->fetchColumn();
        
        if($count >= 4){
            $error = "Ce créneau horaire est complet. Veuillez choisir une autre heure.";
        }
    }

    if(!isset($error)){
        // Insert patient first
        $stmt = $pdo->prepare("INSERT INTO patient (nom, prenom, telephone) VALUES (?, ?, ?)");
        $stmt->execute([$nom, $prenom, $phone]);
        $patient_id = $pdo->lastInsertId();

        // For autre_date, we need to handle planning_id specially
        if($autre_date && !$planning_id){
            // Create a new planning entry for the custom date
            $stmt_create = $pdo->prepare("INSERT INTO planning (id_medecin, date_planning, heure_debut, heure_fin) VALUES (?, ?, '09:00:00', '17:00:00')");
            $stmt_create->execute([$doctor_id, $autre_date]);
            $planning_id = $pdo->lastInsertId();
        }

        // Validate we have a planning_id before inserting
        if(!$planning_id){
            $error = "Erreur: Impossible de créer le rendez-vous. Veuillez réessayer.";
        } else {
            // Insert rendez-vous
            $stmt2 = $pdo->prepare("INSERT INTO rendez_vous (id_patient, id_medecin, id_planning, heure_selectionnee, autre_date, statut) VALUES (?, ?, ?, ?, ?, 'en_attente')");
            $stmt2->execute([$patient_id, $doctor_id, $planning_id, $heure_selectionnee, $autre_date]);

            $success = "Rendez-vous enregistré avec succès ! Vous recevrez une confirmation bientôt.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rendez Vous</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
<link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/general.css">
<link rel="stylesheet" href="../assets/css/rendezvous.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>
.slot-container {
    margin: 15px 0;
    padding: 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.slot-date-header {
    font-size: 18px;
    font-weight: 700;
    color: #19456B;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
}

.time-slot {
    display: flex;
    align-items: center;
    padding: 15px;
    margin: 10px 0;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #16C79A;
    cursor: pointer;
    transition: all 0.3s ease;
}

.time-slot:hover:not(.full) {
    transform: translateX(5px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    background: #e8f5f1;
}

.time-slot.selected {
    background: #19456B;
    color: white;
    border-left-color: #16C79A;
}

.time-slot.full {
    background: #f8d7da;
    border-left-color: #dc3545;
    cursor: not-allowed;
    opacity: 0.6;
}

.time-slot-time {
    font-weight: 700;
    font-size: 16px;
    min-width: 120px;
}

.time-slot-info {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-left: auto;
}

.slot-capacity {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 14px;
}

.slot-dots {
    display: flex;
    gap: 4px;
}

.dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #ddd;
}

.dot.filled {
    background: #16C79A;
}

.dot.full {
    background: #dc3545;
}

.autre-date-section {
    margin: 25px 0;
    padding: 20px;
    background: #fff3cd;
    border-radius: 12px;
    border-left: 4px solid #ffc107;
}

.autre-date-section label {
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 600;
    cursor: pointer;
    margin-bottom: 15px;
}

.autre-date-section input[type="checkbox"] {
    width: 20px;
    height: 20px;
    cursor: pointer;
}

.autre-date-input {
    display: none;
    margin-top: 10px;
}

.autre-date-input.show {
    display: block;
}

.autre-date-input input[type="date"] {
    width: 100%;
    padding: 12px;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 16px;
    font-family: "Nunito", sans-serif;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin: 20px 0;
    font-weight: 600;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border-left: 4px solid #28a745;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border-left: 4px solid #dc3545;
}

.empty-slots {
    text-align: center;
    padding: 40px;
    color: #666;
}

.empty-slots i {
    font-size: 48px;
    color: #ddd;
    margin-bottom: 15px;
}
</style>
</head>
<body>
<?php include "../includes/top_header.php" ?>
<?php include "../includes/navbar.php" ?>

<section class="rendezvous-form">
  <div class="container">
    <h2>Prendre un Rendez-vous</h2>

    <?php if(isset($success)): ?>
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <?php if(isset($error)): ?>
        <div class="alert alert-error">
            <i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form id="rendezvousForm" method="post">
      <div class="form-row">
        <div class="form-group">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" placeholder="Nom" required>
        </div>
        <div class="form-group">
          <label for="prenom">Prenom</label>
          <input type="text" id="prenom" name="prenom" placeholder="Prenom" required>
        </div>
        <div class="form-group">
          <label for="phone">Téléphone</label>
          <input type="tel" id="phone" name="phone" placeholder="06XXXXXXX" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="specialite">Spécialité</label>
          <select id="specialite" name="specialite" required>
            <option value="">-- Sélectionner --</option>
            <?php
            $specialites = $pdo->query("SELECT DISTINCT specialite FROM medecin WHERE specialite IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
            foreach($specialites as $s){
                echo "<option value='".htmlspecialchars($s)."'>".htmlspecialchars($s)."</option>";
            }
            ?>
          </select>
        </div>
        <div class="form-group">
          <label for="doctor">Médecin</label>
          <select id="doctor" name="doctor" required>
            <option value="">-- Sélectionner --</option>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group full-width">
          <label>Créneaux horaires disponibles</label>
          <div id="slots">
            <div class="empty-slots">
                <i class="fa-solid fa-calendar-xmark"></i>
                <p>Sélectionnez une spécialité et un médecin</p>
            </div>
          </div>
        </div>
      </div>

      <div class="autre-date-section">
        <label>
          <input type="checkbox" id="autre_date_check">
          <span><i class="fa-solid fa-calendar-plus"></i> Je souhaite proposer une autre date</span>
        </label>
        <div class="autre-date-input" id="autre_date_container">
          <input type="date" id="autre_date" name="autre_date" min="<?php echo date('Y-m-d'); ?>">
        </div>
      </div>

      <input type="hidden" id="selected_slot" name="planning_id">
      <input type="hidden" id="selected_hour" name="heure_selectionnee">

      <div class="form-row">
        <div class="form-group full-width">
          <label for="message">Message (optionnel)</label>
          <textarea id="message" name="message" placeholder="Votre message..." rows="4"></textarea>
        </div>
      </div>

      <div class="form-buttons">
        <button type="reset" class="cancel-btn">Annuler</button>
        <button type="submit" class="save-btn">Envoyer la demande</button>
      </div>
    </form>
  </div>
</section>

<script>
$(document).ready(function(){

    // Update doctors when specialty changes
    $('#specialite').change(function(){
        var specialite = $(this).val();
        $('#slots').html('<div class="empty-slots"><i class="fa-solid fa-spinner fa-spin"></i><p>Chargement...</p></div>');
        
        $.post('get_doctors.php', {specialite: specialite}, function(data){
            $('#doctor').html(data);
        });
    });

    // Update slots when doctor changes
    $('#doctor').change(function(){
        var doctor_id = $(this).val();
        if(doctor_id){
            $('#slots').html('<div class="empty-slots"><i class="fa-solid fa-spinner fa-spin"></i><p>Chargement des créneaux...</p></div>');
            
            $.post('get_planning.php', {doctor_id: doctor_id}, function(data){
                $('#slots').html(data);
            });
        }
    });

    // Select a time slot
    $(document).on('click', '.time-slot:not(.full)', function(){
        $('.time-slot').removeClass('selected');
        $(this).addClass('selected');
        $('#selected_slot').val($(this).data('planning'));
        $('#selected_hour').val($(this).data('hour'));
        $('#autre_date_check').prop('checked', false);
        $('#autre_date_container').removeClass('show');
        $('#autre_date').val(''); // Clear autre_date when slot selected
    });

    // Toggle autre_date
    $('#autre_date_check').change(function(){
        if($(this).is(':checked')){
            $('#autre_date_container').addClass('show');
            $('.time-slot').removeClass('selected');
            $('#selected_slot').val('');
            $('#selected_hour').val('');
        } else {
            $('#autre_date_container').removeClass('show');
            $('#autre_date').val('');
        }
    });

    // Form validation
    $('#rendezvousForm').submit(function(e){
        var doctorSelected = $('#doctor').val();
        var hasSlot = $('#selected_slot').val();
        var hasAutreDate = $('#autre_date_check').is(':checked') && $('#autre_date').val();
        
        if(!doctorSelected){
            e.preventDefault();
            alert('Veuillez sélectionner un médecin');
            return false;
        }
        
        if(!hasSlot && !hasAutreDate){
            e.preventDefault();
            alert('Veuillez sélectionner un créneau horaire ou proposer une autre date');
            return false;
        }
        
        if(hasAutreDate && !$('#autre_date').val()){
            e.preventDefault();
            alert('Veuillez entrer une date');
            return false;
        }
    });

});
</script>
</body>
</html>