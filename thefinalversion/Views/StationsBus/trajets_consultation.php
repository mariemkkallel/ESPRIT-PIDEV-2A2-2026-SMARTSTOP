<?php ob_start(); $title = 'Trajets'; $action = 'trajets'; ?>
<div class="heading"><div><p class="eyebrow">SMARTSTOP · CONSULTATION</p><h1>Trajets</h1><p>Consultez les liaisons enregistrées. Leur création et leur modification restent réservées à l'administrateur.</p></div></div>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Départ</th><th>Destination</th></tr></thead><tbody>
<?php foreach ($trajets as $t): ?><tr><td><?= e($t['nom_depart']) ?></td><td><?= e($t['nom_destination']) ?></td></tr><?php endforeach; ?>
<?php if (!$trajets): ?><tr><td colspan="2">Aucun trajet enregistré.</td></tr><?php endif; ?></tbody></table></div></section>
<?php $content = ob_get_clean(); require __DIR__ . '/../Utilisateur/Commun/layout_admin.php'; ?>
