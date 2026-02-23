<?php
session_start();
include "../../backend/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../backend/login.php");
    exit;
}



// Fonction pour récupérer le CA des urgences


// Fonction pour récupérer le CA des rendez-vous (visites)
function getRendezVousRevenue($pdo, $startYear = null, $endYear = null, $month = null) {
    $sql = "SELECT 
                YEAR(p.date_planning) as annee,
                MONTH(p.date_planning) as mois,
                SUM(r.prix_visite) as total
            FROM rendez_vous r
            INNER JOIN planning p ON r.id_planning = p.id
            WHERE r.prix_visite IS NOT NULL 
            AND r.prix_visite > 0
            AND r.statut IN ('confirmee', 'completer')";
    
    $params = [];
    
    if ($startYear && $endYear) {
        $sql .= " AND YEAR(p.date_planning) BETWEEN :startYear AND :endYear";
        $params[':startYear'] = $startYear;
        $params[':endYear'] = $endYear;
    }
    
    if ($month && $month != 'all') {
        $sql .= " AND MONTH(p.date_planning) = :month";
        $params[':month'] = $month;
    }
    
    $sql .= " GROUP BY YEAR(p.date_planning), MONTH(p.date_planning) ORDER BY annee, mois";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fonction pour consolider tous les revenus
function getAllRevenue($pdo, $startYear = null, $endYear = null, $month = null) {
    $rdv = getRendezVousRevenue($pdo, $startYear, $endYear, $month);
    
    $consolidated = [];
    
   
    
   
    
    foreach ($rdv as $row) {
        $key = $row['annee'] . '-' . $row['mois'];
        if (!isset($consolidated[$key])) {
            $consolidated[$key] = [
                'annee' => $row['annee'],
                'mois' => $row['mois'],
                'total' => 0
            ];
        }
        $consolidated[$key]['total'] += floatval($row['total']);
    }
    
    return array_values($consolidated);
}

// Fonction pour formater les données pour JavaScript
function formatRevenueData($pdo) {
    $sql = "
            SELECT DISTINCT YEAR(p.date_planning) as annee FROM rendez_vous r 
            INNER JOIN planning p ON r.id_planning = p.id
            ORDER BY annee";
    
    $stmt = $pdo->query($sql);
    $years = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $revenueData = [];
    
    foreach ($years as $year) {
        $revenueData[$year] = array_fill(0, 12, 0);
        
        $yearRevenue = getAllRevenue($pdo, $year, $year, null);
        
        foreach ($yearRevenue as $row) {
            $monthIndex = intval($row['mois']) - 1;
            $revenueData[$year][$monthIndex] = round(floatval($row['total']), 2);
        }
    }
    
    return $revenueData;
}

// Fonction pour récupérer le total des salaires (dépenses)
function getTotalExpenses($pdo, $startYear = null, $endYear = null, $month = null) {
    $sql = "SELECT 
                YEAR(date_salaire) as annee,
                MONTH(date_salaire) as mois,
                SUM((salaire_jour * jours_travailles) + COALESCE(prime, 0) + COALESCE(avantage_nature, 0) - COALESCE(avance, 0) - COALESCE(pret, 0)) as total
            FROM salaire 
            WHERE date_salaire IS NOT NULL";
    
    $params = [];
    
    if ($startYear && $endYear) {
        $sql .= " AND YEAR(date_salaire) BETWEEN :startYear AND :endYear";
        $params[':startYear'] = $startYear;
        $params[':endYear'] = $endYear;
    }
    
    if ($month && $month != 'all') {
        $sql .= " AND MONTH(date_salaire) = :month";
        $params[':month'] = $month;
    }
    
    $sql .= " GROUP BY YEAR(date_salaire), MONTH(date_salaire) ORDER BY annee, mois";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fonction pour formater les données des dépenses pour JavaScript
function formatExpensesData($pdo) {
    $sql = "SELECT DISTINCT YEAR(date_salaire) as annee FROM salaire WHERE date_salaire IS NOT NULL
            ORDER BY annee";
    
    $stmt = $pdo->query($sql);
    $years = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $expensesData = [];
    
    foreach ($years as $year) {
        $expensesData[$year] = array_fill(0, 12, 0);
        
        $yearExpenses = getTotalExpenses($pdo, $year, $year, null);
        
        foreach ($yearExpenses as $row) {
            $monthIndex = intval($row['mois']) - 1;
            $expensesData[$year][$monthIndex] = round(floatval($row['total']), 2);
        }
    }
    
    return $expensesData;
}

// Récupérer les paramètres URL pour conserver les valeurs
$startYearParam = isset($_GET['startYear']) ? intval($_GET['startYear']) : null;
$endYearParam = isset($_GET['endYear']) ? intval($_GET['endYear']) : null;
$monthParam = isset($_GET['month']) ? $_GET['month'] : 'all';

// Récupérer les données
$revenueData = formatRevenueData($pdo);
$expensesData = formatExpensesData($pdo);

// Déterminer les années par défaut
$availableYears = array_keys($revenueData);
if (!$startYearParam && count($availableYears) > 0) {
    $startIdx = max(0, count($availableYears) - 3);
    $startYearParam = $availableYears[$startIdx];
    $endYearParam = $availableYears[count($availableYears) - 1];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques Chiffre d'Affaires</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700&display=swap" rel="stylesheet">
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

        .btn-group {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 12px 25px;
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

        .btn-primary {
            background: #16C79A;
            color: white;
        }

        .btn-primary:hover {
            background: #11698E;
        }

        .btn-secondary {
            background: #11698E;
            color: white;
        }

        .btn-secondary:hover {
            background: #19456B;
        }

        .filters-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .filters-title {
            color: #19456B;
            font-size: 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            color: #19456B;
            font-weight: 600;
            font-size: 14px;
        }

        .filter-group select,
        .filter-group input {
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: #16C79A;
        }

        .year-range-selection {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .selected-years-display {
            margin-top: 15px;
            padding: 15px;
            background: #e8f8f5;
            border: 2px solid #16C79A;
            border-radius: 8px;
        }

        .selected-years-display h4 {
            color: #19456B;
            font-size: 14px;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .years-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .year-tag {
            padding: 6px 12px;
            background: #16C79A;
            color: white;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .error-message {
            color: #dc3545;
            font-size: 13px;
            margin-top: 5px;
            display: none;
        }

        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-info h3 {
            color: #666;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .stat-info .amount {
            color: #19456B;
            font-size: 28px;
            font-weight: 700;
        }

        .stat-info .change {
            font-size: 12px;
            margin-top: 5px;
        }

        .stat-info .change.positive {
            color: #16C79A;
        }

        .stat-info .change.negative {
            color: #dc3545;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-card.primary .stat-icon {
            background: linear-gradient(135deg, #16C79A 0%, #11698E 100%);
            color: white;
        }

        .stat-card.info .stat-icon {
            background: linear-gradient(135deg, #11698E 0%, #19456B 100%);
            color: white;
        }

        .stat-card.success .stat-icon {
            background: linear-gradient(135deg, #16C79A 0%, #0fa57d 100%);
            color: white;
        }

        .chart-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .chart-header h2 {
            color: #19456B;
            font-size: 22px;
        }

        .chart-tabs {
            display: flex;
            gap: 10px;
        }

        .chart-tab {
            padding: 8px 20px;
            border: 2px solid #e0e0e0;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            color: #666;
            transition: all 0.3s;
        }

        .chart-tab.active {
            background: #16C79A;
            color: white;
            border-color: #16C79A;
        }

        #chartCanvas {
            width: 100%;
            max-height: 400px;
        }

        .comparison-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .comparison-header {
            color: #19456B;
            font-size: 22px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .comparison-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .year-comparison {
            padding: 20px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            transition: all 0.3s;
        }

        .year-comparison:hover {
            border-color: #16C79A;
            background: #f8fffe;
        }

        .year-comparison h3 {
            color: #19456B;
            font-size: 18px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .month-stats {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .month-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .month-row:last-child {
            border-bottom: none;
        }

        .month-name {
            color: #666;
            font-weight: 600;
        }

        .month-amount {
            color: #19456B;
            font-weight: 700;
        }

        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .filters-grid {
                grid-template-columns: 1fr;
            }

            .chart-tabs {
                flex-wrap: wrap;
            }
            
            .year-range-selection {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-chart-line"></i> Statistiques Chiffre d'Affaires</h1>
            <div class="btn-group">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
            </div>
        </div>

        <div class="filters-section">
            <div class="filters-title">
                <i class="fas fa-filter"></i>
                Filtres et Comparaison
            </div>
            <div class="filters-grid">
                <div class="year-range-selection">
                    <div class="filter-group">
                        <label for="startYear"><i class="fas fa-calendar-check"></i> Année de départ</label>
                        <input type="number" id="startYear" min="2018" max="2030" placeholder="Ex: 2020" value="<?php echo $startYearParam; ?>">
                        <span class="error-message" id="startYearError">Veuillez entrer une année valide</span>
                    </div>
                    <div class="filter-group">
                        <label for="endYear"><i class="fas fa-calendar-times"></i> Année de fin</label>
                        <input type="number" id="endYear" min="2018" max="2030" placeholder="Ex: 2024" value="<?php echo $endYearParam; ?>">
                        <span class="error-message" id="endYearError">Veuillez entrer une année valide</span>
                    </div>
                </div>
                
                <div id="selectedYearsDisplay" class="selected-years-display" style="display: none;">
                    <h4><i class="fas fa-calendar-alt"></i> Années sélectionnées pour la comparaison</h4>
                    <div class="years-tags" id="yearsTags"></div>
                </div>

                <div class="filter-group">
                    <label for="monthFilter"><i class="fas fa-calendar-day"></i> Filtrer par mois (optionnel)</label>
                    <select id="monthFilter">
                        <option value="all" <?php echo $monthParam == 'all' ? 'selected' : ''; ?>>Tous les mois</option>
                        <option value="1" <?php echo $monthParam == '1' ? 'selected' : ''; ?>>Janvier</option>
                        <option value="2" <?php echo $monthParam == '2' ? 'selected' : ''; ?>>Février</option>
                        <option value="3" <?php echo $monthParam == '3' ? 'selected' : ''; ?>>Mars</option>
                        <option value="4" <?php echo $monthParam == '4' ? 'selected' : ''; ?>>Avril</option>
                        <option value="5" <?php echo $monthParam == '5' ? 'selected' : ''; ?>>Mai</option>
                        <option value="6" <?php echo $monthParam == '6' ? 'selected' : ''; ?>>Juin</option>
                        <option value="7" <?php echo $monthParam == '7' ? 'selected' : ''; ?>>Juillet</option>
                        <option value="8" <?php echo $monthParam == '8' ? 'selected' : ''; ?>>Août</option>
                        <option value="9" <?php echo $monthParam == '9' ? 'selected' : ''; ?>>Septembre</option>
                        <option value="10" <?php echo $monthParam == '10' ? 'selected' : ''; ?>>Octobre</option>
                        <option value="11" <?php echo $monthParam == '11' ? 'selected' : ''; ?>>Novembre</option>
                        <option value="12" <?php echo $monthParam == '12' ? 'selected' : ''; ?>>Décembre</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button class="btn btn-primary" onclick="applyFilters()">
                        <i class="fas fa-search"></i> Appliquer les filtres
                    </button>
                </div>
            </div>
        </div>

        <div class="stats-cards">
            <div class="stat-card primary">
                <div class="stat-info">
                    <h3>CA Total</h3>
                    <div class="amount" id="totalRevenue">0 MAD</div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-coins"></i>
                </div>
            </div>
            <div class="stat-card info">
                <div class="stat-info">
                    <h3>CA Moyen Mensuel</h3>
                    <div class="amount" id="avgRevenue">0 MAD</div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
            </div>
            <div class="stat-card success">
                <div class="stat-info">
                    <h3>Meilleur Mois</h3>
                    <div class="amount" id="bestMonth">-</div>
                    <div class="change positive" id="bestAmount"></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-trophy"></i>
                </div>
            </div>
            <div class="stat-card info">
                <div class="stat-info">
                    <h3>Total Dépenses</h3>
                    <div class="amount" id="totalExpenses">0 MAD</div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>
            <div class="stat-card success">
                <div class="stat-info">
                    <h3>Bénéfice Net</h3>
                    <div class="amount" id="netProfit">0 MAD</div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>
        
        <div class="chart-section">
            <div class="chart-header">
                <h2><i class="fas fa-chart-area"></i> Évolution du Chiffre d'Affaires</h2>
                <div class="chart-tabs">
                    <button class="chart-tab active" onclick="changeChartView('monthly')">Mensuel</button>
                    <button class="chart-tab" onclick="changeChartView('yearly')">Annuel</button>
                </div>
            </div>
            <canvas id="chartCanvas"></canvas>
        </div>

        <div class="comparison-section">
            <div class="comparison-header">
                <i class="fas fa-balance-scale"></i>
                Comparaison des Années
            </div>
            <div class="comparison-grid" id="comparisonGrid">
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    <script>
        const revenueData = <?php echo json_encode($revenueData); ?>;
        const expensesData = <?php echo json_encode($expensesData); ?>;

        const chartColors = [
            '#11698E', '#16C79A', '#19456B', '#F4743B', '#9B59B6', 
            '#3498DB', '#E74C3C', '#F39C12', '#1ABC9C'
        ];

        const months = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
        const fullMonths = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
        
        let currentChart = null;
        let currentView = 'monthly';
        let selectedYears = [];

        function init() {
            const years = Object.keys(revenueData);
            if (years.length > 0) {
                const minYear = Math.min(...years.map(y => parseInt(y)));
                const maxYear = Math.max(...years.map(y => parseInt(y)));
                document.getElementById('startYear').min = minYear;
                document.getElementById('startYear').max = maxYear;
                document.getElementById('endYear').min = minYear;
                document.getElementById('endYear').max = maxYear;
                
                // Si les valeurs ne sont pas définies, utiliser les valeurs par défaut
                if (!document.getElementById('startYear').value) {
                    const startIdx = Math.max(0, years.length - 3);
                    document.getElementById('startYear').value = years[startIdx];
                    document.getElementById('endYear').value = years[years.length - 1];
                }
            }
            applyFilters();
        }

        function validateYears() {
            const startYear = parseInt(document.getElementById('startYear').value);
            const endYear = parseInt(document.getElementById('endYear').value);
            const availableYears = Object.keys(revenueData).map(y => parseInt(y));
            
            const startYearError = document.getElementById('startYearError');
            const endYearError = document.getElementById('endYearError');
            
            let isValid = true;
            
            startYearError.style.display = 'none';
            endYearError.style.display = 'none';
            
            if (!startYear || availableYears.length === 0 || startYear < Math.min(...availableYears) || startYear > Math.max(...availableYears)) {
                startYearError.textContent = availableYears.length > 0 ? 
                    `L'année doit être entre ${Math.min(...availableYears)} et ${Math.max(...availableYears)}` :
                    'Aucune donnée disponible';
                startYearError.style.display = 'block';
                isValid = false;
            }
            
            if (!endYear || availableYears.length === 0 || endYear < Math.min(...availableYears) || endYear > Math.max(...availableYears)) {
                endYearError.textContent = availableYears.length > 0 ?
                    `L'année doit être entre ${Math.min(...availableYears)} et ${Math.max(...availableYears)}` :
                    'Aucune donnée disponible';
                endYearError.style.display = 'block';
                isValid = false;
            }
            
            if (isValid && endYear < startYear) {
                endYearError.textContent = 'L\'année de fin doit être supérieure ou égale à l\'année de départ';
                endYearError.style.display = 'block';
                isValid = false;
            }
            
            return isValid;
        }

        function applyFilters() {
            if (!validateYears()) {
                return;
            }
            
            const startYear = parseInt(document.getElementById('startYear').value);
            const endYear = parseInt(document.getElementById('endYear').value);
            const month = document.getElementById('monthFilter').value;
            
            // Mettre à jour l'URL pour conserver les paramètres
            const url = new URL(window.location);
            url.searchParams.set('startYear', startYear);
            url.searchParams.set('endYear', endYear);
            url.searchParams.set('month', month);
            window.history.pushState({}, '', url);
            
            selectedYears = [];
            for (let year = startYear; year <= endYear; year++) {
                if (revenueData[year]) {
                    selectedYears.push(year.toString());
                }
            }
            
            updateSelectedYearsDisplay();
            updateStatCards();
            updateChart();
            updateComparison();
        }

        function updateSelectedYearsDisplay() {
            const display = document.getElementById('selectedYearsDisplay');
            const tagsContainer = document.getElementById('yearsTags');
            
            if (selectedYears.length > 0) {
                display.style.display = 'block';
                tagsContainer.innerHTML = selectedYears.map(year => 
                    `<span class="year-tag">${year}</span>`
                ).join('');
            } else {
                display.style.display = 'none';
            }
        }

        function updateStatCards() {
            const month = document.getElementById('monthFilter').value;
            let allData = [];
            let allExpenses = [];
            
            // Collecter toutes les données selon le filtre mois
            if (month !== 'all') {
                const monthIndex = parseInt(month) - 1;
                selectedYears.forEach(year => {
                    const value = revenueData[year][monthIndex];
                    if (value > 0) allData.push(value);
                    
                    if (expensesData[year]) {
                        const expValue = expensesData[year][monthIndex];
                        if (expValue > 0) allExpenses.push(expValue);
                    }
                });
            } else {
                selectedYears.forEach(year => {
                    revenueData[year].forEach(val => {
                        if (val > 0) allData.push(val);
                    });
                    
                    if (expensesData[year]) {
                        expensesData[year].forEach(val => {
                            if (val > 0) allExpenses.push(val);
                        });
                    }
                });
            }

            const total = allData.reduce((sum, val) => sum + val, 0);
            const totalExpenses = allExpenses.reduce((sum, val) => sum + val, 0);
            const netProfit = total - totalExpenses;
            const avg = allData.length > 0 ? total / allData.length : 0;
            
            // Trouver le meilleur mois
            let maxValue = 0;
            let maxMonth = 0;
            let maxYear = '';
            
            selectedYears.forEach(year => {
                revenueData[year].forEach((val, idx) => {
                    if (val > maxValue) {
                        maxValue = val;
                        maxMonth = idx;
                        maxYear = year;
                    }
                });
            });

            document.getElementById('totalRevenue').textContent = formatCurrency(total);
            document.getElementById('avgRevenue').textContent = formatCurrency(avg);
            document.getElementById('bestMonth').textContent = maxValue > 0 ? `${fullMonths[maxMonth]} ${maxYear}` : '-';
            document.getElementById('bestAmount').textContent = maxValue > 0 ? formatCurrency(maxValue) : '';
            document.getElementById('totalExpenses').textContent = formatCurrency(totalExpenses);
            document.getElementById('netProfit').textContent = formatCurrency(netProfit);
        }

        function updateChart() {
            const ctx = document.getElementById('chartCanvas').getContext('2d');
            
            if (currentChart) {
                currentChart.destroy();
            }

            if (currentView === 'monthly') {
                createMonthlyChart(ctx);
            } else {
                createYearlyChart(ctx);
            }
        }

        function createMonthlyChart(ctx) {
            const datasets = selectedYears.map((year, index) => ({
                label: year,
                data: revenueData[year],
                borderColor: chartColors[index % chartColors.length],
                backgroundColor: chartColors[index % chartColors.length] + '20',
                tension: 0.4,
                fill: true,
                borderWidth: 3
            }));

            currentChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: months,
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                padding: 15,
                                font: {
                                    size: 13,
                                    weight: 'bold'
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + formatCurrency(context.parsed.y);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return (value / 1000) + 'K MAD';
                                }
                            }
                        }
                    }
                }
            });
        }

        function createYearlyChart(ctx) {
            const yearlyTotals = selectedYears.map(year => 
                revenueData[year].reduce((sum, val) => sum + val, 0)
            );

            currentChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: selectedYears,
                    datasets: [{
                        label: 'Chiffre d\'Affaires Annuel',
                        data: yearlyTotals,
                        backgroundColor: selectedYears.map((_, index) => 
                            chartColors[index % chartColors.length] + 'CC'
                        ),
                        borderColor: selectedYears.map((_, index) => 
                            chartColors[index % chartColors.length]
                        ),
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return formatCurrency(context.parsed.y);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return (value / 1000) + 'K MAD';
                                }
                            }
                        }
                    }
                }
            });
        }

        function changeChartView(view) {
            currentView = view;
            document.querySelectorAll('.chart-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            updateChart();
        }

        function updateComparison() {
            const grid = document.getElementById('comparisonGrid');
            grid.innerHTML = selectedYears.map(year => createYearComparison(year)).join('');
        }

        function createYearComparison(year) {
            const data = revenueData[year];
            let html = `
                <div class="year-comparison">
                    <h3><i class="fas fa-calendar"></i> Année ${year}</h3>
                    <div class="month-stats">
            `;

            data.forEach((amount, index) => {
                if (amount > 0) {
                    html += `
                        <div class="month-row">
                            <span class="month-name">${fullMonths[index]}</span>
                            <span class="month-amount">${formatCurrency(amount)}</span>
                        </div>
                    `;
                }
            });

            const total = data.reduce((sum, val) => sum + val, 0);
            html += `
                        <div class="month-row" style="border-top: 2px solid #16C79A; margin-top: 10px; padding-top: 10px; font-weight: 700;">
                            <span class="month-name">TOTAL</span>
                            <span class="month-amount" style="color: #16C79A;">${formatCurrency(total)}</span>
                        </div>
                    </div>
                </div>
            `;

            return html;
        }

        function formatCurrency(amount) {
            return amount.toLocaleString('fr-FR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' MAD';
        }

        // Initialisation au chargement de la page
        window.addEventListener('DOMContentLoaded', init);
    </script>
</body>
</html>