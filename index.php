<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: authentication.php");
    exit;
}

$queryPlayers = "SELECT COUNT(*) as total FROM players";
$resultPlayers = $conn->query($queryPlayers);
$countPlayers = $resultPlayers ? $resultPlayers->fetch_assoc()['total'] : 0;

$queryReports = "SELECT COUNT(*) as total FROM scout_reports";
$resultReports = $conn->query($queryReports);
$countReports = $resultReports ? $resultReports->fetch_assoc()['total'] : 0;

$queryVideos = "SELECT COUNT(*) as total FROM videomaterials";
$resultVideos = $conn->query($queryVideos);
$countVideos = $resultVideos ? $resultVideos->fetch_assoc()['total'] : 0;

$queryStatuses = "SELECT scouting_status, COUNT(*) as count FROM players WHERE scouting_status IS NOT NULL GROUP BY scouting_status ORDER BY count DESC";
$resultStatuses = $conn->query($queryStatuses);

$queryLastPlayers = "SELECT p.player_id, CONCAT(p.player_surname, ' ', p.player_name) as full_name, p.player_photo, c.club_name, pos.position_code, p.scouting_status 
                     FROM players p 
                     LEFT JOIN clubs c ON p.club_id = c.club_id 
                     LEFT JOIN positions pos ON p.position_id = pos.position_id 
                     ORDER BY p.player_id DESC LIMIT 5";
$resultLastPlayers = $conn->query($queryLastPlayers);

$queryLastReports = "SELECT r.report_id, r.report_date, r.report_summary, 
                            p.player_id, CONCAT(p.player_surname, ' ', p.player_name) as full_name, p.player_photo,
                            CONCAT(s.scout_name, ' ', s.scout_surname) as scout_name
                     FROM scout_reports r 
                     JOIN players p ON r.player_id = p.player_id 
                     JOIN scouts s ON r.scout_id = s.scout_id 
                     ORDER BY r.report_date DESC, r.report_id DESC LIMIT 5";
$resultLastReports = $conn->query($queryLastReports);
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Скаутинговий відділ ФК Карпати Львів</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="style.css" rel="stylesheet">
</head>
<body>

<?php include 'menu.php'; ?>

