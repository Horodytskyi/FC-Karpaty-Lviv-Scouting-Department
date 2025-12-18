<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: authentication.php");
    exit;
}

$isAdmin = false;
$userId = $_SESSION['user_id'];
$stmtRole = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
$stmtRole->bind_param("i", $userId);
$stmtRole->execute();
$resRole = $stmtRole->get_result()->fetch_assoc();

if ($resRole && $resRole['role'] === 'admin') {
    $isAdmin = true;
}
$_SESSION['role'] = $resRole['role'] ?? 'user';

$playersMap = [];
$playersQuery = $conn->query("SELECT player_id, full_name, club_name FROM player_details ORDER BY full_name");
if ($playersQuery) {
    while($p = $playersQuery->fetch_assoc()) {
        $label = $p['full_name'] . " (" . $p['club_name'] . ")";
        $playersMap[$label] = $p['player_id'];
    }
}

if (isset($_GET['create_report_player'])) {
    $inputName = $_GET['create_report_player'];
    
    if (isset($playersMap[$inputName])) {
        $targetId = $playersMap[$inputName];
        header("Location: create_report.php?id=" . $targetId);
        exit;
    } else {
        $errorMsg = "Гравця не знайдено у списку.";
    }
}


$scoutsList = $conn->query("SELECT scout_id, CONCAT(scout_name, ' ', scout_surname) as scout_fullname FROM scouts ORDER BY scout_surname");

$filterScout = $_GET['scout_id'] ?? '';
$filterPlayerName = trim($_GET['player_name'] ?? '');
$filterDate = $_GET['date'] ?? '';

$sql = "SELECT r.report_id, r.report_date, r.report_summary, p.player_id, p.full_name, p.club_name, p.player_photo, p.position_code, CONCAT(s.scout_name, ' ', s.scout_surname) as scout_fullname 
        FROM scout_reports r 
        JOIN player_details p ON r.player_id = p.player_id 
        LEFT JOIN scouts s ON r.scout_id = s.scout_id 
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($filterScout)) {
    $sql .= " AND r.scout_id = ?";
    $params[] = $filterScout;
    $types .= "i";
}

if (!empty($filterPlayerName)) {
    $sql .= " AND p.full_name LIKE ?";
    $params[] = "%" . $filterPlayerName . "%";
    $types .= "s";
}

if (!empty($filterDate)) {
    $sql .= " AND r.report_date = ?";
    $params[] = $filterDate;
    $types .= "s";
}

$sql .= " ORDER BY r.report_date DESC LIMIT 50";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Архів звітів | Скаутинг ФК Карпати</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="style.css" rel="stylesheet">
    
    <style>
        .report-card { transition: 0.3s; }
        .report-card:hover { box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important; transform: translateY(-2px); }
        .player-thumb { width: 60px; height: 60px; object-fit: cover; }
    </style>
</head>
<body>

<?php include 'menu.php'; ?>

