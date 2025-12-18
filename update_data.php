<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['run_all_updates'])) {
        
        set_time_limit(0); 
        
        $scriptDir = __DIR__ . DIRECTORY_SEPARATOR . "python_part"; 
        $scriptFile = "transfermarkt.py"; 
        $scriptPath = $scriptDir . DIRECTORY_SEPARATOR . $scriptFile;

        $python = "python"; 

        if (file_exists($scriptPath)) {
            $cmd = "$python \"$scriptPath\" 2>&1";
            shell_exec($cmd);
            
            $message = "Оновлення даних успішно завершено.";
            $messageType = "success";
        } else {
            $message = "Критична помилка: Файл скрипта не знайдено за адресою: <br>" . $scriptPath;
            $messageType = "danger";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Центр оновлень | Скаутинг ФК Карпати</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="style.css" rel="stylesheet">
</head>
<body>

<?php include 'menu.php'; ?>

<div class="container-wide">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="section-title mb-0" style="font-size: 2rem;">ЦЕНТР ОНОВЛЕНЬ</h1>
        <a href="index.php" class="btn btn-outline-secondary fw-bold">
            <i class="bi bi-arrow-left me-1"></i> На головну
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="content-box">
                <div class="box-header bg-dark text-white">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-gear-fill me-2"></i>Оновлення бази даних</h5>
                </div>
                <div class="card-body p-5 text-center">
                    
                    <?php if($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?> shadow-sm mb-4 text-start">
                            <h5 class="alert-heading fw-bold mb-1">
                                <?php echo ($messageType == 'success') ? 'Успіх!' : 'Помилка!'; ?>
                            </h5>
                            <p class="mb-0"><?php echo $message; ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="mb-4">
                        <span style="font-size: 4rem;">🔄</span>
                    </div>

                    <h3 class="fw-bold mb-3">Синхронізація з Transfermarkt</h3>
                    <p class="text-muted mb-5" style="max-width: 600px; margin: 0 auto;">
                        Ця дія автоматично оновить ринкову вартість, терміни контрактів та ігрову статистику (голи, асисти, хвилини) для всіх гравців, що знаходяться у вашій базі даних. Процес може зайняти деякий час.
                    </p>
                    
                    <form method="POST" action="">
                        <button type="submit" name="run_all_updates" class="btn btn-success btn-lg px-5 fw-bold shadow-sm">
                            ЗАПУСТИТИ ОНОВЛЕННЯ
                        </button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>