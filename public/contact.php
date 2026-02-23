<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>contact</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
    <!-- font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
    <!-- css -->
     <link rel="stylesheet" href="../assets/css/general.css">
</head>
  <style>
    /* Mobile Responsive Styles for Contact Section */

/* Base styles for better organization */
#contact {
    background-color: #11698E;
    padding: 60px 20px;
    font-family: Arial, sans-serif;
}

#contact .container {
    max-width: 900px;
    margin: 0 auto;
    text-align: center;
}

#contact h2 {
    color: #ffffffff;
    font-size: 36px;
    margin-bottom: 10px;
}

#contact > .container > p {
    color: #19456B;
    font-size: 18px;
    margin-bottom: 40px;
}

#contact .contact-info {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-around;
    margin-bottom: 50px;
}

#contact .contact-item {
    flex: 1 1 250px;
    margin: 10px;
}

#contact .contact-item h3 {
    color: #16C79A;
    font-size: 20px;
    margin-bottom: 10px;
}

#contact .contact-item p {
    color: #333;
    font-size: 16px;
}

/* Tablets and small laptops (768px - 1024px) */
@media (max-width: 1024px) {
    #contact {
        padding: 50px 20px;
    }

    #contact h2 {
        font-size: 32px;
    }

    #contact > .container > p {
        font-size: 17px;
        margin-bottom: 35px;
    }

    #contact .contact-info {
        margin-bottom: 40px;
    }
}

/* Tablets (768px and below) */
@media (max-width: 768px) {
    #contact {
        padding: 40px 20px;
    }

    #contact h2 {
        font-size: 28px;
        margin-bottom: 12px;
    }

    #contact > .container > p {
        font-size: 16px;
        margin-bottom: 30px;
        padding: 0 10px;
    }

    #contact .contact-info {
        flex-direction: column;
        align-items: center;
        margin-bottom: 35px;
        gap: 5px;
    }

    #contact .contact-item {
        flex: 1 1 100%;
        margin: 8px 0;
        padding: 15px;
        background-color: rgba(255, 255, 255, 0.5);
        border-radius: 8px;
        max-width: 400px;
    }

    #contact .contact-item h3 {
        font-size: 18px;
        margin-bottom: 8px;
    }

    #contact .contact-item p {
        font-size: 15px;
    }
}

/* Mobile phones (480px and below) */
@media (max-width: 480px) {
    #contact {
        padding: 30px 15px;
    }

    #contact h2 {
        font-size: 24px;
        margin-bottom: 10px;
    }

    #contact > .container > p {
        font-size: 15px;
        margin-bottom: 25px;
        padding: 0 5px;
        line-height: 1.5;
    }

    #contact .contact-info {
        margin-bottom: 25px;
        gap: 3px;
    }

    #contact .contact-item {
        margin: 6px 0;
        padding: 12px;
        max-width: 100%;
    }

    #contact .contact-item h3 {
        font-size: 17px;
        margin-bottom: 6px;
    }

    #contact .contact-item p {
        font-size: 14px;
        word-break: break-word;
    }
}

/* Small mobile phones (360px and below) */
@media (max-width: 360px) {
    #contact {
        padding: 25px 10px;
    }

    #contact h2 {
        font-size: 22px;
        margin-bottom: 8px;
    }

    #contact > .container > p {
        font-size: 14px;
        margin-bottom: 20px;
    }

    #contact .contact-item {
        padding: 10px;
        margin: 5px 0;
    }

    #contact .contact-item h3 {
        font-size: 16px;
        margin-bottom: 5px;
    }

    #contact .contact-item p {
        font-size: 13px;
    }
}

/* Landscape mode for mobile devices */
@media (max-width: 768px) and (orientation: landscape) {
    #contact .contact-info {
        flex-direction: row;
        flex-wrap: wrap;
        justify-content: center;
    }

    #contact .contact-item {
        flex: 1 1 calc(50% - 20px);
        max-width: calc(50% - 20px);
        margin: 10px;
    }
}
  </style>
<body> 
   <?php include "../includes/top_header.php"  ?>
    <?php include "../includes/navbar.php" ?>
    <!-- CONTACT SECTION -->
<section id="contact" style="background-color:#F8F1F1; padding:60px 20px; font-family: Arial, sans-serif;">
  <div style="max-width:900px; margin:0 auto; text-align:center;">
    <h2 style="color:#11698E; font-size:36px; margin-bottom:10px;">Contactez-nous</h2>
    <p style="color:#19456B; font-size:18px; margin-bottom:40px;">
      Nous sommes à votre écoute pour toute demande d’information ou prise de rendez-vous.
    </p>

    <!-- Contact Info -->
    <div style="display:flex; flex-wrap:wrap; justify-content:space-around; margin-bottom:50px;">
      <div style="flex:1 1 250px; margin:10px;">
        <h3 style="color:#16C79A;">Adresse</h3>
        <p>Av. Hassan II, Casablanca, Maroc</p>
      </div>
      <div style="flex:1 1 250px; margin:10px;">
        <h3 style="color:#16C79A;">Téléphone</h3>
        <p>+212 6 12 34 56 78</p>
      </div>
      <div style="flex:1 1 250px; margin:10px;">
        <h3 style="color:#16C79A;">Urgences</h3>
        <p>+212 5 22 00 00 00</p>
      </div>
      <div style="flex:1 1 250px; margin:10px;">
        <h3 style="color:#16C79A;">Email</h3>
        <p>contact@cabinet.ma</p>
      </div>
    </div>
</section>
</body>
</html>