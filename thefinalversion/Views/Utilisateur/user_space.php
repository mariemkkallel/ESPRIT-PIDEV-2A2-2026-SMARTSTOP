<?php
if (!isset($current) || !in_array($current->getRole(), ['driver', 'security'], true)) {
    http_response_code(403);
    exit('Accès au tableau de bord interdit pour ce rôle.');
}
ob_start();
$title = 'Tableau de bord';
$action = 'dashboard';
?>
<div class="heading">
    <div>
        <p class="eyebrow">ESPACE <?= e(strtoupper($roles[$current->getRole()])) ?></p>
        <h1>Bonjour, <?= e($current->getUsername()) ?>.</h1>
        <p>Bienvenue dans votre espace personnel SmartStop.</p>
    </div>
    <a class="button" href="index.php?action=profile">Mon profil →</a>
</div>
<?php if ($current->getRole() === 'driver'): ?>
    <section class="panel"><h2>Espace chauffeur</h2><p>Consultez les incidents en lecture seule et mettez à jour le résultat des réservations spéciales.</p><p><a class="button" href="index.php?action=incidents">Consulter les incidents →</a> <a class="button" href="index.php?action=reservations_speciales">Suivre les réservations →</a></p></section>
<?php elseif ($current->getRole() === 'security'): ?>
    <section class="panel"><h2>Espace agent de sécurité</h2><p>Votre espace est consacré à la gestion des incidents. Vous pouvez indiquer si un incident est résolu ou non résolu.</p><a class="button" href="index.php?action=incidents">Accéder à la gestion des incidents →</a></section>
<?php endif; ?>
<section class="panel"><h2>Mes informations</h2><dl><dt>Identifiant</dt><dd><?= $current->getId() ?></dd><dt>Nom</dt><dd><?= e($current->getUsername()) ?></dd><dt>Email</dt><dd><?= e($current->getEmail()) ?></dd><dt>Téléphone</dt><dd><?= e($current->getPhone()) ?></dd><dt>Rôle</dt><dd><span class="pill <?= e($current->getRole()) ?>"><?= e($roles[$current->getRole()]) ?></span></dd><dt>Inscrit depuis</dt><dd><?= e($current->getCreatedAt()) ?></dd></dl></section>
<?php $content=ob_get_clean(); require __DIR__ . '/Commun/layout_admin.php'; ?>
