<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: authentication.php");
    exit;
}

function getYoutubeEmbedLink($url) {
    $pattern = '%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i';
    if (preg_match($pattern, $url, $match)) {
        return "https://www.youtube.com/embed/" . $match[1];
    }
    return null; 
}

$msg = "";
$msgType = "";

$playersData = [];
$playersResult = $conn->query("SELECT player_id, full_name, club_name FROM player_details ORDER BY full_name");
if ($playersResult) {
    while($row = $playersResult->fetch_assoc()) {
        $playersData[] = $row;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_video'])) {
    $playerNameInput = trim($_POST['player_name_input']);
    $rawLink = $_POST['video_link'];
    $note = $_POST['note'];

    $playerId = null;
    $stmtFind = $conn->prepare("SELECT player_id FROM player_details WHERE full_name = ? LIMIT 1");
    $stmtFind->bind_param("s", $playerNameInput);
    $stmtFind->execute();
    $stmtFind->bind_result($playerId);
    $stmtFind->fetch();
    $stmtFind->close();

    if ($playerId) {
        $embedLink = getYoutubeEmbedLink($rawLink);

        if ($embedLink) {
            $stmtInsert = $conn->prepare("INSERT INTO videomaterials (player_id, material_link, material_notes) VALUES (?, ?, ?)");
            $stmtInsert->bind_param("iss", $playerId, $embedLink, $note);
            
            if ($stmtInsert->execute()) {
                header("Location: videomaterials.php?msg=added");
                exit;
            } else {
                $msg = "Помилка бази даних";
                $msgType = "danger";
            }
            $stmtInsert->close();
        } else {
            $msg = "Невірний формат посилання YouTube";
            $msgType = "warning";
        }
    } else {
        $msg = "Гравця не знайдено в базі";
        $msgType = "danger";
    }
}

$searchText = trim($_GET['search'] ?? ''); 

$sql = "SELECT v.*, p.full_name, p.player_photo, p.club_name 
        FROM videomaterials v
        JOIN player_details p ON v.player_id = p.player_id
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($searchText)) {
    $sql .= " AND (p.full_name LIKE ? OR v.material_notes LIKE ?)";
    $params[] = "%" . $searchText . "%";
    $params[] = "%" . $searchText . "%";
    $types .= "ss";
}

$sql .= " ORDER BY v.material_id DESC LIMIT 50";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$videosResult = $stmt->get_result();
$videos = $videosResult->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Відеоматеріали | Скаутинг ФК Карпати</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="style.css" rel="stylesheet">
    
    <style>
        .video-card iframe { width: 100%; height: 220px; border-radius: 8px 8px 0 0; }
        .video-card { transition: 0.3s; border: none; }
        .video-card:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
        .player-thumb-sm { width: 35px; height: 35px; object-fit: cover; border-radius: 50%; border: 1px solid #dee2e6; }
    </style>
</head>
<body>

<?php include 'menu.php'; ?>

<datalist id="players_list">
    <?php foreach ($playersData as $p): ?>
        <option value="<?php echo htmlspecialchars($p['full_name']); ?>">
            <?php echo htmlspecialchars($p['club_name']); ?>
        </option>
    <?php endforeach; ?>
</datalist>

<div class="container-wide">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="section-title mb-0" style="font-size: 2rem;">ВІДЕОМАТЕРІАЛИ</h1>
        <button type="button" class="btn btn-success fw-bold px-4" data-bs-toggle="modal" data-bs-target="#newVideoModal">
            + Нове відео
        </button>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'added'): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            Відео успішно додано!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($msg): ?>
        <div class="alert alert-<?php echo $msgType; ?> alert-dismissible fade show shadow-sm" role="alert">
            <?php echo $msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-3">
            <div class="content-box sticky-top" style="top: 100px; z-index: 10;">
                <div class="box-header">
                    <h3 class="box-title">Пошук</h3>
                </div>
                <div class="card-body p-4">
                    <form method="GET" action="videomaterials.php">
                        <div class="mb-3">
                            <label class="form-label small text-muted fw-bold">Гравець або опис</label>
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Прізвище..." 
                                   value="<?php echo htmlspecialchars($searchText); ?>">
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success fw-bold">Знайти</button>
                            <a href="videomaterials.php" class="btn btn-outline-secondary btn-sm">Скинути</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <?php if (count($videos) > 0): ?>
                <div class="row row-cols-1 row-cols-md-2 g-4">
                    <?php foreach ($videos as $video): ?>
                        <div class="col">
                            <div class="content-box video-card h-100 p-0">
                                <iframe src="<?php echo $video['material_link']; ?>" title="YouTube video player" frameborder="0" allowfullscreen></iframe>
                                
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="me-2">
                                            <?php if($video['player_photo']): ?>
                                                <img src="<?php echo htmlspecialchars($video['player_photo']); ?>" class="player-thumb-sm">
                                            <?php else: ?>
                                                <div class="player-thumb-sm bg-light d-flex align-items-center justify-content-center text-muted">
                                                    <i class="bi bi-person-fill"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold lh-1">
                                                <a href="player_profile.php?id=<?php echo $video['player_id']; ?>" class="text-decoration-none text-dark">
                                                    <?php echo htmlspecialchars($video['full_name']); ?>
                                                </a>
                                            </h6>
                                            <small class="text-muted" style="font-size: 0.8rem;"><?php echo htmlspecialchars($video['club_name']); ?></small>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($video['material_notes'])): ?>
                                        <div class="bg-light p-2 rounded border-start border-3 border-success">
                                            <p class="mb-0 small text-muted"><?php echo htmlspecialchars($video['material_notes']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-warning text-center p-5 shadow-sm border-0">
                    <span style="font-size: 3rem;">🎬</span>
                    <h4 class="mt-3">Відео не знайдено</h4>
                    <p class="text-muted">Спробуйте змінити запит пошуку.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="newVideoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title fw-bold">➕ Додати відео</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      
      <div class="modal-body p-4">
        <form method="POST" action="videomaterials.php">
            <input type="hidden" name="add_video" value="1">
            
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Гравець (Почніть вводити ім'я)</label>
                <input type="text" name="player_name_input" class="form-control" 
                       list="players_list" 
                       placeholder="Прізвище..." 
                       required autocomplete="off">
            </div>
            
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Посилання YouTube</label>
                <input type="url" name="video_link" class="form-control" placeholder="https://youtube.com/..." required>
            </div>

            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Нотатка</label>
                <textarea name="note" class="form-control" rows="2"></textarea>
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-success fw-bold">Зберегти</button>
            </div>
        </form>
      </div>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>