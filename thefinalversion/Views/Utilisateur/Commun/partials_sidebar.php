<?php
$role = $current->getRole();
$isDriver = $role === 'driver';
$isSecurity = $role === 'security';
$isUser = $role === 'user';
if ($isDriver) {
    $menu = [
        'dashboard' => '▦　Tableau de bord',
        'incidents' => '⚠　Incidents (lecture seule)',
        'reservations_speciales' => '▣　Réservations spéciales',
    ];
} elseif ($isSecurity) {
    $menu = [
        'dashboard' => '▦　Tableau de bord',
        'incidents' => '⚠　Gestion des incidents',
    ];
} elseif ($isUser) {
     
     
    $menu = [
        'stations' => '▣　Stations',
        'reglages' => '≋　Réglages (lecture seule)',
        'trajets' => '↔　Trajets (lecture seule)',
        'observation' => '◉　Observation (lecture seule)',
        'abonnements' => '▣　Abonnements',
        'profile' => '⚙　Mon profil',
    ];
} else {
    $menu = [
        'admin' => '▦　Tableau de bord',
        'reservations_speciales' => '▣　Réservation spéciale',
        'incidents' => '⚠　Gestion des incidents',
        'interventions' => '↗　Suivi des interventions',
        'users' => '♙　Utilisateurs',
        'create' => '＋　Ajouter un compte',
        'create_admin' => '＋　Créer un administrateur',
        'admin_stations' => '▣　Stations',
        'reglages' => '≋　Réglages',
        'trajets' => '↔　Trajets',
        'observation' => '◉　Observation',
        'admin_abonnements' => '▣　Abonnements',
        'controle_acces' => '▣　Contrôle QR',
        'profile' => '⚙　Mon profil',
    ];
}
$menu['incident_notifications'] = '🔔　Notifications';
if ($role === 'admin') $menu['ss_stats'] = '📊　Fréquentation et satisfaction';
if ($role === 'admin') $menu['incident_partenaires'] = '▣　Partenaires conventionnés';
$spaceLabel = $isDriver ? 'ESPACE CHAUFFEUR' : ($isSecurity ? 'ESPACE AGENT DE SÉCURITÉ' : ($isUser ? 'MENU UTILISATEUR' : 'BACK OFFICE'));
$homeAction = ($isDriver || $isSecurity) ? 'dashboard' : ($isUser ? 'home' : 'admin');
?>
<aside class="sidebar" id="admin-sidebar">
    <a class="brand" href="index.php?action=<?= e($homeAction) ?>"><img class="brand-logo" src="Views/Utilisateur/assets/smartstop-logo-mark.png" alt="Logo SmartStop"><span>SmartStop</span></a>
    <small><?= e($spaceLabel) ?></small>
    <nav aria-label="Navigation SmartStop">
        <?php foreach ($menu as $key => $label): ?>
            <a class="<?= $currentPage === $key ? 'active' : '' ?>" <?= $currentPage === $key ? 'aria-current="page"' : '' ?> href="index.php?action=<?= e($key) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
        <a href="index.php?action=home">↗　Front Office</a>
        <?php require __DIR__ . '/logout_form.php'; ?>
    </nav>
    <div class="sidebar-bottom">Smart city · Tunis</div>
</aside>
