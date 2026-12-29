<?php
ob_start();
$title  =  'Réglages';
$action  =  'reglages';
?>
<div class="heading">
    <div>
        <p class="eyebrow">SMARTSTOP · CONSULTATION</p>
        <h1>Réglages des stations</h1>
        <p>Consultez les seuils thermiques, les mesures météo et l'état des équipements. Les réglages sont modifiables uniquement par l'administrateur.</p>
    </div>
</div>
<div class="station-grid reglage-grid">
    <?php foreach  ($stations as $s): ?>
        <article class="station-card reglage-card">
            <h2><?= e($s->getNom()) ?></h2>
            <p><?= e($s->getLocalisation()) ?></p>
            <?php require __DIR__  .  '/reglages_conditions.php'; ?>
            <p><a href="index.php?action=station_history&amp;id=<?= $s->getId() ?>">Consulter l'historique des mesures →</a></p>
        </article>
    <?php endforeach; ?>
</div>
<?php if (!$stations): ?>
    <p class="panel">Aucune station disponible.</p>
<?php endif; ?>
<script src="Views/Utilisateur/assets/stations.js" defer>
</script>
<?php
$content  =  ob_get_clean();
require __DIR__  .  '/../Utilisateur/Commun/layout_admin.php';
?>
