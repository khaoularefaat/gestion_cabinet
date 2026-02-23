<?php
header('Content-Type: application/json');

$host = "localhost";
$dbname = "gestion_clinique";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion : ' . $e->getMessage()]);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'ajouter') {
    $id_rendez_vous = intval($_POST['id_rendez_vous'] ?? 0);
    $medicament = trim($_POST['medicament'] ?? '');
    $forme = trim($_POST['forme'] ?? '');
    $posologie = trim($_POST['posologie'] ?? '');
    $duree = trim($_POST['duree'] ?? '');

    if ($id_rendez_vous <= 0 || empty($medicament) || empty($posologie)) {
        echo json_encode(['success' => false, 'message' => 'Données invalides']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO ordonnance_medicaments (id_rendez_vous, medicament, forme, posologie, duree) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$id_rendez_vous, $medicament, $forme, $posologie, $duree]);
        echo json_encode(['success' => true, 'message' => 'Médicament ajouté avec succès']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'ajout : ' . $e->getMessage()]);
    }
}

elseif ($action === 'modifier') {
    $id = intval($_POST['id'] ?? 0);
    $medicament = trim($_POST['medicament'] ?? '');
    $forme = trim($_POST['forme'] ?? '');
    $posologie = trim($_POST['posologie'] ?? '');
    $duree = trim($_POST['duree'] ?? '');

    if ($id <= 0 || empty($medicament) || empty($posologie)) {
        echo json_encode(['success' => false, 'message' => 'Données invalides']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE ordonnance_medicaments SET medicament = ?, forme = ?, posologie = ?, duree = ? WHERE id = ?");
        $stmt->execute([$medicament, $forme, $posologie, $duree, $id]);
        echo json_encode(['success' => true, 'message' => 'Médicament modifié avec succès']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la modification : ' . $e->getMessage()]);
    }
}

elseif ($action === 'supprimer') {
    $id = intval($_POST['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID invalide']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM ordonnance_medicaments WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Médicament supprimé avec succès']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression : ' . $e->getMessage()]);
    }
}

elseif ($action === 'get') {
    $id = intval($_POST['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID invalide']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM ordonnance_medicaments WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $medicament = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($medicament) {
            echo json_encode(['success' => true, 'data' => $medicament]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Médicament introuvable']);
        }
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()]);
    }
}

else {
    echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
}
?>