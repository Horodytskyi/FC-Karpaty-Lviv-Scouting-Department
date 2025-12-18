<?php
session_start();
include_once 'connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: authentication.php");
    exit;
}

$userId = $_SESSION['user_id'];
$stmtRole = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
$stmtRole->bind_param("i", $userId);
$stmtRole->execute();
$roleData = $stmtRole->get_result()->fetch_assoc();

if (!$roleData || $roleData['role'] !== 'admin') {
    die("Помилка доступу: Тільки адміністратор може видаляти звіти.");
}

if (isset($_GET['id'])) {
    $reportId = intval($_GET['id']);

    $conn->begin_transaction();

    try {
        $stmtDelChars = $conn->prepare("DELETE FROM player_characteristics WHERE report_id = ?");
        $stmtDelChars->bind_param("i", $reportId);
        $stmtDelChars->execute();

        $stmtDelRep = $conn->prepare("DELETE FROM scout_reports WHERE report_id = ?");
        $stmtDelRep->bind_param("i", $reportId);
        
        if ($stmtDelRep->execute()) {
            $conn->commit();
            header("Location: reports.php?msg=deleted");
            exit;
        } else {
            throw new Exception("Не вдалося виконати запит.");
        }

    } catch (Exception $e) {
        $conn->rollback();
        die("Помилка видалення: " . $e->getMessage());
    }

} else {
    header("Location: reports.php");
    exit;
}
?>