<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (mb_strlen($username, 'UTF-8') > 32) {
        $message = "Помилка: Ім'я користувача занадто довге (макс. 32 символи)";
        $messageType = "danger";
    } else {
        $stmtCheck = $conn->prepare("SELECT user_id FROM users WHERE user_email = ?");
        $stmtCheck->bind_param("s", $email);
        $stmtCheck->execute();
        
        if ($stmtCheck->get_result()->num_rows > 0) {
            $message = "Помилка: Користувач з таким Email вже існує";
            $messageType = "danger";
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            
            $conn->begin_transaction();

            try {
                $stmtUser = $conn->prepare("INSERT INTO users (username, user_email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)");
                $stmtUser->bind_param("ssss", $username, $email, $passwordHash, $role);
                $stmtUser->execute();
                
                if ($role == 'scout') {
                    $parts = explode(" ", $username, 2);
                    $surname = $parts[0];
                    $name = isset($parts[1]) ? $parts[1] : '';

                    $stmtScout = $conn->prepare("INSERT INTO scouts (scout_name, scout_surname, scout_email) VALUES (?, ?, ?)");
                    $stmtScout->bind_param("sss", $name, $surname, $email);
                    $stmtScout->execute();
                }

                $conn->commit();
                $message = "Користувача успішно створено";
                $messageType = "success";
                
                $username = $email = $role = ""; 

            } catch (Exception $e) {
                $conn->rollback();
                $message = "Помилка бази даних: " . $e->getMessage();
                $messageType = "danger";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Додати користувача | Скаутинг ФК Карпати</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="style.css" rel="stylesheet">
</head>
<body>

<?php include 'menu.php'; ?>

<div class="container-wide">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="section-title mb-0" style="font-size: 2rem;">ДОДАТИ КОРИСТУВАЧА</h1>
        <a href="manage_users.php" class="btn btn-outline-secondary fw-bold">
            <i class="bi bi-arrow-left me-1"></i> Список користувачів
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-6">
            
            <div class="content-box">
                <div class="box-header bg-success text-white">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Новий акаунт</h5>
                </div>
                <div class="card-body p-5">

                    <?php if($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show shadow-sm" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="add_user.php">
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small text-uppercase">Повне ім'я</label>
                            <input type="text" name="username" class="form-control" 
                                   placeholder="Прізвище Ім'я" 
                                   value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" 
                                   maxlength="32" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small text-uppercase">Email (Логін)</label>
                            <input type="email" name="email" class="form-control" 
                                   placeholder="user@karpaty.com" 
                                   value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" 
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small text-uppercase">Роль</label>
                            <select name="role" class="form-select" required>
                                <option value="" disabled selected>Оберіть роль</option>
                                <option value="scout">scout (Скаут)</option>
                                <option value="head_coach">head_coach (Головний тренер)</option>
                                <option value="manager">manager (Менеджер)</option>
                                <option value="admin">admin (Адміністратор)</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-muted small text-uppercase">Пароль</label>
                            <input type="password" name="password" class="form-control">
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg fw-bold shadow-sm">
                                СТВОРИТИ АКАУНТ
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