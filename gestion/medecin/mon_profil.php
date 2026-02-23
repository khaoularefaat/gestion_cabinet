<?php
session_start();

// 🔐 Security: doctor must be logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'medecin') {
    header("Location: ../../backend/login.php");
    exit;
}

// Check if medecin_id is set in session
if (!isset($_SESSION['medecin_id'])) {
    die("Erreur: ID du médecin non trouvé dans la session");
}

$medecin_id = $_SESSION['medecin_id'];

// Database connection
$host = 'localhost';
$dbname = 'gestion_clinique';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $username_input = trim($_POST['username']);
    $specialite = trim($_POST['specialite']);
    $password_input = $_POST['password'];
    
    // Handle photo upload
    $photo_path = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../uploads/medecins/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array(strtolower($file_extension), $allowed_extensions)) {
            $new_filename = uniqid() . '.' . $file_extension;
            $photo_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path)) {
                // Delete old photo if exists
                $old_photo_query = "SELECT photo FROM medecin WHERE id = ?";
                $stmt = $pdo->prepare($old_photo_query);
                $stmt->execute([$medecin_id]);
                $old_data = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($old_data['photo'] && file_exists($old_data['photo'])) {
                    unlink($old_data['photo']);
                }
            } else {
                $error = "Erreur lors du téléchargement de la photo.";
            }
        } else {
            $error = "Format de fichier non autorisé. Utilisez JPG, JPEG, PNG ou GIF.";
        }
    }
    
    // Update query
    if (empty($error)) {
        try {
            if (!empty($password_input)) {
                // Update with new password
                $sql = "UPDATE medecin SET nom = ?, username = ?, specialite = ?, password = ?";
                $params = [$nom, $username_input, $specialite, $password_input];
                
                if ($photo_path) {
                    $sql .= ", photo = ?";
                    $params[] = $photo_path;
                }
                
                $sql .= " WHERE id = ?";
                $params[] = $medecin_id;
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            } else {
                // Update without password
                $sql = "UPDATE medecin SET nom = ?, username = ?, specialite = ?";
                $params = [$nom, $username_input, $specialite];
                
                if ($photo_path) {
                    $sql .= ", photo = ?";
                    $params[] = $photo_path;
                }
                
                $sql .= " WHERE id = ?";
                $params[] = $medecin_id;
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            }
            
            $_SESSION['success_message'] = "Profil mis à jour avec succès!";
$_SESSION['username'] = $username_input;

// Redirection pour éviter le re-POST
header("Location: mon_profil.php");
exit;

        } catch(PDOException $e) {
            $error = "Erreur lors de la mise à jour: " . $e->getMessage();
        }
    }
}

// Fetch doctor information
$sql = "SELECT * FROM medecin WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$medecin_id]);
$medecin = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Médecin</title>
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
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .profile-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .profile-header-section {
            background: linear-gradient(135deg, #19456B 0%, #11698E 100%);
            padding: 40px;
            text-align: center;
            color: white;
        }

        .profile-photo-container {
            margin: 20px 0;
            position: relative;
            display: inline-block;
        }

        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid white;
            object-fit: cover;
            background: white;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .profile-photo-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid white;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 60px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .profile-specialite {
            font-size: 18px;
            opacity: 0.9;
            margin-top: 10px;
        }

        .profile-body {
            padding: 40px;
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

        .info-text {
            background: #e7f3ff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            color: #004085;
            font-size: 14px;
            border-left: 4px solid #19456B;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group label i {
            color: #19456B;
            margin-right: 5px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: "Nunito", sans-serif;
        }

        .form-group input:focus {
            outline: none;
            border-color: #19456B;
            box-shadow: 0 0 0 3px rgba(25, 69, 107, 0.1);
        }

        .form-group input[type="file"] {
            padding: 10px;
            cursor: pointer;
        }

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #666;
            font-size: 12px;
        }

        .btn-container {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            font-family: "Nunito", sans-serif;
        }

        .btn-primary {
            background: linear-gradient(135deg, #19456B 0%, #11698E 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(25, 69, 107, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
            }

            .profile-body {
                padding: 20px;
            }

            .btn-container {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fa-solid fa-user-doctor"></i> Mon Profil</h1>
        <a href="dashboard.php" class="back-btn">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <div class="container">
        <div class="profile-card">
            <div class="profile-header-section">
                <div class="profile-photo-container">
                    <?php if ($medecin['photo'] && file_exists($medecin['photo'])): ?>
                        <img src="<?php echo htmlspecialchars($medecin['photo']); ?>" alt="Photo de profil" class="profile-photo">
                    <?php else: ?>
                        <div class="profile-photo-placeholder">👨‍⚕️</div>
                    <?php endif; ?>
                </div>
                <h2 style="font-size: 24px; margin-top: 15px;"><?php echo htmlspecialchars($medecin['nom']); ?></h2>
                <p class="profile-specialite"><?php echo htmlspecialchars($medecin['specialite']); ?></p>
            </div>

            <div class="profile-body">
             <?php if (isset($_SESSION['success_message'])): ?>
    <div class="success-message" id="successMessage">
        <i class="fa-solid fa-circle-check"></i>
        <?php
            echo htmlspecialchars($_SESSION['success_message']);
            unset($_SESSION['success_message']); // supprimer après affichage
        ?>
    </div>
<?php endif; ?>



                <?php if ($error): ?>
    <div class="error-message" id="errorMessage">
        <i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>


                <div class="info-text">
                    <i class="fa-solid fa-info-circle"></i> Vous pouvez modifier vos informations personnelles ci-dessous. Laissez le champ mot de passe vide si vous ne souhaitez pas le changer.
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="nom">
                            <i class="fa-solid fa-user"></i> Nom complet *
                        </label>
                        <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($medecin['nom']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="username">
                            <i class="fa-solid fa-at"></i> Nom d'utilisateur *
                        </label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($medecin['username']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="specialite">
                            <i class="fa-solid fa-stethoscope"></i> Spécialité *
                        </label>
                        <input type="text" id="specialite" name="specialite" value="<?php echo htmlspecialchars($medecin['specialite']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="password">
                            <i class="fa-solid fa-lock"></i> Nouveau mot de passe
                        </label>
                        <input type="password" id="password" name="password" placeholder="Laissez vide pour ne pas modifier">
                        <small>Entrez un nouveau mot de passe seulement si vous souhaitez le changer</small>
                    </div>

                    <div class="form-group">
                        <label for="photo">
                            <i class="fa-solid fa-camera"></i> Photo de profil
                        </label>
                        <input type="file" id="photo" name="photo" accept="image/*">
                        <small>Formats acceptés: JPG, JPEG, PNG, GIF (Max 5MB)</small>
                    </div>

                    <div class="btn-container">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-save"></i> Enregistrer les modifications
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fa-solid fa-times"></i> Annuler
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
    <script>
    setTimeout(() => {
        const success = document.getElementById("successMessage");
        const error = document.getElementById("errorMessage");

        if (success) success.style.display = "none";
        if (error) error.style.display = "none";
    }, 4000); // 4 secondes
</script>

</html>