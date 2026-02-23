<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- icons link -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
    <!-- font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
    <!-- css -->
     <link rel="stylesheet" href="../assets/css/general.css">
    <title>Clinique</title>
</head>
<body>
    <?php include "../includes/top_header.php"  ?>
    <?php include "../includes/navbar.php" ?>

    <main>
        <section class="hero">
    <div class="hero-content">
        <h1>Bienvenue à Notre Cabinet</h1>
        <p>Prenez rendez-vous facilement avec nos médecins qualifiés</p>
        <a href="rendezvous.php"><button >Rendez-vous</button></a>
    </div>
</section>
     <section class="features">
  <div class="container">


    <div class="feature-card">
      <div class="icon">
        <i class="fas fa-headset"></i>
      </div>
      <h3>Support 24/7</h3>
      <p>Nous nous engageons à fournir des services de santé exceptionnels adaptés aux besoins de chaque patient.</p>
      <a href="contact.php">Contactez-nous →</a>
    </div>

    <div class="feature-card">
      <div class="icon">
        <i class="fas fa-calendar-check"></i>
      </div>
      <h3>Prendre Rendez-vous</h3>
      <p>Un environnement personnalisé où le patient se sent valorisé, respecté et bien informé.</p>
      <a href="rendezvous.php">Demander un rendez-vous →</a>
    </div>
  </div>
</section>

<section class="about">
  <div class="container">
    <div class="about-content">
      <!-- Left Image -->
      <div class="about-image">
        <img src="../assets//images/abt.jpg" alt="Doctor with patient">
      </div>

      <!-- Right Text -->
      <div class="about-text">
        <p class="small-title">À propos de nous</p>
        <h2>Nous Fournissons le Meilleur Soin et Confort aux Patients</h2>
        <p>Nous embrassons un monde de soins de santé complets où le bien-être de nos patients est notre priorité. Chez Meca, nous nous engageons à fournir :</p>
        
        <ul class="features">
          <li>✔ Soins complets et personnalisés</li>
          <li>✔ Environnement chaleureux et accueillant</li>
          <li>✔ Technologie de pointe</li>
          <li>✔ Médecine spécialisée avec compassion</li>
        </ul>

        <div class="extra-info">
          <div>
            <strong>Professionnel & Fiable</strong>
            <p>Nos professionnels de santé maintiennent un haut niveau d’expertise et de professionnalisme.</p>
          </div>
          <div>
            <strong>Chaleureux & Réassurant</strong>
            <p>Nous nous assurons que chaque patient se sente compris et en sécurité.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

    </main>
    <?php include "../includes/footer.php" ?>
</body>
</html>