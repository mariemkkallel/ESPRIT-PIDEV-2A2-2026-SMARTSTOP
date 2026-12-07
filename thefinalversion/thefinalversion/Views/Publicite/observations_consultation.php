<?php
ob_start();
$title = 'Observation';
$activeCampaign = $oc->m->active();
$visibleAds = $oc->m->ads();
$activeEvents = array_values(array_filter($oc->m->events(), static fn($event) => (int)($event['actif'] ?? 0) === 1));
?>
<div class="heading"><div><p class="eyebrow">SMARTSTOP · OBSERVATION</p><h1>Observation</h1><p>Consultation des événements promotionnels et des publications actives.</p></div></div>
<section class="panel"><h2>Campagne active</h2>
<?php if ($activeCampaign): ?><div class="obs-campaign"><strong><?= e($activeCampaign['titre']) ?></strong><b>−<?= e($activeCampaign['reduction']) ?> %</b></div><p>Thème : <?= e($activeCampaign['theme']) ?> · Période : <?= e($activeCampaign['debut']) ?> au <?= e($activeCampaign['fin']) ?></p>
<?php else: ?><p>Aucune campagne promotionnelle n'est active actuellement.</p><?php endif; ?></section>
<section class="panel"><h2>Événements promotionnels</h2><div class="table-wrap"><table><thead><tr><th>Événement</th><th>Période</th><th>Réduction</th><th>Thème</th></tr></thead><tbody>
<?php foreach ($activeEvents as $event): ?><tr><td><?= e($event['titre']) ?></td><td><?= e($event['debut']) ?> → <?= e($event['fin']) ?></td><td><?= (int)$event['reduction'] ?> %</td><td><?= e($event['theme']) ?></td></tr><?php endforeach; ?>
<?php if (!$activeEvents): ?><tr><td colspan="4">Aucun événement actif.</td></tr><?php endif; ?></tbody></table></div></section>
<section class="panel"><h2>Publications actives</h2><div class="table-wrap"><table><thead><tr><th>Marque</th><th>Publication</th><th>Lien</th></tr></thead><tbody>
<?php foreach ($visibleAds as $ad): ?><tr><td><?= e($ad['marque']) ?></td><td><?= e($ad['texte']) ?></td><td><a href="<?= e($ad['lien']) ?>" target="_blank" rel="noopener noreferrer">Consulter</a></td></tr><?php endforeach; ?>
<?php if (!$visibleAds): ?><tr><td colspan="3">Aucune publication active.</td></tr><?php endif; ?></tbody></table></div></section>
<?php $content = ob_get_clean(); require __DIR__ . '/../Utilisateur/Commun/layout_admin.php'; ?>