<div class="container-wide">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="section-title mb-0" style="font-size: 2rem;">ГОЛОВНА СТОРІНКА</h1>
        <div class="text-muted small text-uppercase fw-bold">Сьогодні, <?php echo date('d.m.Y'); ?></div>
    </div>

    <div class="stat-grid">
        <div class="stat-box">
            <div>
                <div class="stat-title">Гравців у базі</div>
                <div class="stat-number"><?php echo $countPlayers; ?></div>
            </div>
            <i class="bi bi-people-fill stat-icon"></i>
        </div>
        
        <div class="stat-box">
            <div>
                <div class="stat-title">Звітів</div>
                <div class="stat-number"><?php echo $countReports; ?></div>
            </div>
            <i class="bi bi-file-text-fill stat-icon"></i>
        </div>
        
        <div class="stat-box">
            <div>
                <div class="stat-title">Відеоматеріали</div>
                <div class="stat-number"><?php echo $countVideos; ?></div>
            </div>
            <i class="bi bi-play-circle-fill stat-icon"></i>
        </div>
    </div>

    <div class="main-grid">
        
        <aside>
            <div class="content-box">
                <div class="box-header">
                    <h3 class="box-title">Статус гравців</h3>
                </div>
                <ul class="list-group list-group-flush">
                    <?php if ($resultStatuses && $resultStatuses->num_rows > 0): ?>
                        <?php while($row = $resultStatuses->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3 border-0">
                                <div class="d-flex align-items-center">
                                    <?php 
                                        $dotColor = '#ccc';
                                        if($row['scouting_status'] == 'Пріоритетний трансфер') $dotColor = '#dc3545';
                                        if($row['scouting_status'] == 'На перегляді') $dotColor = '#ffcc00';
                                        if($row['scouting_status'] == 'Гравець команди') $dotColor = '#006039';
                                        if($row['scouting_status'] == 'Оренда') $dotColor = '#0d6efd';
                                    ?>
                                    <span style="width: 10px; height: 10px; background: <?php echo $dotColor; ?>; border-radius: 50%; margin-right: 15px;"></span>
                                    <span class="fw-bold text-uppercase" style="font-size: 0.8rem; color: #444;"><?php echo htmlspecialchars($row['scouting_status']); ?></span>
                                </div>
                                <span class="badge bg-light text-dark rounded-0 border"><?php echo $row['count']; ?></span>
                            </li>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <li class="list-group-item text-center text-muted py-3">Немає даних</li>
                    <?php endif; ?>
                </ul>
            </div>
        </aside>

        <main>
            <div class="content-box">
                <div class="box-header">
                    <h3 class="box-title">Останні додані гравці</h3>
                    <a href="players.php" class="btn-all">Всі гравці</a>
                </div>
                <div class="table-responsive">
                    <table class="table-clean">
                        <thead>
                            <tr>
                                <th>Гравець</th>
                                <th>Поз.</th>
                                <th>Клуб</th>
                                <th>Статус</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($resultLastPlayers && $resultLastPlayers->num_rows > 0): ?>
                                <?php while($player = $resultLastPlayers->fetch_assoc()): ?>
                                <tr style="cursor: pointer;" onclick="window.location='player_profile.php?id=<?php echo $player['player_id']; ?>'">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo $player['player_photo'] ?: 'img/default.png'; ?>" class="player-avatar">
                                            <span class="fw-bold text-uppercase"><?php echo htmlspecialchars($player['full_name']); ?></span>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-light text-dark border fw-normal text-uppercase"><?php echo $player['position_code']; ?></span></td>
                                    <td class="text-muted small text-uppercase"><?php echo $player['club_name']; ?></td>
                                    <td>
                                        <?php 
                                            $bgColor = '#eee'; 
                                            $textColor = '#555';
                                            
                                            if($player['scouting_status'] == 'Пріоритетний трансфер') { 
                                                $bgColor = '#f8d7da'; 
                                                $textColor = '#842029'; 
                                            }
                                            elseif($player['scouting_status'] == 'На перегляді') { 
                                                $bgColor = '#fff3cd'; 
                                                $textColor = '#664d03'; 
                                            }
                                            elseif($player['scouting_status'] == 'Гравець команди') { 
                                                $bgColor = '#d1e7dd'; 
                                                $textColor = '#0f5132'; 
                                            }
                                            elseif($player['scouting_status'] == 'Оренда') { 
                                                $bgColor = '#cfe2ff'; 
                                                $textColor = '#084298'; 
                                            }
                                        ?>
                                        <span style="background: <?php echo $bgColor; ?>; color: <?php echo $textColor; ?>; padding: 4px 8px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">
                                            <?php echo htmlspecialchars($player['scouting_status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-muted"><i class="bi bi-chevron-right"></i></span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-3 text-muted">Гравців ще не додано</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="content-box">
                <div class="box-header">
                    <h3 class="box-title">Останні звіти</h3>
                    <a href="reports.php" class="btn-all">Всі звіти</a>
                </div>
                <div class="table-responsive">
                    <table class="table-clean">
                        <tbody>
                            <?php if ($resultLastReports && $resultLastReports->num_rows > 0): ?>
                                <?php while($report = $resultLastReports->fetch_assoc()): ?>
                                <tr>
                                    <td width="60">
                                        <img src="<?php echo $report['player_photo'] ?: 'img/default.png'; ?>" class="player-avatar">
                                    </td>
                                    <td>
                                        <a href="player_profile.php?id=<?php echo $report['player_id']; ?>" class="fw-bold text-dark text-decoration-none text-uppercase d-block">
                                            <?php echo htmlspecialchars($report['full_name']); ?>
                                        </a>
                                        <span class="text-muted small text-uppercase" style="font-size: 0.7rem;">
                                            Скаут: <?php echo htmlspecialchars($report['scout_name']); ?>
                                        </span>
                                    </td>
                                    <td class="text-muted small">
                                        <?php echo htmlspecialchars(mb_substr($report['report_summary'], 0, 100)) . '...'; ?>
                                    </td>
                                    <td class="text-end text-muted small fw-bold">
                                        <?php echo date('d.m.y', strtotime($report['report_date'])); ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-3 text-muted">Звітів поки немає</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>