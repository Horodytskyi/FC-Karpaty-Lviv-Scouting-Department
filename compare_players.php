<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: authentication.php");
    exit;
}

$playersData = [];
$playerMap = []; 

$playersResult = $conn->query("SELECT player_id, full_name, club_name FROM player_details ORDER BY full_name ASC");
if ($playersResult) {
    while($row = $playersResult->fetch_assoc()) {
        $playersData[] = $row;
        $uniqueName = $row['full_name'] . " (" . $row['club_name'] . ")";
        $playerMap[$uniqueName] = intval($row['player_id']);
    }
}

$id1 = 0;
$id2 = 0;

if (isset($_GET['player1']) && isset($_GET['player2'])) {
    $id1 = intval($_GET['player1']);
    $id2 = intval($_GET['player2']);
} elseif ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input1 = $_POST['player1_input'] ?? '';
    $input2 = $_POST['player2_input'] ?? '';
    
    $id1 = isset($playerMap[$input1]) ? $playerMap[$input1] : 0;
    $id2 = isset($playerMap[$input2]) ? $playerMap[$input2] : 0;
}

$player1 = null;
$player2 = null;
$stats1 = null;
$stats2 = null;
$skills1 = [];
$skills2 = [];
$characteristicsList = [];

if ($id1 > 0 && $id2 > 0) {
    
    function getFullPlayerData($conn, $id) {
        $stmt = $conn->prepare("SELECT pd.*, p.height, p.foot, pos.position_category FROM player_details pd JOIN players p ON pd.player_id = p.player_id JOIN positions pos ON p.position_id = pos.position_id WHERE pd.player_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    function getPlayerStats($conn, $id) {
        $stmt = $conn->prepare("SELECT * FROM player_statistics WHERE player_id = ? ORDER BY season DESC LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    function getSkillsArray($conn, $playerId) {
        $skills = [];
        $stmt = $conn->prepare("SELECT report_id FROM scout_reports WHERE player_id = ? ORDER BY report_date DESC, report_id DESC LIMIT 1");
        $stmt->bind_param("i", $playerId);
        $stmt->execute();
        $report = $stmt->get_result()->fetch_assoc();

        if ($report) {
            $reportId = $report['report_id'];
            $stmt2 = $conn->prepare("SELECT characteristic_id, score, level, (SELECT data_type FROM characteristics WHERE characteristic_id = pc.characteristic_id) as data_type FROM player_characteristics pc WHERE report_id = ?");
            $stmt2->bind_param("i", $reportId);
            $stmt2->execute();
            $res = $stmt2->get_result();
            while($row = $res->fetch_assoc()) {
                $key = intval($row['characteristic_id']);
                if ($row['data_type'] == 'quantitive') {
                    $skills[$key] = $row['score'];
                } else {
                    $skills[$key] = $row['level'];
                }
            }
        }
        return $skills;
    }

    $player1 = getFullPlayerData($conn, $id1);
    $player2 = getFullPlayerData($conn, $id2);
    
    if ($player1 && $player2) {
        $stats1 = getPlayerStats($conn, $id1);
        $stats2 = getPlayerStats($conn, $id2);
        $skills1 = getSkillsArray($conn, $id1);
        $skills2 = getSkillsArray($conn, $id2);

        $posCategory = $player1['position_category']; 
        $targetPositions = ["'General'"];
        $orderSql = "2"; 

        if ($posCategory == 'Голкіпер') {
            $targetPositions[] = "'Goalkeeper'";
            $orderSql = "CASE WHEN characteristic_position = 'Goalkeeper' THEN 1 ELSE 2 END";
        } elseif ($posCategory == 'Захист') {
            $targetPositions[] = "'Defensive'";
            $orderSql = "CASE WHEN characteristic_position = 'Defensive' THEN 1 ELSE 2 END";
        } else {
            $targetPositions[] = "'Offensive'";
            $orderSql = "CASE WHEN characteristic_position = 'Offensive' THEN 1 ELSE 2 END";
        }
        
        $inClause = implode(',', $targetPositions);
        $charResult = $conn->query("SELECT * FROM characteristics WHERE characteristic_position IN ($inClause) ORDER BY $orderSql, category, characteristic");
        
        if($charResult) {
            while($row = $charResult->fetch_assoc()) {
                $characteristicsList[] = $row;
            }
        }
    }
}

function getAge($date) {
    if (!$date) return '-';
    return date_diff(date_create($date), date_create('today'))->y;
}

function showStat($stat, $key) {
    return isset($stat[$key]) ? $stat[$key] : 0;
}

function getLevelValue($level) {
    $level = mb_strtolower(trim($level), 'UTF-8');
    switch ($level) {
        case 'низький': return 1;
        case 'нижче середнього': return 2;
        case 'середній': return 3;
        case 'вище середнього': return 4;
        case 'високий': return 5;
        default: return 0;
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Порівняння гравців | Скаутинг ФК Карпати</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="style.css" rel="stylesheet">
    
    <style>
        .vs-circle {
            width: 50px; height: 50px; background: #343a40; color: white;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-weight: bold; font-size: 1.2rem; margin: 0 auto;
            border: 4px solid white; box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .player-photo-cmp {
            width: 100px; height: 100px; object-fit: contain;
            border-radius: 50%; border: 3px solid #dee2e6; background: white;
        }
        .cmp-table td, .cmp-table th { text-align: center; vertical-align: middle; }
        .cmp-label { color: #6c757d; font-size: 0.9rem; background-color: #f8f9fa; font-weight: normal; }
        .cat-header { background: #e9ecef; font-weight: bold; text-transform: uppercase; font-size: 0.85rem; padding: 8px 15px; margin-top: 15px; border-radius: 4px; color: #495057; }
    </style>
</head>
<body>

<?php include 'menu.php'; ?>

<div class="container-wide">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="section-title mb-0" style="font-size: 2rem;">ПОРІВНЯННЯ ГРАВЦІВ</h1>
    </div>

    <div class="content-box mb-4">
        <div class="card-body py-4">
            <form action="compare_players.php" method="POST" autocomplete="off">
                <div class="row align-items-center g-3">
                    
                    <div class="col-md-5">
                        <label class="form-label fw-bold text-success">Гравець А</label>
                        <input class="form-control border-success" list="playersList" name="player1_input" placeholder="Введіть прізвище..." required 
                               value="<?php echo ($player1) ? htmlspecialchars($player1['full_name'] . " (" . $player1['club_name'] . ")") : ''; ?>">
                    </div>

                    <div class="col-md-2 text-center"><div class="vs-circle">VS</div></div>

                    <div class="col-md-5">
                        <label class="form-label fw-bold text-success">Гравець Б</label>
                        <input class="form-control border-success" list="playersList" name="player2_input" placeholder="Введіть прізвище..." required
                               value="<?php echo ($player2) ? htmlspecialchars($player2['full_name'] . " (" . $player2['club_name'] . ")") : ''; ?>">
                    </div>

                    <datalist id="playersList">
                        <?php foreach ($playersData as $p): ?>
                            <option value="<?php echo htmlspecialchars($p['full_name']); ?> (<?php echo htmlspecialchars($p['club_name']); ?>)">
                        <?php endforeach; ?>
                    </datalist>

                </div>
                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-dark fw-bold px-5">Порівняти</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($player1 && $player2): ?>
        <div class="row g-4 mb-4">
            <div class="col-md-4 text-center">
                <div class="content-box h-100 border-top border-4 border-success">
                    <div class="card-body">
                        <img src="<?php echo $player1['player_photo'] ?: 'img/default.png'; ?>" class="player-photo-cmp mb-3">
                        <h5 class="fw-bold text-success"><?php echo htmlspecialchars($player1['full_name']); ?></h5>
                        <p class="text-muted small mb-1"><?php echo $player1['club_name']; ?></p>
                        <span class="badge bg-success"><?php echo $player1['position_code']; ?></span>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="content-box h-100">
                    <div class="card-body p-0">
                        <table class="table mb-0 cmp-table">
                            <tr class="table-light"><td colspan="3" class="fw-bold small text-muted text-uppercase">ЗАГАЛЬНІ</td></tr>
                            <tr><td><?php echo getAge($player1['birth_date']); ?></td><td class="cmp-label">Вік</td><td><?php echo getAge($player2['birth_date']); ?></td></tr>
                            <tr><td><?php echo $player1['height'] ?? '-'; ?></td><td class="cmp-label">Зріст</td><td><?php echo $player2['height'] ?? '-'; ?></td></tr>
                            <tr><td><?php echo $player1['foot'] ?? '-'; ?></td><td class="cmp-label">Нога</td><td><?php echo $player2['foot'] ?? '-'; ?></td></tr>
                            <tr>
                                <td class="text-success fw-bold"><?php echo number_format($player1['market_value'], 0, '.', ' '); ?> €</td>
                                <td class="cmp-label">Ціна</td>
                                <td class="text-success fw-bold"><?php echo number_format($player2['market_value'], 0, '.', ' '); ?> €</td>
                            </tr>
                            
                            <tr class="table-light"><td colspan="3" class="fw-bold small text-muted text-uppercase">СЕЗОН 25/26</td></tr>
                            <tr><td><?php echo showStat($stats1, 'matches_played'); ?></td><td class="cmp-label">Матчі</td><td><?php echo showStat($stats2, 'matches_played'); ?></td></tr>
                            <tr><td><?php echo showStat($stats1, 'goals'); ?></td><td class="cmp-label">Голи</td><td><?php echo showStat($stats2, 'goals'); ?></td></tr>
                            <tr><td><?php echo showStat($stats1, 'assists'); ?></td><td class="cmp-label">Асисти</td><td><?php echo showStat($stats2, 'assists'); ?></td></tr>
                            <tr><td><?php echo showStat($stats1, 'minutes_played'); ?></td><td class="cmp-label">Хвилини</td><td><?php echo showStat($stats2, 'minutes_played'); ?></td></tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-4 text-center">
                <div class="content-box h-100 border-top border-4 border-success">
                    <div class="card-body">
                        <img src="<?php echo $player2['player_photo'] ?: 'img/default.png'; ?>" class="player-photo-cmp mb-3">
                        <h5 class="fw-bold text-success"><?php echo htmlspecialchars($player2['full_name']); ?></h5>
                        <p class="text-muted small mb-1"><?php echo $player2['club_name']; ?></p>
                        <span class="badge bg-success"><?php echo $player2['position_code']; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="content-box mb-5">
            <div class="card-header bg-dark text-white fw-bold text-center py-2">
                Порівняння навичок (пріоритет: <?php echo $player1['position_category']; ?>)
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <?php 
                        $currentCat = ''; 
                        foreach ($characteristicsList as $c): 
                            $id = intval($c['characteristic_id']);
                            
                            if ($c['characteristic_position'] != $currentCat) {
                                $currentCat = $c['characteristic_position'];
                                $catName = $currentCat;
                                if($catName == 'Goalkeeper') $catName = 'Воротарські';
                                if($catName == 'Defensive') $catName = 'Захисні';
                                if($catName == 'Offensive') $catName = 'Атакувальні';
                                if($catName == 'General') $catName = 'Загальні / Ментальні';
                                echo "<tr><td colspan='3' class='cat-header text-center'>$catName</td></tr>";
                            }

                            $val1 = isset($skills1[$id]) ? $skills1[$id] : '-';
                            $val2 = isset($skills2[$id]) ? $skills2[$id] : '-';

                            $color1 = '#198754';
                            $color2 = '#198754';

                            $num1 = 0; $num2 = 0;
                            if ($c['data_type'] == 'quantitive') {
                                $num1 = floatval($val1);
                                $num2 = floatval($val2);
                            } else {
                                $num1 = getLevelValue($val1);
                                $num2 = getLevelValue($val2);
                            }

                            if ($num1 > 0 && $num2 > 0) {
                                if ($num1 < $num2) {
                                    $color1 = '#dc3545';
                                } elseif ($num2 < $num1) {
                                    $color2 = '#dc3545';
                                }
                            }
                        ?>
                        <tr>
                            <td class="text-end pe-4" style="width: 40%;">
                                <?php if(is_numeric($val1)): ?>
                                    <div class="d-flex justify-content-end align-items-center">
                                        <div class="progress me-2 d-none d-md-flex" style="width: 80px; height: 6px; transform: scaleX(-1);">
                                            <div class="progress-bar" style="width: <?php echo $val1; ?>%; background-color: <?php echo $color1; ?>;"></div>
                                        </div>
                                        <span class="fw-bold fs-5" style="color: <?php echo $color1; ?>"><?php echo $val1; ?></span>
                                    </div>
                                <?php else: ?>
                                    <span class="fw-bold small" style="color: <?php echo $color1; ?>"><?php echo $val1; ?></span>
                                <?php endif; ?>
                            </td>
                            
                            <td class="text-center text-muted fw-bold small text-uppercase" style="width: 20%; background: #f8f9fa;">
                                <?php echo $c['characteristic']; ?>
                            </td>
                            
                            <td class="text-start ps-4" style="width: 40%;">
                                <?php if(is_numeric($val2)): ?>
                                    <div class="d-flex justify-content-start align-items-center">
                                        <span class="fw-bold fs-5 me-2" style="color: <?php echo $color2; ?>"><?php echo $val2; ?></span>
                                        <div class="progress d-none d-md-flex" style="width: 80px; height: 6px;">
                                            <div class="progress-bar" style="width: <?php echo $val2; ?>%; background-color: <?php echo $color2; ?>;"></div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span class="fw-bold small" style="color: <?php echo $color2; ?>"><?php echo $val2; ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>