<div class="container-wide">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="section-title mb-0" style="font-size: 2rem;">СТРІЧКА ЗВІТІВ</h1>
        
        <?php if($isAdmin || (isset($_SESSION['role']) && $_SESSION['role'] == 'scout')): ?>
            <button type="button" class="btn btn-success fw-bold px-4" data-bs-toggle="modal" data-bs-target="#newReportModal">
                + Новий звіт
            </button>
        <?php endif; ?>
    </div>
    
    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            Звіт успішно видалено.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if(isset($errorMsg)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $errorMsg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        
        <div class="col-md-3">
            <div class="content-box sticky-top" style="top: 100px; z-index: 10;">
                <div class="box-header">
                    <h3 class="box-title">Фільтрація</h3>
                </div>
                <div class="card-body p-4">
                    <form method="GET" action="reports.php">
                        
                        <div class="mb-3">
                            <label class="form-label small text-muted fw-bold">Пошук гравця</label>
                            <input type="text" name="player_name" class="form-control" placeholder="Прізвище..." value="<?php echo htmlspecialchars($filterPlayerName); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small text-muted fw-bold">Скаут</label>
                            <select name="scout_id" class="form-select">
                                <option value="">Всі скаути</option>
                                <?php 
                                if($scoutsList) $scoutsList->data_seek(0);
                                while($sc = $scoutsList->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $sc['scout_id']; ?>" <?php if($filterScout == $sc['scout_id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($sc['scout_fullname']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small text-muted fw-bold">Дата звіту</label>
                            <input type="date" name="date" class="form-control" value="<?php echo $filterDate; ?>">
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success fw-bold">Застосувати</button>
                            <a href="reports.php" class="btn btn-outline-secondary btn-sm">Скинути</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    
                    <div class="content-box report-card mb-3">
                        <div class="card-body p-4">
                            <div class="d-flex">
                                
                                <div class="me-3 text-center" style="width: 70px;">
                                    <?php if($row['player_photo']): ?>
                                        <img src="<?php echo htmlspecialchars($row['player_photo']); ?>" class="rounded-circle border shadow-sm player-thumb">
                                    <?php else: ?>
                                        <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center text-white shadow-sm player-thumb" style="margin:0 auto;">
                                            <span style="font-size: 20px;">👤</span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h5 class="mb-1">
                                                <a href="player_profile.php?id=<?php echo $row['player_id']; ?>" class="text-decoration-none text-dark fw-bold">
                                                    <?php echo htmlspecialchars($row['full_name']); ?>
                                                </a>
                                                <span class="badge bg-light text-dark border ms-2"><?php echo htmlspecialchars($row['position_code']); ?></span>
                                            </h5>
                                            <p class="text-muted small mb-2">
                                                <i class="bi bi-building"></i> <?php echo htmlspecialchars($row['club_name']); ?> • 
                                                Автор: <strong class="text-success"><?php echo htmlspecialchars($row['scout_fullname']); ?></strong>
                                            </p>
                                        </div>
                                        
                                        <div class="text-end">
                                            <span class="text-muted small border px-2 py-1 rounded bg-light d-inline-block mb-2">
                                                📅 <?php echo date('d.m.Y', strtotime($row['report_date'])); ?>
                                            </span>
                                            
                                            <?php if ($isAdmin): ?>
                                                <div class="mt-1">
                                                    <a href="delete_report.php?id=<?php echo $row['report_id']; ?>" 
                                                       class="btn btn-outline-danger btn-sm px-3"
                                                       onclick="return confirm('Ви впевнені? Це видалить звіт і всі оцінки до нього.');">
                                                        Видалити
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="bg-light p-3 rounded border-start border-4 border-success mt-2 position-relative">
                                        <p class="mb-0 text-dark" style="white-space: pre-line;">
                                            <?php 
                                            $summary = $row['report_summary'];
                                            if (mb_strlen($summary) > 300) {
                                                echo nl2br(htmlspecialchars(mb_substr($summary, 0, 300))) . "... ";
                                                echo "<a href='player_profile.php?id={$row['player_id']}#reports' class='fw-bold text-success text-decoration-none small'>Читати далі</a>";
                                            } else {
                                                echo nl2br(htmlspecialchars($summary));
                                            }
                                            ?>
                                        </p>
                                    </div>

                                    <div class="mt-2 text-end">
                                        <a href="player_profile.php?id=<?php echo $row['player_id']; ?>#reports" class="btn btn-sm btn-outline-secondary">
                                            Перейти до профілю <i class="bi bi-arrow-right-short"></i>
                                        </a>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                <?php endwhile; ?>
            
            <?php else: ?>
                <div class="alert alert-warning text-center p-5 shadow-sm border-0">
                    <span style="font-size: 3rem;">📭</span>
                    <h4 class="mt-3">Звітів не знайдено</h4>
                    <p class="text-muted">Спробуйте змінити параметри пошуку або створіть перший звіт.</p>
                </div>
            <?php endif; ?>

        </div>
    </div>

</div>

<div class="modal fade" id="newReportModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title fw-bold">📝 Створити новий звіт</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      
      <div class="modal-body p-4">
        <form action="reports.php" method="GET">
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Оберіть гравця зі списку:</label>
                
                <input class="form-control" list="modalPlayersList" name="create_report_player" placeholder="Почніть вводити прізвище..." required autocomplete="off">
                <datalist id="modalPlayersList">
                    <?php foreach ($playersMap as $name => $id): ?>
                        <option value="<?php echo htmlspecialchars($name); ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            
            <div class="d-grid">
                <button type="submit" class="btn btn-success btn-lg fw-bold">
                    Продовжити <i class="bi bi-arrow-right"></i>
                </button>
            </div>
        </form>
      </div>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>