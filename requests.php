<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: authentication.php");
    exit;
}

$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];

$playersMap = [];
$playersResult = $conn->query("SELECT player_id, full_name, club_name FROM player_details ORDER BY full_name");
if ($playersResult) {
    while($row = $playersResult->fetch_assoc()) {
        $key = $row['full_name'] . " (" . $row['club_name'] . ")";
        $playersMap[$key] = $row['player_id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_task'])) {
    if ($role == 'admin' || $role == 'manager' || $role == 'head_coach') {
        
        $scoutId = intval($_POST['scout_id']);
        $message = trim($_POST['message']);
        $playerInput = $_POST['player_input'];
        
        $playerId = isset($playersMap[$playerInput]) ? $playersMap[$playerInput] : 0;

        if ($playerId > 0) {
            $stmt = $conn->prepare("INSERT INTO scouting_requests (created_by, scout_id, player_id, message, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->bind_param("iiis", $userId, $scoutId, $playerId, $message);
            
            if ($stmt->execute()) {
                header("Location: requests.php?msg=created");
                exit;
            } else {
                $errorMsg = "Помилка бази даних";
            }
            $stmt->close();
        } else {
            $errorMsg = "Гравця не знайдено. Оберіть варіант зі списку.";
        }
    }
}

$scoutsList = null;
if ($role != 'scout') {
    $scoutsList = $conn->query("SELECT scout_id, scout_name, scout_surname FROM scouts");
}

$requests = null;
if ($role == 'scout') {
    $stmtUser = $conn->prepare("SELECT user_email FROM users WHERE user_id = ?");
    $stmtUser->bind_param("i", $userId);
    $stmtUser->execute();
    $userEmail = $stmtUser->get_result()->fetch_assoc()['user_email'];
    
    $stmtScout = $conn->prepare("SELECT scout_id FROM scouts WHERE scout_email = ?");
    $stmtScout->bind_param("s", $userEmail);
    $stmtScout->execute();
    $scoutData = $stmtScout->get_result()->fetch_assoc();
    
    if ($scoutData) {
        $myScoutId = $scoutData['scout_id'];
        $sqlReq = "SELECT r.*, p.full_name, p.player_photo, p.club_name, u.username as creator_name
                   FROM scouting_requests r
                   JOIN player_details p ON r.player_id = p.player_id
                   JOIN users u ON r.created_by = u.user_id
                   WHERE r.scout_id = $myScoutId
                   ORDER BY r.request_status ASC, r.created_at DESC";
        $requests = $conn->query($sqlReq);
    }
} else {
    $sqlReq = "SELECT r.*, p.full_name, p.player_photo, p.club_name, u.username as creator_name,
               CONCAT(s.scout_name, ' ', s.scout_surname) as scout_fullname
               FROM scouting_requests r
               JOIN player_details p ON r.player_id = p.player_id
               JOIN users u ON r.created_by = u.user_id
               JOIN scouts s ON r.scout_id = s.scout_id
               ORDER BY r.created_at DESC";
    $requests = $conn->query($sqlReq);
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Центр завдань | Скаутинг ФК Карпати</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="style.css" rel="stylesheet">
    
    <style>
        .task-card { border-left: 5px solid #ffc107; transition: 0.2s; }
        .task-card.completed { border-left: 5px solid #198754; background: #f8f9fa; opacity: 0.85; }
        .task-card:hover { transform: translateY(-2px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.1)!important; }
        .player-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 50%; border: 1px solid #dee2e6; }
    </style>
</head>
<body>

<?php include 'menu.php'; ?>

<div class="container-wide">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="section-title mb-0" style="font-size: 2rem;">СКАУТИНГОВІ ЗАВДАННЯ</h1>
        <?php if($role == 'scout'): ?>
            <span class="badge bg-primary fs-6">Мої завдання</span>
        <?php else: ?>
            <span class="badge bg-dark fs-6">Панель управління</span>
        <?php endif; ?>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'created'): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            Завдання успішно призначено!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($errorMsg)): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <?php echo $errorMsg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($role != 'scout'): ?>
    <div class="content-box mb-5">
        <div class="box-header bg-success text-white">
            <h5 class="mb-0 fw-bold">Нове завдання</h5>
        </div>
        <div class="card-body p-4">
            <form method="POST" autocomplete="off">
                <input type="hidden" name="create_task" value="1">
                <div class="row g-3">
                    
                    <div class="col-md-4">
                        <label class="form-label fw-bold small text-muted">Гравець (пошук)</label>
                        <input class="form-control" list="playersList" name="player_input" placeholder="Почніть писати прізвище..." required>
                        <datalist id="playersList">
                            <?php foreach ($playersMap as $name => $id): ?>
                                <option value="<?php echo htmlspecialchars($name); ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted">Виконавець</label>
                        <select name="scout_id" class="form-select" required>
                            <option value="">-- Оберіть скаута --</option>
                            <?php 
                            if($scoutsList) $scoutsList->data_seek(0);
                            while($s = $scoutsList->fetch_assoc()): ?>
                                <option value="<?php echo $s['scout_id']; ?>">
                                    <?php echo htmlspecialchars($s['scout_name'] . ' ' . $s['scout_surname']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted">Коментар / Завдання</label>
                        <input type="text" name="message" class="form-control" placeholder="Напр: переглянути гру в захисті" required>
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-success w-100 fw-bold">Призначити</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-12">
            <?php if ($requests && $requests->num_rows > 0): ?>
                <?php while($row = $requests->fetch_assoc()): 
                    $isDone = ($row['request_status'] == 'completed');
                    $statusClass = $isDone ? 'completed' : 'active';
                ?>
                <div class="content-box mb-3 task-card <?php echo $statusClass; ?>">
                    <div class="card-body p-4 d-flex align-items-center">
                        
                        <div class="me-3">
                            <img src="<?php echo $row['player_photo'] ?: 'img/default.png'; ?>" class="player-thumb">
                        </div>

                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between">
                                <h5 class="mb-1 fw-bold">
                                    <a href="player_profile.php?id=<?php echo $row['player_id']; ?>" class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars($row['full_name']); ?>
                                    </a>
                                    <small class="text-muted fw-normal ms-2 fs-6"><?php echo htmlspecialchars($row['club_name']); ?></small>
                                </h5>
                                <span class="text-muted small border px-2 rounded bg-white">
                                    📅 <?php echo date('d.m.Y H:i', strtotime($row['created_at'])); ?>
                                </span>
                            </div>
                            
                            <p class="mb-1 text-dark mt-2">
                                <span class="badge bg-light text-dark border me-1">Завдання</span> 
                                <?php echo htmlspecialchars($row['message']); ?>
                            </p>

                            <div class="small text-muted mt-2">
                                Призначив: <strong><?php echo htmlspecialchars($row['creator_name']); ?></strong>
                                <?php if($role != 'scout'): ?>
                                    <span class="mx-2">|</span> Виконує: <strong class="text-success"><?php echo htmlspecialchars($row['scout_fullname']); ?></strong>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="ms-4 text-end" style="min-width: 150px;">
                            <?php if ($isDone): ?>
                                <span class="badge bg-success py-2 px-3 shadow-sm">✔ ВИКОНАНО</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark py-2 px-3 mb-2 d-block border border-warning">В РОБОТІ</span>
                                
                                <?php if($role == 'scout'): ?>
                                    <a href="create_report.php?id=<?php echo $row['player_id']; ?>&request_id=<?php echo $row['assignment_id']; ?>" class="btn btn-sm btn-primary w-100 fw-bold shadow-sm">
                                        📝 Створити звіт
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="content-box p-5 text-center text-muted">
                    <h4>📭 Завдань поки немає</h4>
                    <p>Тут з'являться нові скаутингові доручення.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>