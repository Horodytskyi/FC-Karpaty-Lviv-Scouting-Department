<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: authentication.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("ID гравця не вказано");
}

$playerId = intval($_GET['id']);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['updateStatus'])) {
    $newScoutStatus = $_POST['scouting_status'];
    $newPlayerStatus = $_POST['player_status'];
    $targetId = intval($_POST['player_id']);

    $stmtUpdate = $conn->prepare("UPDATE players SET scouting_status = ?, player_status = ? WHERE player_id = ?");
    $stmtUpdate->bind_param("ssi", $newScoutStatus, $newPlayerStatus, $targetId);
    
    if ($stmtUpdate->execute()) {
        header("Location: player_profile.php?id=$targetId");
        exit;
    }
}


$stmtPlayer = $conn->prepare("SELECT * FROM player_details WHERE player_id = ?");
$stmtPlayer->bind_param("i", $playerId);
$stmtPlayer->execute();
$player = $stmtPlayer->get_result()->fetch_assoc();

if (!$player) {
    die("Гравця не знайдено");
}


$queryPos = "SELECT pos.position_category FROM players p JOIN positions pos ON p.position_id = pos.position_id WHERE p.player_id = $playerId";
$resultPos = $conn->query($queryPos);
$posData = $resultPos->fetch_assoc();
$positionCategory = $posData['position_category'] ?? '';

$resultStats = $conn->query("SELECT * FROM player_statistics WHERE player_id = $playerId ORDER BY season DESC");
$resultInjuries = $conn->query("SELECT * FROM injury_data WHERE player_id = $playerId ORDER BY injury_date DESC");

$queryReports = "SELECT r.*, s.scout_surname FROM scout_reports r LEFT JOIN scouts s ON r.scout_id = s.scout_id WHERE r.player_id = $playerId ORDER BY report_date DESC";
$resultReports = $conn->query($queryReports);

$resultVideos = $conn->query("SELECT * FROM videomaterials WHERE player_id = $playerId ORDER BY material_id DESC");
$videos = [];
if ($resultVideos) {
    $videos = $resultVideos->fetch_all(MYSQLI_ASSOC);
}


$filterSql = "";
$orderSql = "";

if ($positionCategory == 'Голкіпер') {
    $filterSql = "AND c.characteristic_position IN ('Goalkeeper', 'General')";
    $orderSql = "CASE WHEN c.characteristic_position = 'Goalkeeper' THEN 1 ELSE 2 END";
} elseif ($positionCategory == 'Захист') {
    $filterSql = "AND c.characteristic_position IN ('Defensive', 'General')";
    $orderSql = "CASE WHEN c.characteristic_position = 'Defensive' THEN 1 ELSE 2 END";
} else {
    $filterSql = "AND c.characteristic_position IN ('Offensive', 'General')";
    $orderSql = "CASE WHEN c.characteristic_position = 'Offensive' THEN 1 ELSE 2 END";
}

$querySkills = "SELECT c.characteristic, c.characteristic_position, c.data_type, pc.score, pc.level 
                FROM characteristics c
                LEFT JOIN player_characteristics pc ON c.characteristic_id = pc.characteristic_id 
                AND pc.player_id = $playerId
                AND pc.report_id = (SELECT report_id FROM scout_reports WHERE player_id = $playerId ORDER BY report_date DESC, report_id DESC LIMIT 1)
                WHERE 1=1 $filterSql
                ORDER BY $orderSql, c.characteristic"; 

$resultSkills = $conn->query($querySkills);


function getAttributeColor($value, $type) {
    if ($type == 'quantitive') {
        $num = floatval($value);
        if ($num == 0) return "#6c757d";
        if ($num < 50) return "#dc3545";
        if ($num < 60) return "#fd7e14";
        if ($num < 70) return "#ffc107";
        if ($num <= 85) return "#198754";
        return "#006400"; 
    } else {
        $text = mb_strtolower(trim($value), 'UTF-8');
        if ($text == 'низький') return "#dc3545";
        if ($text == 'нижче середнього') return "#fd7e14";
        if ($text == 'середній') return "#ffc107";
        if ($text == 'вище середнього') return "#198754";
        if ($text == 'високий') return "#006400";
        return "#6c757d";
    }
}

$quantAttributes = [];
$qualAttributes = [];

