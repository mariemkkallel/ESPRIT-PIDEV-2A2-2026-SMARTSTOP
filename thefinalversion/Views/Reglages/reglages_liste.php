<?php
ob_start();
$title = 'Réglages';
?>
<h1><?= e($title) ?></h1>
<p>Météo extérieure Open-Meteo selon les coordonnées GPS de chaque station, vérifiée toutes les 5 minutes lors de la consultation. Les commandes thermiques restent simulées.</p>
<?php if ($notice): ?>
    <p class="panel"><?= e($notice) ?></p>
<?php endif; ?>
<?php foreach ($errors as $error): ?>
    <p class="alert"><?= e($error) ?></p>
<?php endforeach; ?>
<section class="panel">
    <h2><?= $selected  &&  $selected->getSeuil() !== null ? 'Modifier un réglage':'Ajouter un réglage' ?></h2>
    <form method="post" action="index.php?action=reglages" class="station-form" data-validate="station">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="op" value="threshold">
        <label>
            Station
            <select name="id" required>
                <option value="">Sélectionner</option>
                <?php foreach  ($stations as $s): ?>
                    <option value="<?= $s->getId() ?>" <?= $selected  &&  $selected->getId() === $s->getId() ? 'selected':'' ?>><?= e($s->getNom()) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Seuil chauffage (°C)
            <input type="number" name="seuil_chauffage" min="5" max="30" step="0.1" required value="<?= e($selected?->getSeuilChauffage() ?? 15) ?>">
        </label>
        <label>
            Seuil climatisation (°C)
            <input type="number" name="seuil" required min="20" max="50" step="0.1" value="<?= e($selected ? $selected->getSeuil() ?? 35:35) ?>">
        </label>
        <button class="button"><?= $selected  &&  $selected->getSeuil() !== null ? 'Modifier':'Enregistrer' ?></button>
    </form>
</section>
<div class="station-grid reglage-grid">
    <?php foreach ($stations as $s): ?>
        <article class="station-card reglage-card">
            <h2><?= e($s->getNom()) ?></h2>
            <p><?= e($s->getLocalisation()) ?></p>
            <?php require __DIR__  .  '/reglages_conditions.php'; ?>
            <form method="post" action="index.php?action=reglages" class="station-form" data-validate="station">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="op" value="status">
                <input type="hidden" name="id" value="<?= $s->getId() ?>">
                <label>
                    État de fonctionnement
                    <select name="statut" required>
                        <?php foreach (['operational' => 'Opérationnelle','maintenance' => 'En maintenance','fault' => 'En panne'] as $k => $v): ?>
                            <option value="<?= e($k) ?>" <?= $s->getStatut() === $k ? 'selected':'' ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="button">Modifier l’état</button>
            </form>
            <div class="station-actions">
                <a href="index.php?action=reglages&amp;id=<?= $s->getId() ?>">Modifier le seuil</a>
                <a href="index.php?action=station_history&amp;id=<?= $s->getId() ?>">Historique</a>
                <?php if ($s->getSeuil() !== null): ?>
                    <form method="post" action="index.php?action=reglages" data-confirm="Supprimer le réglage ?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= $s->getId() ?>">
                        <input type="hidden" name="op" value="remove_threshold">
                        <button class="danger">Supprimer le réglage</button>
                    </form>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php if (!$stations): ?>
    <p>Aucune station. <a href="index.php?action=admin_stations">Ajouter une station</a>.</p>
<?php endif; ?>
<p><a href="index.php?action=reglages">Actualiser</a></p>
<script src="Views/Utilisateur/assets/stations.js" defer>
</script>
<?php
$content = ob_get_clean();
require __DIR__  .  '/../Utilisateur/Commun/layout_admin.php';
?>
