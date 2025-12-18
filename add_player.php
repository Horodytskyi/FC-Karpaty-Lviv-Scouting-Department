<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'scout')) {
    header("Location: index.php");
    exit;
}

$message = "";
$messageType = "";
$debugOutput = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $url = escapeshellcmd($_POST['tm_url']);
    
    if (!empty($url)) {
        $scriptFolder = "python_part"; 
        $scriptFile = "add_player.py";
        $pythonExecutable = "python"; 
        $fullScriptPath = __DIR__ . DIRECTORY_SEPARATOR . $scriptFolder . DIRECTORY_SEPARATOR . $scriptFile;

        if (!file_exists($fullScriptPath)) {
            $message = "Помилка: Не знайдено файл скрипта за адресою: <br> " . $fullScriptPath;
            $messageType = "danger";
        } else {
            $command = "$pythonExecutable \"$fullScriptPath\" \"$url\" 2>&1";     
            $output = shell_exec($command);
            
            if (strpos($output, 'Success') !== false) {
                $message = "Гравця успішно імпортовано.";
                $messageType = "success";
            } 
            elseif (strpos($output, 'Duplicate') !== false) {
                $message = "Гравець вже існує в базі даних.";
                $messageType = "warning";
            } 
            else {
                $message = "Сталася помилка при виконанні скрипта.";
                $messageType = "danger";
                $debugOutput = $output;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Імпорт гравця | Скаутинг ФК Карпати</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="style.css" rel="stylesheet">
</head>
<body>

<?php include 'menu.php'; ?>

<div class="container-wide">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="section-title mb-0" style="font-size: 2rem;">ІМПОРТ ГРАВЦЯ</h1>
        <a href="players.php" class="btn btn-outline-secondary fw-bold">
            <i class="bi bi-arrow-left me-1"></i> Назад до бази
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            
            <div class="content-box">
                <div class="box-header bg-success text-white">
                    <h5 class="mb-0 fw-bold">Імпорт з Transfermarkt</h5>
                </div>
                <div class="card-body p-5">
                    
                    <?php if($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?> shadow-sm mb-4">
                            <h5 class="alert-heading fw-bold mb-1">
                                <?php echo ($messageType == 'success') ? 'Успіх!' : 'Увага!'; ?>
                            </h5>
                            <p class="mb-0"><?php echo $message; ?></p>
                            
                            <?php if($debugOutput): ?>
                                <hr>
                                <p class="mb-1 small fw-bold">Технічні деталі:</p>
                                <pre class="bg-dark text-light p-3 rounded small mb-0"><?php echo htmlspecialchars($debugOutput); ?></pre>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-4">
                            <label class="form-label fw-bold text-muted small text-uppercase">Посилання на профіль</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-link-45deg"></i></span>
                                <input type="url" name="tm_url" class="form-control" 
                                       placeholder="https://www.transfermarkt.com/..." required>
                            </div>
                            <div class="form-text mt-2">
                                Скопіюйте повне посилання на профіль гравця з сайту Transfermarkt.
                            </div>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg fw-bold shadow-sm">
                                <i class="bi bi-cloud-download me-2"></i> ЗАПУСТИТИ ІМПОРТ
                            </button>
                        </div>
                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>