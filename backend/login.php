<?php
session_start();
include 'db.php'; // your PDO connection file

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // First, check admin table
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ? AND password = ?");
    $stmt->execute([$username, $password]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin) {
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['username'] = $admin['username'];
        $_SESSION['role'] = $admin['role'];

        switch ($admin['role']) {
            case 'super_admin':
                header("Location: ../gestion/sup_admin/super_admin.php");
                exit;
            case 'admin':
                header("Location: ../gestion/admin/dashboard.php");
                exit;
             case 'admin_service':
                header("Location: ../gestion/accueil/accueil.php");
                exit;
            case 'medecin_chef':
                header("Location: ../gestion/medecin_chef/dashboard.php");
                exit;
            case 'medecin':
                // IMPORTANT: For medecin in admin table, we need to find their corresponding medecin table ID
                // Option 1: If admin.id matches medecin.id
                $_SESSION['medecin_id'] = $admin['id'];
                
                // Option 2: If you need to look up in medecin table by username
                // Uncomment these lines if admin and medecin tables have different IDs:
                /*
                $med_stmt = $pdo->prepare("SELECT id FROM medecin WHERE username = ?");
                $med_stmt->execute([$admin['username']]);
                $med_data = $med_stmt->fetch(PDO::FETCH_ASSOC);
                if ($med_data) {
                    $_SESSION['medecin_id'] = $med_data['id'];
                }
                */
                
                header("Location: ../gestion/medecin/dashboard.php");
                exit;
            default:
                echo "Role not recognized.";
        }
    } else {
        // Check medecin table
        $stmt = $pdo->prepare("SELECT * FROM medecin WHERE username = ? AND password = ?");
        $stmt->execute([$username, $password]);
        $medecin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($medecin) {
            $_SESSION['user_id'] = $medecin['id'];
            $_SESSION['username'] = $medecin['username'];
            $_SESSION['role'] = 'medecin';
            $_SESSION['medecin_id'] = $medecin['id']; // CRITICAL: Set the medecin ID

            header("Location: ../gestion/medecin/dashboard.php");
            exit;
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f8f1f1; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .login-container { background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        input { width: 100%; padding: 10px; margin: 10px 0; border-radius: 5px; border: 1px solid #ccc; }
        button { padding: 10px 20px; background: #11698E; color: #fff; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #0d5270; }
        .error { color: red; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login</h2>
        <?php if(isset($error)) echo "<p class='error'>$error</p>"; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Login</button>
        </form>
    </div>
</body>
</html>