<?php
session_start(); 

$host = "localhost";
$dbname = "gestion_clinique";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

$message = "";
$message_type = "";
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['message'], $_SESSION['message_type']);
}
$edit_user = null;

if (isset($_GET['action']) && $_GET['action'] === 'modifier' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM Admin WHERE id = ?");
    $stmt->execute([$id]);
    $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($edit_user && $edit_user['role'] === 'super_admin') {
        $edit_user = null;
        $message = "Impossible de modifier un Super Admin !";
        $message_type = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter') {
    $nom = trim($_POST['nom']);
    $username_new = trim($_POST['username']);
    $password_new = $_POST['password'];
    $role = $_POST['role'];
    
    if ($role === 'super_admin') {
        $_SESSION['message'] = "Vous ne pouvez pas créer un compte Super Admin !";
        $_SESSION['message_type'] = "error";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM Admin WHERE username = ?");
        $stmt->execute([$username_new]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['message'] = "Ce nom d'utilisateur existe déjà !";
            $_SESSION['message_type'] = "error";
        } else {
            $stmt = $pdo->prepare("INSERT INTO Admin (nom, username, password, role) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$nom, $username_new, $password_new, $role])) {
                $_SESSION['message'] = "Utilisateur ajouté avec succès !";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Erreur lors de l'ajout de l'utilisateur !";
                $_SESSION['message_type'] = "error";
            }
        }
    }
    header("Location: super_admin.php");
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    $stmt = $pdo->prepare("SELECT role FROM Admin WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && $user['role'] !== 'super_admin') {
        $stmt = $pdo->prepare("DELETE FROM Admin WHERE id = ?");
        if ($stmt->execute([$id])) {
            $_SESSION['message'] = "Utilisateur supprimé avec succès !";
            $_SESSION['message_type'] = "success";
        }
    } else {
        $_SESSION['message'] = "Impossible de supprimer un Super Admin !";
        $_SESSION['message_type'] = "error";
    }
    header("Location: super_admin.php");
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'modifier') {
    $id = intval($_POST['id']);
    $nom = trim($_POST['nom']);
    $username_new = trim($_POST['username']);
    $password_new = $_POST['password'];
    $role = $_POST['role'];
    
    if ($role === 'super_admin') {
        $_SESSION['message'] = "Vous ne pouvez pas modifier le rôle en Super Admin !";
        $_SESSION['message_type'] = "error";
    } else {
        $stmt = $pdo->prepare("UPDATE Admin SET nom = ?, username = ?, password = ?, role = ? WHERE id = ?");
        if ($stmt->execute([$nom, $username_new, $password_new, $role, $id])) {
            $_SESSION['message'] = "Utilisateur modifié avec succès !";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Erreur lors de la modification !";
            $_SESSION['message_type'] = "error";
        }
    }
    header("Location: super_admin.php");
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'annuler') {
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

$stmt = $pdo->query("SELECT id, nom, username, password, role FROM Admin ORDER BY id DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin - Gestion des Utilisateurs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
     * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #F8F1F1;
            color: #19456B;
        }
        
        .header {
            background: linear-gradient(135deg, #19456B 0%, #11698E 100%);
            color: white;
            padding: 25px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .header i {
            font-size: 35px;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .header p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.5s ease;
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        @keyframes fadeOut {
            from {
                opacity: 1;
            }
            to {
                opacity: 0;
            }
        }
        
        .message.success {
            background-color: #16C79A;
            color: white;
        }
        
        .message.error {
            background-color: #e74c3c;
            color: white;
        }
        
        .message i {
            font-size: 20px;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }
        
        .card h2 {
            color: #19456B;
            margin-bottom: 20px;
            font-size: 22px;
            border-bottom: 3px solid #16C79A;
            padding-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #19456B;
        }
        
        .form-group label i {
            margin-right: 5px;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #11698E;
            box-shadow: 0 0 0 3px rgba(17, 105, 142, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background-color: #16C79A;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #13b589;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(22, 199, 154, 0.3);
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
            margin-left: 10px;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        
        .btn-edit {
            background-color: #11698E;
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }
        
        .btn-edit:hover {
            background-color: #0d5270;
        }
        
        .btn-delete {
            background-color: #e74c3c;
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }
        
        .btn-delete:hover {
            background-color: #c0392b;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        table thead {
            background-color: #19456B;
            color: white;
        }
        
        table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        
        table th i {
            margin-right: 5px;
        }
        
        table td {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        table tbody tr:hover {
            background-color: #f5f5f5;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge i {
            margin-right: 5px;
        }
        
        .badge-admin {
            background-color: #11698E;
            color: white;
        }
        
        .badge-medecin {
            background-color: #16C79A;
            color: white;
        }
        
        .badge-admin-s {
            background-color: #19456B;
            color: white;
        }
        
        .badge-super {
            background-color: #e74c3c;
            color: white;
        }
        
        .actions {
            display: flex;
            gap: 10px;
        }
        
        .edit-mode-banner {
            background-color: #11698E;
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }
        
        .edit-mode-banner i {
            font-size: 20px;
        }
        .btn-logout {
            display: inline-block;
            padding: 10px 20px;
            color: #fff;               
            background-color: #11698E; 
            border: 2px solid #fff;    
            border-radius: 5px;        
            text-decoration: none;     
            font-weight: bold;
            font-size: 16px;
            transition: all 0.3s ease;
            margin-left: auto;
        }

    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <i class="fas fa-user-shield"></i>
            <div>
                <h1>Panneau Super Admin</h1>
                <p>Gestion des utilisateurs de la clinique</p>
            </div>
            <a href="../../backend/logout.php" class="btn-logout">Déconnexion</a>

        </div>
    </div>
    
    <div class="container">
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>" id="messageBox">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <span><?php echo $message; ?></span>
            </div>
        <?php endif; ?>
        
        <?php if ($edit_user): ?>
            <div class="edit-mode-banner">
                <i class="fas fa-edit"></i>
                <span>Mode modification - Utilisateur: <?php echo htmlspecialchars($edit_user['nom']); ?></span>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <h2>
                <i class="fas fa-<?php echo $edit_user ? 'edit' : 'user-plus'; ?>"></i>
                <?php echo $edit_user ? 'Modifier l\'utilisateur' : 'Ajouter un nouvel utilisateur'; ?>
            </h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="<?php echo $edit_user ? 'modifier' : 'ajouter'; ?>">
                <?php if ($edit_user): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_user['id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nom"><i class="fas fa-user"></i>Nom complet *</label>
                        <input type="text" id="nom" name="nom" value="<?php echo $edit_user ? htmlspecialchars($edit_user['nom']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="username"><i class="fas fa-id-card"></i>Nom d'utilisateur *</label>
                        <input type="text" id="username" name="username" value="<?php echo $edit_user ? htmlspecialchars($edit_user['username']) : ''; ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="password"><i class="fas fa-key"></i>Mot de passe *</label>
                        <input type="text" id="password" name="password" value="<?php echo $edit_user ? htmlspecialchars($edit_user['password']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="role"><i class="fas fa-user-tag"></i>Rôle *</label>
                        <select id="role" name="role" required>
                            <option value="">-- Sélectionner un rôle --</option>
                            <option value="admin" <?php echo ($edit_user && $edit_user['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                            <option value="medecin_chef" <?php echo ($edit_user && $edit_user['role'] === 'medecin_chef') ? 'selected' : ''; ?>>Médecin Chef</option>
                            <option value="admin_service" <?php echo ($edit_user && $edit_user['role'] === 'admin_service') ? 'selected' : ''; ?>>Admin Service</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-<?php echo $edit_user ? 'save' : 'plus-circle'; ?>"></i>
                    <?php echo $edit_user ? 'Enregistrer les modifications' : 'Ajouter l\'utilisateur'; ?>
                </button>
                <?php if ($edit_user): ?>
                    <a href="?action=annuler" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Annuler
                    </a>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="card">
            <h2>
                <i class="fas fa-users"></i>
                Liste des utilisateurs (<?php echo count($users); ?>)
            </h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th><i class="fas fa-hashtag"></i>ID</th>
                            <th><i class="fas fa-user"></i>Nom</th>
                            <th><i class="fas fa-id-card"></i>Username</th>
                            <th><i class="fas fa-key"></i>Password</th>
                            <th><i class="fas fa-user-tag"></i>Rôle</th>
                            <th><i class="fas fa-cog"></i>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['nom']); ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['password']); ?></td>
                                <td>
                                    <?php
                                    $badge_class = 'badge-admin';
                                    $role_display = $user['role'];
                                    $icon = 'fa-user';
                                    
                                    switch($user['role']) {
                                        case 'super_admin':
                                            $badge_class = 'badge-super';
                                            $role_display = 'Super Admin';
                                            $icon = 'fa-user-shield';
                                            break;
                                        case 'admin':
                                            $badge_class = 'badge-admin';
                                            $role_display = 'Admin';
                                            $icon = 'fa-user-tie';
                                            break;
                                        case 'medecin_chef':
                                            $badge_class = 'badge-medecin';
                                            $role_display = 'Médecin Chef';
                                            $icon = 'fa-user-md';
                                            break;
                                        case 'admin_service':
                                            $badge_class = 'badge-admin-s';
                                            $role_display = 'Admin Service';
                                            $icon = 'fa-user-cog';
                                            break;
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <i class="fas <?php echo $icon; ?>"></i>
                                        <?php echo $role_display; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['role'] !== 'super_admin'): ?>
                                        <div class="actions">
                                            <a href="?action=modifier&id=<?php echo $user['id']; ?>" class="btn btn-edit">
                                                <i class="fas fa-edit"></i>
                                                Modifier
                                            </a>
                                            <button class="btn btn-delete" onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['nom']); ?>')">
                                                <i class="fas fa-trash"></i>
                                                Supprimer
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #999;">
                                            <i class="fas fa-lock"></i>
                                            Protégé
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        function confirmDelete(id, nom) {
            if (confirm('Êtes-vous sûr de vouloir supprimer l\'utilisateur "' + nom + '" ?')) {
                window.location.href = '?action=supprimer&id=' + id;
            }
        }
        
        <?php if ($message): ?>
            setTimeout(function() {
                var messageBox = document.getElementById('messageBox');
                if (messageBox) {
                    messageBox.style.animation = 'fadeOut 0.5s ease';
                    setTimeout(function() {
                        messageBox.style.display = 'none';
                    }, 500);
                }
            }, 4000);
        <?php endif; ?>
    </script>
</body>
</html>