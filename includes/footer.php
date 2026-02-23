<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Footer Styles */
        footer {
            background-color: #19456B;
            color: white;
            padding: 50px 20px 20px;
            font-family: 'Nunito', Arial, sans-serif;
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .footer-content {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 40px;
            margin-bottom: 30px;
        }

        .footer-column {
            flex: 1;
            min-width: 250px;
        }

        .footer-column h3 {
            color: #16C79A;
            font-size: 20px;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .footer-column p,
        .footer-column a {
            color: #ffffff;
            font-size: 15px;
            line-height: 1.8;
            text-decoration: none;
            display: block;
            margin-bottom: 10px;
        }

        .footer-column a:hover {
            color: #16C79A;
            transition: color 0.3s;
        }

        .footer-column ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-column ul li {
            margin-bottom: 12px;
        }

        .footer-column ul li a {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .footer-column ul li a i {
            color: #16C79A;
            font-size: 16px;
        }

        .footer-logo {
            height: 50px;
            margin-bottom: 15px;
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .social-links a {
            background-color: #11698E;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.3s, transform 0.3s;
        }

        .social-links a:hover {
            background-color: #16C79A;
            transform: translateY(-3px);
        }

        .social-links a i {
            color: white;
            font-size: 18px;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 20px;
            text-align: center;
            margin-top: 30px;
        }

        .footer-bottom p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
            margin: 0;
        }

        /* Mobile Responsive Styles */

        /* Tablets and small laptops (768px - 1024px) */
        @media (max-width: 1024px) {
            footer {
                padding: 40px 20px 20px;
            }

            .footer-content {
                gap: 30px;
            }

            .footer-column {
                min-width: 220px;
            }
        }

        /* Tablets (768px and below) */
        @media (max-width: 768px) {
            footer {
                padding: 35px 20px 20px;
            }

            .footer-content {
                flex-direction: column;
                gap: 25px;
            }

            .footer-column {
                min-width: 100%;
                text-align: center;
            }

            .footer-column h3 {
                font-size: 18px;
                margin-bottom: 15px;
            }

            .footer-column p,
            .footer-column a {
                font-size: 14px;
            }

            .footer-column ul li a {
                justify-content: center;
            }

            .footer-logo {
                height: 45px;
                margin: 0 auto 15px;
                display: block;
            }

            .social-links {
                justify-content: center;
                margin-top: 15px;
            }

            .footer-bottom {
                margin-top: 25px;
            }

            .footer-bottom p {
                font-size: 13px;
            }
        }

        /* Mobile phones (480px and below) */
        @media (max-width: 480px) {
            footer {
                padding: 30px 15px 15px;
            }

            .footer-content {
                gap: 20px;
            }

            .footer-column h3 {
                font-size: 17px;
                margin-bottom: 12px;
            }

            .footer-column p,
            .footer-column a {
                font-size: 13px;
                line-height: 1.6;
            }

            .footer-column ul li {
                margin-bottom: 10px;
            }

            .footer-logo {
                height: 40px;
            }

            .social-links a {
                width: 38px;
                height: 38px;
            }

            .social-links a i {
                font-size: 16px;
            }

            .footer-bottom {
                padding-top: 15px;
                margin-top: 20px;
            }

            .footer-bottom p {
                font-size: 12px;
                line-height: 1.5;
            }
        }

        /* Small mobile phones (360px and below) */
        @media (max-width: 360px) {
            footer {
                padding: 25px 12px 12px;
            }

            .footer-column h3 {
                font-size: 16px;
            }

            .footer-column p,
            .footer-column a {
                font-size: 12px;
            }

            .footer-logo {
                height: 35px;
            }

            .social-links {
                gap: 12px;
            }

            .social-links a {
                width: 35px;
                height: 35px;
            }

            .social-links a i {
                font-size: 15px;
            }
        }
    </style>
</head>
<body>

<footer>
    <div class="footer-container">
        <div class="footer-content">
            <!-- About Column -->
            <div class="footer-column">
                <img src="images/logo.png" alt="Logo Clinique" class="footer-logo">
                <p>Votre santé est notre priorité. Nous offrons des soins médicaux de qualité avec une équipe de professionnels dévoués.</p>
                <div class="social-links">
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                </div>
            </div>

            <!-- Quick Links Column -->
            <div class="footer-column">
                <h3>Liens Rapides</h3>
                <ul>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Accueil</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> À Propos</a></li>

                    <li><a href="#"><i class="fas fa-chevron-right"></i> Contact</a></li>
                </ul>
            </div>

            <!-- Services Column -->
            <!-- <div class="footer-column">
                <h3>Nos Services</h3>
                <ul>
                    <li><a href="#"><i class="fas fa-stethoscope"></i> Consultation Générale</a></li>
                    <li><a href="#"><i class="fas fa-heartbeat"></i> Cardiologie</a></li>
                    <li><a href="#"><i class="fas fa-user-md"></i> Chirurgie</a></li>
                    <li><a href="#"><i class="fas fa-syringe"></i> Laboratoire</a></li>
                    <li><a href="#"><i class="fas fa-x-ray"></i> Radiologie</a></li>
                </ul>
            </div> -->

            <!-- Contact Column -->
            <div class="footer-column">
                <h3>Contact</h3>
                <ul>
                    <li><a href="#"><i class="fas fa-map-marker-alt"></i> Av. Hassan II, Casablanca, Maroc</a></li>
                    <li><a href="tel:+212612345678"><i class="fas fa-phone"></i> +212 6 12 34 56 78</a></li>
                    <li><a href="tel:+212522000000"><i class="fas fa-ambulance"></i> +212 5 22 00 00 00 (Urgences)</a></li>
                    <li><a href="mailto:contact@clinique.ma"><i class="fas fa-envelope"></i> contact@cabinet.ma</a></li>
                </ul>
                <p style="margin-top: 15px; font-size: 13px; color: rgba(255,255,255,0.7);">
                    <i class="fas fa-clock"></i> Lun - Ven: 8h00 - 20h00<br>
                    Sam: 9h00 - 18h00
                </p>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; 2025 Cabinet Médicale. Tous droits réservés. | <a href="#" style="color: #16C79A; display: inline;">Politique de confidentialité</a> | <a href="#" style="color: #16C79A; display: inline;">Mentions légales</a></p>
        </div>
    </div>
</footer>

</body>
</html>