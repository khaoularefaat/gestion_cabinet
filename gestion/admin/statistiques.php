<?php
session_start();
include "../../backend/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../backend/login.php");
    exit;
}

// Get various statistics

// Total counts
$total_medecins = $pdo->query("SELECT COUNT(*) FROM medecin")->fetchColumn();
$total_patients = $pdo->query("SELECT COUNT(*) FROM patient")->fetchColumn();
$total_rdv = $pdo->query("SELECT COUNT(*) FROM rendez_vous")->fetchColumn();

// RDV by status
$rdv_by_status = $pdo->query("
    SELECT statut, COUNT(*) as count 
    FROM rendez_vous 
    GROUP BY statut
")->fetchAll(PDO::FETCH_ASSOC);



// RDV by medecin
$rdv_by_medecin = $pdo->query("
    SELECT m.nom, m.specialite, COUNT(r.id) as count
    FROM medecin m
    LEFT JOIN rendez_vous r ON m.id = r.id_medecin
    GROUP BY m.id
    ORDER BY count DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Monthly statistics (last 6 months)
// Monthly statistics (last 6 months)
$monthly_stats = $pdo->query("
    SELECT 
        DATE_FORMAT(pl.date_planning, '%Y-%m') as month,
        COUNT(*) as count
    FROM rendez_vous r
    INNER JOIN planning pl ON r.id_planning = pl.id
    WHERE pl.date_planning >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month
")->fetchAll(PDO::FETCH_ASSOC);
// Specialties distribution
$specialties_stats = $pdo->query("
    SELECT m.specialite, COUNT(DISTINCT m.id) as medecin_count, COUNT(r.id) as rdv_count
    FROM medecin m
    LEFT JOIN rendez_vous r ON m.id = r.id_medecin
    GROUP BY m.specialite
    ORDER BY rdv_count DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques - Cabinet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Nunito", sans-serif;
        }

        body {
            background: linear-gradient(135deg, #F8F1F1 0%, #e8e8e8 100%);
            min-height: 100vh;
            padding: 30px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #19456B;
            font-size: 28px;
        }

        .btn-secondary {
            padding: 12px 25px;
            background: #11698E;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-secondary:hover {
            background: #19456B;
        }

        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: white;
        }

        .stat-icon.blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-icon.green { background: linear-gradient(135deg, #16C79A 0%, #11698E 100%); }
        .stat-icon.orange { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }

        .stat-info h3 {
            color: #19456B;
            font-size: 32px;
            font-weight: 700;
        }

        .stat-info p {
            color: #11698E;
            font-size: 14px;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .chart-card h2 {
            color: #19456B;
            margin-bottom: 20px;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #19456B;
            color: white;
        }

        th, td {
            padding: 15px;
            text-align: left;
        }

        tbody tr {
            border-bottom: 1px solid #f0f0f0;
        }

        tbody tr:hover {
            background: #F8F1F1;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #f0f0f0;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 5px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #16C79A, #11698E);
            transition: width 0.3s;
        }

        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }

            .stats-overview {
                grid-template-columns: 1fr;
            }

            .header {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-chart-line"></i> Statistiques du cabinet</h1>
            <a href="dashboard.php" class="btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>

        <div class="stats-overview">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-user-doctor"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_medecins; ?></h3>
                    <p>Médecins</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-user-injured"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_patients; ?></h3>
                    <p>Patients</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_rdv; ?></h3>
                    <p>Rendez-vous</p>
                </div>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                <h2><i class="fas fa-chart-pie"></i> Rendez-vous par Statut</h2>
                <canvas id="statusChart"></canvas>
            </div>

           

            <div class="chart-card" style="grid-column: 1 / -1;">
                <h2><i class="fas fa-chart-line"></i> Évolution des Rendez-vous (6 derniers mois)</h2>
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>

        <div class="table-card">
            <h2 style="color: #19456B; margin-bottom: 20px;">
                <i class="fas fa-ranking-star"></i> Top Médecins par Rendez-vous
            </h2>
            <table>
                <thead>
                    <tr>
                        <th>Rang</th>
                        <th>Médecin</th>
                        <th>Spécialité</th>
                        <th>Nombre de RDV</th>
                        <th>Visualisation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $max_count = $rdv_by_medecin[0]['count'] ?? 1;
                    foreach($rdv_by_medecin as $index => $med): 
                        $percentage = ($med['count'] / $max_count) * 100;
                    ?>
                    <tr>
                        <td><strong>#<?php echo $index + 1; ?></strong></td>
                        <td>Dr. <?php echo htmlspecialchars($med['nom']); ?></td>
                        <td><?php echo htmlspecialchars($med['specialite']); ?></td>
                        <td><strong><?php echo $med['count']; ?></strong></td>
                        <td>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="table-card">
            <h2 style="color: #19456B; margin-bottom: 20px;">
                <i class="fas fa-stethoscope"></i> Statistiques par Spécialité
            </h2>
            <table>
                <thead>
                    <tr>
                        <th>Spécialité</th>
                        <th>Nombre de Médecins</th>
                        <th>Nombre de RDV</th>
                        <th>RDV par Médecin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($specialties_stats as $spec): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($spec['specialite']); ?></strong></td>
                        <td><?php echo $spec['medecin_count']; ?></td>
                        <td><?php echo $spec['rdv_count']; ?></td>
                        <td>
                            <strong>
                                <?php 
                                echo $spec['medecin_count'] > 0 
                                    ? round($spec['rdv_count'] / $spec['medecin_count'], 1) 
                                    : 0; 
                                ?>
                            </strong>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Status Chart
        const statusData = <?php echo json_encode($rdv_by_status); ?>;
        const statusLabels = statusData.map(item => {
            const labels = {
                'en_attente': 'En attente',
                'confirmee': 'Confirmée',
                'annulee': 'Annulée',
                'refuser': 'Refusée',
                'completer': 'Complétée'
            };
            return labels[item.statut] || item.statut;
        });
        const statusCounts = statusData.map(item => item.count);

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusCounts,
                    backgroundColor: ['#ffc107', '#16C79A', '#dc3545', '#6c757d', '#007bff']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        
        // Monthly Chart
        const monthlyData = <?php echo json_encode($monthly_stats); ?>;
        const monthLabels = monthlyData.map(item => {
            const [year, month] = item.month.split('-');
            const months = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
            return months[parseInt(month) - 1] + ' ' + year;
        });
        const monthlyCounts = monthlyData.map(item => item.count);

        new Chart(document.getElementById('monthlyChart'), {
            type: 'line',
            data: {
                labels: monthLabels,
                datasets: [{
                    label: 'Rendez-vous',
                    data: monthlyCounts,
                    borderColor: '#16C79A',
                    backgroundColor: 'rgba(22, 199, 154, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>