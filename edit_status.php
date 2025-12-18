<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: authentication.php");
    exit;
}

$role = $_SESSION['role'];
$player_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$stmt = $conn->prepare("SELECT full_name, scouting_status, player_status FROM player_details WHERE player_id = ?");
$stmt->bind_param("i", $player_id);
$stmt->execute();
$player = $stmt->get_result()->fetch_assoc();

if (!$player) {
    die("Гравця не знайдено.");
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_scout_status = $_POST['scouting_status'];
    $new_player_status = $_POST['player_status'];


    $upd = $conn->prepare("UPDATE players SET scouting_status = ?, player_status = ? WHERE player_id = ?");
    $upd->bind_param("ssi", $new_scout_status, $new_player_status, $player_id);
    
    if($upd->execute()) {

        header("Location: profile.php?id=$player_id");
        exit;
    } else {
        echo "<div class='alert alert-danger'>Помилка оновлення: " . $conn->error . "</div>";
    }
}


$allowed_statuses = ['Присутній у БД']; 

if ($role == 'scout') {
    $allowed_statuses[] = 'На перегляді';
} 
elseif ($role == 'head_coach') {
    $allowed_statuses = array_merge($allowed_statuses, ['На перегляді', 'Оренда', 'Пріоритетний трансфер']);
} 
elseif ($role == 'manager' || $role == 'admin') {
    $allowed_statuses = array_merge($allowed_statuses, [
        'На перегляді', 'Оренда', 'Пріоритетний трансфер', 
        'На стадії переговорів', 'Гравець команди', 'У оренді'
    ]);
}

if (!in_array($player['scouting_status'], $allowed_statuses)) {
    $allowed_statuses[] = $player['scouting_status'];
}

$player_statuses = [
    'Основний гравець', 'Гравець юнацької команди', 
    'Резервний гравець', 'Запасний гравець', 'В оренді', 'Присутній у БД'
];

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Зміна статусу | <?php echo htmlspecialchars($player['full_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .card { max-width: 500px; width: 100%; border: none; box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15); }
        .card-header { background-color: #343a40; color: white; font-weight: bold; padding: 15px; }
    </style>
</head>
<body>

<div class="card">
    <div class="card-header">
        ✏️ Редагування статусу
    </div>
    <div class="card-body p-4">
        
        <h5 class="mb-4 text-center text-primary"><?php echo htmlspecialchars($player['full_name']); ?></h5>

        <form method="POST">
            
            <div class="mb-3">
                <label class="form-label fw-bold text-success">Скаутський статус</label>
                <select name="scouting_status" class="form-select">
                    <?php foreach($allowed_statuses as $st): ?>
                        <option value="<?php echo $st; ?>" <?php if($player['scouting_status'] == $st) echo 'selected'; ?>>
                            <?php echo $st; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Ваша роль: <strong><?php echo $role; ?></strong>. Список обмежено правами доступу.</div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold text-dark">Роль у команді (Player Status)</label>
                <select name="player_status" class="form-select">
                    <?php foreach($player_statuses as $pst): ?>
                        <option value="<?php echo $pst; ?>" <?php if($player['player_status'] == $pst) echo 'selected'; ?>>
                            <?php echo $pst; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success fw-bold">Зберегти зміни</button>
                <a href="profile.php?id=<?php echo $player_id; ?>" class="btn btn-outline-secondary">Скасувати</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>