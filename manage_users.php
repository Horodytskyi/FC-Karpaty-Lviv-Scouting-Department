<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit;
}

$message = '';
$messageType = '';

if (isset($_GET['delete_id'])) {
    $deleteId = intval($_GET['delete_id']);
    
    if ($deleteId == $_SESSION['user_id']) {
        $message = "Помилка: Ви не можете видалити власний профіль.";
        $messageType = "danger";
    } else {
        $conn->begin_transaction();
        try {
            $stmtEmail = $conn->prepare("SELECT user_email FROM users WHERE user_id = ?");
            $stmtEmail->bind_param("i", $deleteId);
            $stmtEmail->execute();
            $resultEmail = $stmtEmail->get_result();
            $userToDeleteEmail = $resultEmail->fetch_assoc()['user_email'];
            $stmtEmail->close();
            
            $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $deleteId);
            $stmt->execute();
            $stmt->close();
            
            $stmtScout = $conn->prepare("DELETE FROM scouts WHERE scout_email = ?");
            $stmtScout->bind_param("s", $userToDeleteEmail);
            $stmtScout->execute();
            $stmtScout->close();

            $conn->commit();
            $message = "Користувача успішно видалено.";
            $messageType = "success";

        } catch (Exception $e) {
            $conn->rollback();
            $message = "Помилка видалення: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

$usersQuery = "SELECT user_id, username, user_email, role, is_active FROM users ORDER BY role, username";
$usersResult = $conn->query($usersQuery);
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Керування користувачами | Скаутинг ФК Карпати</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="style.css" rel="stylesheet">
</head>
<body>

<?php include 'menu.php'; ?>

<div class="container-wide">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="section-title mb-0" style="font-size: 2rem;">КЕРУВАННЯ КОРИСТУВАЧАМИ</h1>
        <a href="add_user.php" class="btn btn-success fw-bold px-4 shadow-sm">
            <i class="bi bi-person-plus-fill me-2"></i> Додати користувача
        </a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show shadow-sm" role="alert">
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="content-box">
        <div class="box-header bg-dark text-white">
            <h5 class="mb-0 fw-bold">Список користувачів системи</h5>
        </div>
        <div class="table-responsive">
            <table class="table-clean">
                <thead>
                    <tr>
                        <th class="ps-4">Ім'я користувача</th>
                        <th>Email</th>
                        <th>Роль</th>
                        <th>Статус</th>
                        <th class="text-center pe-4">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($usersResult && $usersResult->num_rows > 0): ?>
                        <?php while($user = $usersResult->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-dark"><?php echo htmlspecialchars($user['username']); ?></td>
                                <td class="text-muted"><?php echo htmlspecialchars($user['user_email']); ?></td>
                                <td>
                                    <?php 
                                        $roleStr = $user['role'];
                                        $badgeClass = 'bg-secondary';
                                        
                                        if($roleStr == 'admin') {
                                            $badgeClass = 'bg-dark';
                                        } elseif($roleStr == 'manager') {
                                            $badgeClass = 'bg-primary';
                                        } elseif($roleStr == 'head_coach') {
                                            $badgeClass = 'bg-info text-dark';
                                        }
                                    ?>
                                    <span class="badge <?php echo $badgeClass; ?> fw-normal text-uppercase px-2 shadow-sm">
                                        <?php echo htmlspecialchars($roleStr); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['is_active']): ?>
                                        <span class="text-success small fw-bold"><i class="bi bi-circle-fill me-1"></i> Активний</span>
                                    <?php else: ?>
                                        <span class="text-danger small fw-bold"><i class="bi bi-x-circle-fill me-1"></i> Неактивний</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center pe-4">
                                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                        <a href="manage_users.php?delete_id=<?php echo $user['user_id']; ?>" 
                                           class="btn btn-sm btn-outline-danger px-3"
                                           onclick="return confirm('Ви впевнені, що хочете видалити користувача <?php echo htmlspecialchars($user['username']); ?>?');"
                                           title="Видалити користувача">
                                            Видалити
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small fst-italic">Це Ви</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">Користувачів у системі не знайдено.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-light text-muted small py-3 px-4 border-top">
            <i class="bi bi-info-circle me-1"></i> Увага: Видалення користувача є незворотнім і може вплинути на цілісність пов'язаних даних (звіти, завдання).
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>