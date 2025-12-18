<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id'])) { header("Location: authentication.php"); exit; }
if (!isset($_GET['id'])) { die("ID гравця не вказано"); }

$playerId = intval($_GET['id']);
$requestId = isset($_GET['request_id']) ? intval($_GET['request_id']) : 0;

$stmtPlayer = $conn->prepare("SELECT p.full_name, p.position_code, p.club_name, pos.position_category FROM player_details p JOIN players pl ON p.player_id = pl.player_id JOIN positions pos ON pl.position_id = pos.position_id WHERE p.player_id = ?");
$stmtPlayer->bind_param("i", $playerId);
$stmtPlayer->execute();
$player = $stmtPlayer->get_result()->fetch_assoc();

if (!$player) { die("Гравця не знайдено"); }

$posCat = $player['position_category']; 
$targetPositions = [];
$orderSql = "";

if ($posCat == 'Голкіпер') {
    $targetPositions = ["'Goalkeeper'", "'General'"];
    $orderSql = "CASE WHEN characteristic_position = 'Goalkeeper' THEN 1 ELSE 2 END";
} elseif ($posCat == 'Захист') {
    $targetPositions = ["'Defensive'", "'General'"];
    $orderSql = "CASE WHEN characteristic_position = 'Defensive' THEN 1 ELSE 2 END";
} else {
    $targetPositions = ["'Offensive'", "'General'"];
    $orderSql = "CASE WHEN characteristic_position = 'Offensive' THEN 1 ELSE 2 END";
}

$inClause = implode(',', $targetPositions);
$resultChar = $conn->query("SELECT * FROM characteristics WHERE characteristic_position IN ($inClause) ORDER BY $orderSql, category, characteristic");

$qualitiveOptions = ['Низький', 'Нижче середнього', 'Середній', 'Вище середнього', 'Високий'];
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Новий звіт: <?php echo htmlspecialchars($player['full_name']); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="style.css" rel="stylesheet">
    
    <style>
        .range-value {
            width: 40px;
            text-align: center;
            font-weight: bold;
            color: #006039;
        }
        
        input[type=range] {
            -webkit-appearance: none; 
            width: 100%; 
            background: transparent; 
        }

        input[type=range]::-webkit-slider-thumb {
            -webkit-appearance: none;
            height: 20px;
            width: 20px;
            border-radius: 50%;
            background: #006039;
            cursor: pointer;
            margin-top: -8px; 
            box-shadow: 0 1px 3px rgba(0,0,0,0.3);
        }

        input[type=range]::-webkit-slider-runnable-track {
            width: 100%;
            height: 4px;
            cursor: pointer;
            background: #dee2e6;
            border-radius: 2px;
        }

        input[type=range]::-moz-range-thumb {
            height: 20px;
            width: 20px;
            border: none;
            border-radius: 50%;
            background: #006039;
            cursor: pointer;
            box-shadow: 0 1px 3px rgba(0,0,0,0.3);
        }

        input[type=range]::-moz-range-track {
            width: 100%;
            height: 4px;
            cursor: pointer;
            background: #dee2e6;
            border-radius: 2px;
        }
    </style>
</head>
<body>

<?php include 'menu.php'; ?>

