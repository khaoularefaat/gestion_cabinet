<?php
include '../backend/db.php';

if(isset($_POST['specialite'])){
    $specialite = $_POST['specialite'];
    $stmt = $pdo->prepare("SELECT id, nom FROM medecin WHERE specialite = ?");
    $stmt->execute([$specialite]);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo '<option value="">-- Sélectionner --</option>';
    foreach($doctors as $d){
        echo "<option value='{$d['id']}'>Dr. ".htmlspecialchars($d['nom'])."</option>";
    }
}
?>
