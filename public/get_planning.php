<?php
include '../backend/db.php';

if(isset($_POST['doctor_id'])){
    $doctor_id = $_POST['doctor_id'];
    
    // Get planning for this doctor (only future dates)
    $stmt = $pdo->prepare("SELECT id, date_planning, heure_debut, heure_fin FROM planning WHERE id_medecin=? AND date_planning >= CURDATE() ORDER BY date_planning, heure_debut");
    $stmt->execute([$doctor_id]);
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if($plans){
        foreach($plans as $p){
            $planning_id = $p['id'];
            $date = $p['date_planning'];
            
            // Format date
            $dateObj = new DateTime($date);
            $dateFormatted = $dateObj->format('l d F Y');
            
            echo '<div class="slot-container">';
            echo '<div class="slot-date-header"><i class="fa-solid fa-calendar-day"></i> ' . htmlspecialchars($dateFormatted) . '</div>';
            
            $start = strtotime($p['heure_debut']);
            $end = strtotime($p['heure_fin']);
            $interval = 3600; // 1 hour
            
            while($start < $end){
                $hour = date("H:i:s", $start);
                $hourDisplay = date("H:i", $start);
                $hourEnd = date("H:i", $start + $interval);
                
                // Count existing reservations for this hour
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM rendez_vous WHERE id_planning = ? AND heure_selectionnee = ? AND statut != 'refuser'");
                $countStmt->execute([$planning_id, $hour]);
                $reservations = $countStmt->fetchColumn();
                
                $isFull = $reservations >= 4;
                $fullClass = $isFull ? 'full' : '';
                
                echo '<div class="time-slot ' . $fullClass . '" data-planning="' . $planning_id . '" data-hour="' . $hour . '">';
                echo '<div class="time-slot-time"><i class="fa-solid fa-clock"></i> ' . $hourDisplay . ' - ' . $hourEnd . '</div>';
                echo '<div class="time-slot-info">';
                echo '<div class="slot-capacity">';
                echo '<span>' . $reservations . '/4</span>';
                echo '<div class="slot-dots">';
                for($i = 0; $i < 4; $i++){
                    if($i < $reservations){
                        echo '<div class="dot ' . ($isFull ? 'full' : 'filled') . '"></div>';
                    } else {
                        echo '<div class="dot"></div>';
                    }
                }
                echo '</div>';
                echo '</div>';
                if($isFull){
                    echo '<span style="color:#dc3545; font-weight:600;"><i class="fa-solid fa-lock"></i> Complet</span>';
                } else {
                    echo '<span style="color:#16C79A; font-weight:600;"><i class="fa-solid fa-check-circle"></i> Disponible</span>';
                }
                echo '</div>';
                echo '</div>';
                
                $start += $interval;
            }
            
            echo '</div>';
        }
    } else {
        echo '<div class="empty-slots">';
        echo '<i class="fa-solid fa-calendar-xmark"></i>';
        echo '<p>Aucun créneau disponible pour ce médecin</p>';
        echo '</div>';
    }
}
?>