<div class="container-wide">
    
    <div class="text-center mb-5">
        <h4 class="text-secondary fw-bold text-uppercase mb-2">Новий звіт</h4>
        <h1 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($player['full_name']); ?></h1>
        <div class="mb-2">
            <span class="badge bg-dark fs-6"><?php echo $player['position_code']; ?></span>
            <span class="text-muted ms-2 fw-bold"><?php echo $player['club_name']; ?></span>
        </div>
    </div>

    <form action="save_report.php" method="POST">
        <input type="hidden" name="player_id" value="<?php echo $playerId; ?>">
        <?php if ($requestId > 0): ?>
            <input type="hidden" name="linked_request_id" value="<?php echo $requestId; ?>">
        <?php endif; ?>

        <div class="row g-4">
            
            <div class="col-lg-7">
                <div class="content-box">
                    <div class="box-header bg-light">
                        <h5 class="mb-0 fw-bold text-dark">Оцінювання навичок</h5>
                    </div>
                    <div class="card-body p-4">
                        <?php 
                        $currentGroupLabel = "";
                        
                        if ($resultChar && $resultChar->num_rows > 0):
                            while($row = $resultChar->fetch_assoc()): 
                                $cPos = $row['characteristic_position'];
                                $cType = $row['data_type'];
                                
                                $groupLabel = $cPos;
                                if($cPos == 'Goalkeeper') $groupLabel = "Воротарські навички";
                                if($cPos == 'Defensive')  $groupLabel = "Захисні навички";
                                if($cPos == 'Offensive')  $groupLabel = "Атакувальні навички";
                                if($cPos == 'General')    $groupLabel = "Тактичні / Фізичні / Ментальні";

                                if ($currentGroupLabel != $groupLabel) {
                                    $currentGroupLabel = $groupLabel;
                                    echo "<h5 class='text-success mt-4 mb-3 border-bottom pb-2 fw-bold text-uppercase'>$currentGroupLabel</h5>";
                                }
                            ?>
                                <div class="mb-3 row align-items-center">
                                    <label class="col-sm-5 col-form-label fw-bold">
                                        <?php echo $row['characteristic']; ?> 
                                        <div class="text-muted fw-normal fst-italic small">(<?php echo $row['category']; ?>)</div>
                                    </label>
                                    
                                    <div class="col-sm-7">
                                        <?php if ($cType == 'quantitive'): ?>
                                            <div class="d-flex align-items-center bg-white p-2 rounded border">
                                                <input type="range" class="form-range flex-grow-1 me-3" 
                                                       name="scores[<?php echo $row['characteristic_id']; ?>]" 
                                                       min="1" max="100" step="1" value="50"
                                                       oninput="this.parentElement.querySelector('.range-value').innerText = this.value"> 
                                                <span class="range-value">50</span>
                                            </div>
                                        <?php else: ?>
                                            <select name="levels[<?php echo $row['characteristic_id']; ?>]" class="form-select border-success">
                                                <?php foreach ($qualitiveOptions as $opt): ?>
                                                    <option value="<?php echo $opt; ?>" <?php if($opt == 'Середній') echo 'selected'; ?>>
                                                        <?php echo $opt; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="alert alert-warning">Характеристики не знайдені.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-5">
                <div class="content-box sticky-top" style="top: 100px; z-index: 10;">
                    <div class="box-header bg-success text-white">
                        <h5 class="mb-0 fw-bold">Підсумок звіту</h5>
                    </div>
                    <div class="card-body p-4">
                        
                        <div class="mb-3">
                            <label class="fw-bold form-label text-muted small text-uppercase">Дата звіту</label>
                            <input type="date" name="report_date" class="form-control fw-bold" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <div class="mb-4">
                            <label class="fw-bold form-label text-muted small text-uppercase">Текстове резюме</label>
                            <textarea name="summary" class="form-control" rows="10" 
                                      placeholder="Опишіть сильні та слабкі сторони гравця, тактичну грамотність..." required></textarea>
                        </div>

                        <div class="card border mb-4 bg-light">
                            <div class="card-body">
                                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-play-btn me-2 text-danger"></i>Додати відео (YouTube)</h6>
                                <div class="mb-2">
                                    <input type="url" name="video_link" class="form-control form-control-sm mb-2" placeholder="https://www.youtube.com/watch?v=...">
                                    <input type="text" name="video_note" class="form-control form-control-sm" placeholder="Короткий опис відео...">
                                </div>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg fw-bold shadow-sm">
                                <i class="bi bi-save me-2"></i> ЗБЕРЕГТИ ЗВІТ
                            </button>
                            <a href="player_profile.php?id=<?php echo $playerId; ?>" class="btn btn-outline-secondary fw-bold">
                                СКАСУВАТИ
                            </a>
                        </div>

                    </div>
                </div>
            </div>

        </div> 
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>