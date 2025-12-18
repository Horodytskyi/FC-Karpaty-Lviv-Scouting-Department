<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: authentication.php");
    exit;
}

$clubsRes = $conn->query("SELECT club_name FROM clubs ORDER BY club_name");
$posRes = $conn->query("SELECT position_code FROM positions ORDER BY position_id");

$search = $_GET['search'] ?? '';
$club = $_GET['club'] ?? '';
$pos = $_GET['pos'] ?? '';
$sStatus = $_GET['s_status'] ?? '';
$ageMin = $_GET['age_min'] ?? '';
$ageMax = $_GET['age_max'] ?? '';
$priceMin = $_GET['price_min'] ?? '';
$priceMax = $_GET['price_max'] ?? '';

$sql = "SELECT * FROM player_details WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND full_name LIKE ?";
    $params[] = "%" . $search . "%";
    $types .= "s";
}

if (!empty($club)) {
    $sql .= " AND club_name = ?";
    $params[] = $club;
    $types .= "s";
}

if (!empty($pos)) {
    $sql .= " AND position_code = ?";
    $params[] = $pos;
    $types .= "s";
}

if (!empty($sStatus)) {
    $sql .= " AND scouting_status = ?";
    $params[] = $sStatus;
    $types .= "s";
}

if (!empty($ageMin)) {
    $sql .= " AND TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) >= ?";
    $params[] = (int)$ageMin;
    $types .= "i";
}

if (!empty($ageMax)) {
    $sql .= " AND TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) <= ?";
    $params[] = (int)$ageMax;
    $types .= "i";
}

if (!empty($priceMin)) {
    $sql .= " AND market_value >= ?";
    $params[] = (float)$priceMin;
    $types .= "d";
}

if (!empty($priceMax)) {
    $sql .= " AND market_value <= ?";
    $params[] = (float)$priceMax;
    $types .= "d";
}

$sql .= " ORDER BY player_id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$players = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>База гравців | Скаутинг ФК Карпати</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="style.css" rel="stylesheet">
</head>
<body>

<?php include 'menu.php'; ?>

<div class="container-wide">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="section-title mb-0" style="font-size: 2rem;">БАЗА ДАНИХ ГРАВЦІВ</h1>
        <?php if($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'scout'): ?>
            <a href="add_player.php" class="btn-all" style="background-color: #006039; color: white;">Додати гравця</a>
        <?php endif; ?>
    </div>

    <div class="content-box">
        <div class="box-header">
            <h3 class="box-title">Фільтрація та пошук</h3>
        </div>
        <div class="p-4">
            <form method="GET" action="players.php">
                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label small text-muted fw-bold">Пошук за прізвищем</label>
                        <input type="text" name="search" class="form-control" placeholder="Прізвище..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>

                    <div class="col-md-1">
                        <label class="form-label small text-muted fw-bold">Позиція</label>
                        <select name="pos" class="form-select">
                            <option value="">Всі</option>
                            <?php 
                            $posRes->data_seek(0); 
                            while($p = $posRes->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $p['position_code']; ?>" <?php if($pos == $p['position_code']) echo 'selected'; ?>>
                                    <?php echo $p['position_code']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small text-muted fw-bold">Клуб</label>
                        <select name="club" class="form-select">
                            <option value="">Всі</option>
                            <?php 
                            $clubsRes->data_seek(0);
                            while($c = $clubsRes->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $c['club_name']; ?>" <?php if($club == $c['club_name']) echo 'selected'; ?>>
                                    <?php echo $c['club_name']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-1">
                        <label class="form-label small text-muted fw-bold">Вік від</label>
                        <input type="number" name="age_min" class="form-control" value="<?php echo htmlspecialchars($ageMin); ?>">
                    </div>

                    <div class="col-md-1">
                        <label class="form-label small text-muted fw-bold">Вік до</label>
                        <input type="number" name="age_max" class="form-control" value="<?php echo htmlspecialchars($ageMax); ?>">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small text-muted fw-bold">Ціна від (€)</label>
                        <input type="number" name="price_min" class="form-control" value="<?php echo htmlspecialchars($priceMin); ?>">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small text-muted fw-bold">Ціна до (€)</label>
                        <input type="number" name="price_max" class="form-control" value="<?php echo htmlspecialchars($priceMax); ?>">
                    </div>

                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn w-100 fw-bold text-white" style="background-color: #006039;">OK</button>
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-md-3">
                        <label class="form-label small text-muted fw-bold">Статус скаутингу</label>
                        <select name="s_status" class="form-select">
                            <option value="">Всі</option>
                            <?php
                            $s_statuses = ['На перегляді', 'Пріоритетний трансфер', 'Оренда', 'На стадії переговорів', 'Гравець команди', 'У оренді'];
                            foreach($s_statuses as $st) {
                                $sel = ($sStatus == $st) ? 'selected' : '';
                                echo "<option value='$st' $sel>$st</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-9 d-flex align-items-end justify-content-end">
                        <a href="players.php" class="text-decoration-none small text-secondary">Скинути фільтри</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="content-box">
        <div class="box-header">
            <h3 class="box-title">Список гравців (<?php echo $players->num_rows; ?>)</h3>
        </div>
        <div class="table-responsive">
            <table class="table-clean">
                <thead>
                    <tr>
                        <th class="ps-4">Гравець</th>
                        <th>Позиція</th>
                        <th>Клуб</th>
                        <th>Вартість</th>
                        <th>Дата народження</th>
                        <th>Статус скаутингу</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($players->num_rows > 0): ?>
                        <?php while($row = $players->fetch_assoc()): ?>
                            <tr style="cursor: pointer;" onclick="window.location='player_profile.php?id=<?php echo $row['player_id']; ?>'">
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo $row['player_photo'] ?: 'img/default.png'; ?>" class="player-avatar">
                                        <span class="fw-bold text-uppercase"><?php echo htmlspecialchars($row['full_name']); ?></span>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border fw-normal text-uppercase"><?php echo $row['position_code']; ?></span></td>
                                <td class="text-muted small text-uppercase"><?php echo $row['club_name']; ?></td>
                                <td class="fw-bold text-dark">
                                    <?php echo $row['market_value'] > 0 ? number_format($row['market_value'], 0, '.', ' ') . ' €' : '—'; ?>
                                </td>
                                <td class="small text-dark">
                                    <?php echo $row['birth_date'] ? date('d.m.Y', strtotime($row['birth_date'])) : '—'; ?>
                                </td>
                                <td>
                                    <?php 
                                        $bg = '#eee'; $color = '#555';
                                        if($row['scouting_status'] == 'Пріоритетний трансфер') { $bg = '#f8d7da'; $color = '#842029'; }
                                        elseif($row['scouting_status'] == 'На перегляді') { $bg = '#fff3cd'; $color = '#664d03'; }
                                        elseif($row['scouting_status'] == 'Гравець команди') { $bg = '#d1e7dd'; $color = '#0f5132'; }
                                        elseif($row['scouting_status'] == 'Оренда') { $bg = '#cfe2ff'; $color = '#084298'; }
                                    ?>
                                    <span style="background: <?php echo $bg; ?>; color: <?php echo $color; ?>; padding: 4px 8px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">
                                        <?php echo htmlspecialchars($row['scouting_status']); ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <span class="text-muted"><i class="bi bi-chevron-right"></i></span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">Гравців не знайдено</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>