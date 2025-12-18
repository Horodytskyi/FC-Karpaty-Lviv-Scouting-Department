<?php
session_start();
include_once 'connection.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $passwordRaw = $_POST['password'];

    $sql = "SELECT user_id, username, password_hash, role FROM users WHERE user_email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($passwordRaw, $row['password_hash'])) {
            $_SESSION['user_id'] = $row['user_id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];
            
            header("Location: index.php");
            exit;
        } else {
            $message = "Невірний пароль";
        }
    } else {
        $message = "Користувача з таким email не знайдено";
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Вхід | Скаутинг ФК Карпати</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    
    <style>
        body {
            padding-top: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .login-card {
            width: 100%;
            max-width: 400px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border-top: 5px solid #006039;
        }
        .btn-green {
            background-color: #006039;
            color: white;
            font-weight: 700;
            text-transform: uppercase;
        }
        .btn-green:hover {
            background-color: #004d29;
            color: white;
        }
        .form-control:focus {
            border-color: #006039;
            box-shadow: 0 0 0 0.25rem rgba(0, 96, 57, 0.25);
        }
    </style>
</head>
<body>

    <div class="container d-flex justify-content-center">
        <div class="card login-card p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="club_logo/Karpaty.png" alt="Logo" style="height: 100px; margin-bottom: 15px;">
                <h4 class="fw-bold text-uppercase" style="color: #006039;">Вхід у систему</h4>
            </div>

            <?php if($message): ?>
                <div class="alert alert-danger text-center py-2" role="alert">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label fw-bold text-muted small">Email адреса</label>
                    <input type="email" name="email" class="form-control form-control-lg" required placeholder="name@karpaty.com">
                </div>
                
                <div class="mb-4">
                    <label class="form-label fw-bold text-muted small">Пароль</label>
                    <input type="password" name="password" class="form-control form-control-lg">
                </div>
                
                <button type="submit" class="btn btn-green w-100 py-3 rounded-2">Увійти</button>
            </form>
        </div>
    </div>

</body>
</html>