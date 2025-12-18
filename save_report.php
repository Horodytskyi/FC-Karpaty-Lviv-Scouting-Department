<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id'])) { 
    header("Location: authentication.php"); 
    exit; 
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $playerId = intval($_POST['player_id']);
    $summary = trim($_POST['summary']);
    $reportDate = $_POST['report_date'];
    
    $scores = isset($_POST['scores']) ? $_POST['scores'] : [];
    $levels = isset($_POST['levels']) ? $_POST['levels'] : [];
    $linkedRequestId = isset($_POST['linked_request_id']) ? intval($_POST['linked_request_id']) : 0;

    $userId = $_SESSION['user_id'];
    
    $stmtUser = $conn->prepare("SELECT user_email FROM users WHERE user_id = ?");
    $stmtUser->bind_param("i", $userId);
    $stmtUser->execute();
    $userRes = $stmtUser->get_result()->fetch_assoc();
    $userEmail = $userRes['user_email'];

    $checkScout = $conn->prepare("SELECT scout_id FROM scouts WHERE scout_email = ?");
    $checkScout->bind_param("s", $userEmail);
    $checkScout->execute();
    $resScout = $checkScout->get_result();

    if ($row = $resScout->fetch_assoc()) {
        $scoutId = $row['scout_id'];
    } else {
        die("Помилка: Профіль скаута не знайдено.");
    }

    $conn->begin_transaction();

    try {
        $stmtReport = $conn->prepare("INSERT INTO scout_reports (player_id, scout_id, report_summary, report_date) VALUES (?, ?, ?, ?)");
        $stmtReport->bind_param("iiss", $playerId, $scoutId, $summary, $reportDate);
        
        if (!$stmtReport->execute()) {
            throw new Exception("Помилка збереження звіту");
        }
        
        $reportId = $conn->insert_id;

        $stmtScore = $conn->prepare("INSERT INTO player_characteristics (player_id, characteristic_id, score, report_id) VALUES (?, ?, ?, ?)");
        foreach ($scores as $charId => $scoreVal) {
            if ($scoreVal !== '') {
                $stmtScore->bind_param("iiii", $playerId, $charId, $scoreVal, $reportId);
                $stmtScore->execute();
            }
        }

        $stmtLevel = $conn->prepare("INSERT INTO player_characteristics (player_id, characteristic_id, level, report_id) VALUES (?, ?, ?, ?)");
        foreach ($levels as $charId => $levelVal) {
            if (!empty($levelVal)) {
                $stmtLevel->bind_param("iisi", $playerId, $charId, $levelVal, $reportId);
                $stmtLevel->execute();
            }
        }

        if (isset($_POST['video_link']) && !empty(trim($_POST['video_link']))) {
            
            function getYoutubeEmbedLink($url) {
                $pattern = '%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i';
                if (preg_match($pattern, $url, $match)) {
                    return "https://www.youtube.com/embed/" . $match[1];
                }
                return null; 
            }

            $rawLink = trim($_POST['video_link']);
            $note = isset($_POST['video_note']) ? trim($_POST['video_note']) : '';
            $embedLink = getYoutubeEmbedLink($rawLink);

            if ($embedLink) {
                $stmtVideo = $conn->prepare("INSERT INTO videomaterials (player_id, material_link, material_notes) VALUES (?, ?, ?)");
                $stmtVideo->bind_param("iss", $playerId, $embedLink, $note);
                $stmtVideo->execute();
                $stmtVideo->close();
            }
        }

        if ($linkedRequestId > 0) {
            $stmtClose = $conn->prepare("UPDATE scouting_requests SET request_status = 'completed' WHERE assignment_id = ?");
            $stmtClose->bind_param("i", $linkedRequestId);
            $stmtClose->execute();
            $stmtClose->close();
        }

        $conn->commit();

        header("Location: reports.php?msg=created");
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        die("Сталася помилка: " . $e->getMessage());
    }

} else {
    header("Location: index.php");
    exit;
}
?>