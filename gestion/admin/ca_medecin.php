<?php
session_start();
include "../../backend/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../backend/login.php");
    exit;
}

// ================= FILTER =================
$search = $_GET['search'] ?? '';

// ================= QUERY =================
$sql = "
SELECT 
    m.id,
    m.nom,
    m.specialite,
    IFNULL(v.total_visite, 0) AS total_visite,

    (
       
        IFNULL(v.total_visite, 0)
    ) AS total_ca

FROM medecin m





LEFT JOIN (
    SELECT id_medecin, SUM(prix_visite) AS total_visite
    FROM rendez_vous
    WHERE statut = 'completer'
    GROUP BY id_medecin
) v ON v.id_medecin = m.id

WHERE m.nom LIKE :search

ORDER BY total_ca DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':search' => '%' . $search . '%'
]);

$medecins = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>CA par Médecin</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:"Nunito",sans-serif;}
body{background:#F8F1F1;padding:30px;}

h1{
    color:#19456B;
    margin-bottom:20px;
}

.search-box{
    margin-bottom:20px;
    display:flex;
    gap:10px;
}

.search-box input{
    padding:10px 15px;
    width:300px;
    border-radius:8px;
    border:1px solid #ccc;
    font-size:14px;
}

.search-box button{
    padding:10px 20px;
    background:#16C79A;
    color:white;
    border:none;
    border-radius:8px;
    cursor:pointer;
    font-weight:600;
}

.search-box button:hover{
    background:#11698E;
}

.table-container{
    background:white;
    padding:25px;
    border-radius:15px;
    box-shadow:0 2px 10px rgba(0,0,0,0.1);
}

table{
    width:100%;
    border-collapse:collapse;
}

th, td{
    padding:14px;
    text-align:center;
}

th{
    background:#19456B;
    color:white;
    font-weight:700;
}

tr:nth-child(even){
    background:#F1F1F1;
}

.total{
    font-weight:800;
    color:#16C79A;
}

.badge{
    padding:4px 10px;
    border-radius:12px;
    background:#16C79A;
    color:white;
    font-size:12px;
}
</style>
</head>

<body>

<h1><i class="fas fa-coins"></i> Chiffre d'affaires par médecin</h1>

<!-- 🔍 FILTER -->
<form method="GET" class="search-box">
    <input 
        type="text" 
        name="search" 
        placeholder="Rechercher par nom du médecin..."
        value="<?= htmlspecialchars($search) ?>"
    >
    <button type="submit">
        <i class="fas fa-search"></i> Rechercher
    </button>
</form>

<div class="table-container">
<table>
    <thead>
        <tr>
            <th>Médecin</th>
            <th>Spécialité</th>
            <th>Total CA (DH)</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($medecins) === 0): ?>
            <tr>
                <td colspan="6">Aucun médecin trouvé</td>
            </tr>
        <?php else: ?>
            <?php foreach ($medecins as $m): ?>
            <tr>
                <td><?= htmlspecialchars($m['nom']) ?></td>
                <td><span class="badge"><?= htmlspecialchars($m['specialite']) ?></span></td>
              
                <td><?= number_format($m['total_visite'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
</div>

</body>
</html>
