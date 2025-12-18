<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once 'connection.php';

$badge_count = 0;
if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') == 'scout') {
}
?>

<nav class="navbar navbar-expand-lg navbar-karpaty fixed-top">
  <div class="container-wide d-flex align-items-center justify-content-between h-100">
    
    <a class="navbar-brand" href="index.php">
        <img src="club_logo/Karpaty.png" alt="FCK"> 
        <span>СКАУТИНГОВИЙ ВІДДІЛ</span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainMenu">
        <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
    </button>

    <div class="collapse navbar-collapse h-100" id="mainMenu">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 h-100">
        <li class="nav-item h-100 d-flex align-items-center"><a class="nav-link" href="players.php">Гравці</a></li>
        <li class="nav-item h-100 d-flex align-items-center"><a class="nav-link" href="compare_players.php">Порівняння</a></li>
        <li class="nav-item h-100 d-flex align-items-center"><a class="nav-link" href="reports.php">Звіти</a></li>
        <li class="nav-item h-100 d-flex align-items-center"><a class="nav-link" href="videomaterials.php">Відеоматеріали</a></li>
        
        <li class="nav-item h-100 d-flex align-items-center position-relative">
            <a class="nav-link" href="requests.php">
                Завдання
                <?php if ($badge_count > 0): ?>
                    <span style="position: absolute; top: 15px; right: 5px; width: 8px; height: 8px; background: red; border-radius: 50%;"></span>
                <?php endif; ?>
            </a>
        </li>

        <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
            <li class="nav-item h-100 d-flex align-items-center dropdown">
                <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Адмін-панель</a>
                <ul class="dropdown-menu shadow border-0" style="border-radius: 0; margin-top: 0;">
                    <li><a class="dropdown-item" href="manage_users.php">Користувачі</a></li>
                    <li><a class="dropdown-item" href="add_user.php">Додати користувача</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="update_data.php">Оновити дані гравців</a></li>
                </ul>
            </li>
        <?php endif; ?>
      </ul>

      <div class="user-panel">
          <?php if(isset($_SESSION['username'])): ?>
            <span class="me-3 text-uppercase fw-bold d-none d-xl-block">
                <?php echo htmlspecialchars($_SESSION['username']); ?>
            </span>
          <?php endif; ?>
          <a href="exit.php" class="btn-exit">Вийти</a>
      </div>

    </div>
  </div>
</nav>