if ($resultSkills && $resultSkills->num_rows > 0) {
    while($row = $resultSkills->fetch_assoc()) {
        if ($row['data_type'] == 'quantitive') {
            $row['final_value'] = $row['score'] ?? 0;
            $quantAttributes[] = $row;
        } else {
            $row['final_value'] = $row['level'] ?? '-';
            $qualAttributes[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($player['full_name']); ?> | Профіль</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="style.css" rel="stylesheet">
    
    <style>
        .player-photo-lg {
            width: 100%;
            height: 300px;
            object-fit: contain; 
            background-color: #fff;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            padding: 5px;
        }
        
        .nav-tabs {
            border-bottom: none;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .nav-tabs .nav-link {
            background-color: #e9ecef !important;
            color: #006039 !important;
            font-weight: 800;
            text-transform: uppercase;
            border: 2px solid #006039 !important;
            border-radius: 8px;
            padding: 12px 25px;
            transition: all 0.2s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .nav-tabs .nav-link:hover {
            background-color: #dbe2e8 !important; 
            color: #004d29 !important;
            transform: translateY(-2px);
        }

        /* АКТИВНА ВКЛАДКА */
        .nav-tabs .nav-link.active {
            background-color: #006039 !important; /* Зелений фон */
            color: #ffffff !important; /* Білий текст */
            border-color: #006039 !important;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .tab-content {
            padding-top: 25px;
        }
        
        .video-frame {
            width: 100%;
            height: 250px;
            border-radius: 8px;
            border: none;
        }
    </style>
</head>
<body>

<?php include 'menu.php'; ?>

<div class="container-wide">

    <div class="content-box mb-4">
        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-md-3">
                    <?php if($player['player_photo']): ?>
                        <img src="<?php echo htmlspecialchars($player['player_photo']); ?>" class="player-photo-lg" alt="Foto">
                    <?php else: ?>
                        <div class="d-flex align-items-center justify-content-center bg-light player-photo-lg">
                            <i class="bi bi-person-fill display-1 text-muted"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-9">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h1 class="fw-bold text-dark mb-2" style="font-size: 2.5rem;"><?php echo htmlspecialchars($player['full_name']); ?></h1>
                            <div class="mb-3">
                                <span class="badge bg-dark fs-6 rounded-1 me-2"><?php echo htmlspecialchars($player['position_code']); ?></span>
                                <span class="fs-5 text-muted fw-bold"><?php echo htmlspecialchars($player['club_name']); ?></span>
                            </div>
                            <div class="text-muted fs-6">
                                Вік: <strong><?php echo date_diff(date_create($player['birth_date']), date_create('today'))->y; ?></strong> років 
                                <span class="mx-2">|</span> 
                                Статус: <strong><?php echo htmlspecialchars($player['player_status']); ?></strong>
                            </div>
                        </div>
                        
                        <div class="text-end">
                            <div class="text-muted small text-uppercase fw-bold">Ринкова вартість</div>
                            <div class="display-6 fw-bold text-success mb-3">
                                <?php echo $player['market_value'] > 0 ? number_format($player['market_value'], 0, '.', ' ') . ' €' : '-'; ?>
                            </div>
                            
                            <div class="d-flex flex-column align-items-end gap-2">
                                <span class="badge bg-warning text-dark border border-warning px-3 py-2 fs-6">
                                    <?php echo htmlspecialchars($player['scouting_status']); ?>
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-dark fw-bold" data-bs-toggle="modal" data-bs-target="#editStatusModal">
                                    <i class="bi bi-pencil-square me-1"></i> Змінити статус
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4" id="profileTab" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#skills">Характеристики</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#stats">Статистика</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#injuries">Травми</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#reports">Звіти</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#videos">Відео</button>
        </li>
    </ul>

    <div class="tab-content">
        
        <div class="tab-pane fade show active" id="skills">
            <div class="content-box p-4">
                <?php if (!empty($quantAttributes)): ?>
                    <h5 class="fw-bold text-secondary text-uppercase mb-4 border-bottom pb-2">Технічні / Фізичні</h5>
                    <div class="row">
                        <?php foreach ($quantAttributes as $attr): 
                            $val = $attr['final_value'];
                            $color = getAttributeColor($val, 'quantitive');
                        ?>
                            <div class="col-md-6 mb-4">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="fw-bold"><?php echo htmlspecialchars($attr['characteristic']); ?></span>
                                    <span class="fw-bold" style="color: <?php echo $color; ?>;"><?php echo $val; ?></span>
                                </div>
                                <div class="progress" style="height: 10px; background-color: #e9ecef;">
                                    <div class="progress-bar" style="width: <?php echo $val; ?>%; background-color: <?php echo $color; ?>;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($qualAttributes)): ?>
                    <h5 class="fw-bold text-secondary text-uppercase my-4 border-bottom pb-2">Ментальні / Тактичні</h5>
                    <div class="row">
                        <?php foreach ($qualAttributes as $attr): 
                            $val = $attr['final_value'];
                            $color = getAttributeColor($val, 'qualitive');
                        ?>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($attr['characteristic']); ?></span>
                                    <span class="fw-bold" style="color: <?php echo $color; ?>;"><?php echo htmlspecialchars($val); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($quantAttributes) && empty($qualAttributes)): ?>
                    <div class="text-center text-muted py-5">Характеристики ще не додано</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="tab-pane fade" id="stats">
            <div class="content-box">
                <div class="box-header">
                    <h3 class="box-title">Статистика гравця</h3>
                </div>
                <div class="table-responsive">
                    <table class="table-clean">
                        <thead>
                            <tr>
                                <th>Сезон</th><th>Матчі</th><th>Голи</th><th>Асисти</th><th>Хвилини</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($resultStats->num_rows > 0): ?>
                                <?php while($s = $resultStats->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars($s['season']); ?></td>
                                    <td><?php echo $s['matches_played']; ?></td>
                                    <td><?php echo $s['goals']; ?></td>
                                    <td><?php echo $s['assists']; ?></td>
                                    <td><?php echo $s['minutes_played']; ?>'</td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">Немає даних</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="injuries">
             <div class="content-box">
                <div class="box-header">
                    <h3 class="box-title">Історія травм</h3>
                </div>
                <div class="table-responsive">
                    <table class="table-clean">
                        <thead>
                            <tr>
                                <th>Травма</th><th>Початок</th><th>Кінець</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($resultInjuries->num_rows > 0): ?>
                                <?php while($inj = $resultInjuries->fetch_assoc()): ?>
                                <tr>
                                    <td class="text-danger fw-bold"><?php echo htmlspecialchars($inj['injury_type']); ?></td>
                                    <td><?php echo $inj['injury_date']; ?></td>
                                    <td><?php echo $inj['return_date'] ? $inj['return_date'] : 'Активна'; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="text-center py-4 text-muted">Травм не зафіксовано</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="reports">
            <div class="d-flex flex-column gap-3">
                <?php if($resultReports->num_rows > 0): ?>
                    <?php while($rep = $resultReports->fetch_assoc()): ?>
                        <div class="content-box p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                                <span class="fw-bold text-success">Скаут: <?php echo htmlspecialchars($rep['scout_surname']); ?></span>
                                <span class="text-muted small"><?php echo $rep['report_date']; ?></span>
                            </div>
                            <p class="mb-0 text-dark"><?php echo nl2br(htmlspecialchars($rep['report_summary'])); ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="content-box p-5 text-center text-muted">Звітів ще немає</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="tab-pane fade" id="videos">
            <?php if (count($videos) > 0): ?>
                <div class="row g-4">
                    <?php foreach ($videos as $video): ?>
                        <div class="col-md-6">
                            <div class="content-box h-100">
                                <div class="p-2">
                                    <iframe src="<?php echo $video['material_link']; ?>" class="video-frame" allowfullscreen></iframe>
                                </div>
                                <?php if (!empty($video['material_notes'])): ?>
                                    <div class="px-3 pb-3 pt-1">
                                        <div class="text-muted small fw-bold"><?php echo htmlspecialchars($video['material_notes']); ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="content-box p-5 text-center text-muted">Відеоматеріали відсутні</div>
            <?php endif; ?>
        </div>

    </div> 
</div>

<div class="modal fade" id="editStatusModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title fw-bold">Зміна статусу</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <form method="POST">
            <input type="hidden" name="updateStatus" value="1">
            <input type="hidden" name="player_id" value="<?php echo $playerId; ?>">

            <div class="mb-3">
                <label class="form-label fw-bold">Скаутський статус</label>
                <select name="scouting_status" class="form-select">
                    <?php 
                    $role = $_SESSION['role'];
                    $allowedStatuses = ['Присутній у БД'];
                    
                    if ($role == 'scout') {
                        $allowedStatuses[] = 'На перегляді';
                    } elseif ($role == 'head_coach') {
                        $allowedStatuses = array_merge($allowedStatuses, ['На перегляді', 'Оренда', 'Пріоритетний трансфер']);
                    } elseif ($role == 'manager' || $role == 'admin') {
                        $allowedStatuses = array_merge($allowedStatuses, ['На перегляді', 'Оренда', 'Пріоритетний трансфер', 'На стадії переговорів', 'Гравець команди', 'У оренді']);
                    }
                    if (!in_array($player['scouting_status'], $allowedStatuses)) {
                        $allowedStatuses[] = $player['scouting_status'];
                    }

                    foreach($allowedStatuses as $st): ?>
                        <option value="<?php echo $st; ?>" <?php if($player['scouting_status'] == $st) echo 'selected'; ?>><?php echo $st; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold">Роль у команді</label>
                <select name="player_status" class="form-select">
                    <?php 
                    $playerStatuses = ['Основний гравець', 'Гравець юнацької команди', 'Резервний гравець', 'Запасний гравець', 'В оренді'];
                    foreach($playerStatuses as $pst): ?>
                        <option value="<?php echo $pst; ?>" <?php if($player['player_status'] == $pst) echo 'selected'; ?>><?php echo $pst; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-success w-100 fw-bold">Зберегти</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>