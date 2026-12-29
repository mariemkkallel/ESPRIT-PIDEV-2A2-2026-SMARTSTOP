<?php
 
$currentPage = match($action) { 'community'=>'observation', 'edit','show'=>'users', 'profile_edit'=>'profile', 'station_history'=>'reglages', 'admin_stations'=>'admin_stations', 'admin_abonnements'=>'admin_abonnements', default=>$action };
require_once __DIR__ . '/partials_head.php';
require_once __DIR__ . '/partials_sidebar.php';
?><div class="workspace"><?php require_once __DIR__ . '/partials_header.php'; ?><main class="admin-main"><?= $content ?></main><?php require_once __DIR__ . '/partials_footer.php'; ?></div><?php require_once __DIR__ . '/partials_scripts.php'; ?>