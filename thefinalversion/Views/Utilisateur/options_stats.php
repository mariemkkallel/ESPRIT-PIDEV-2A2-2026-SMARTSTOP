<?php
$labels=[1=>'Insatisfait',2=>'Moyen',3=>'Satisfait',4=>'Très satisfait'];
$total=array_sum($stats['ratings']);
$satisfied=(int)($stats['ratings'][3]??0)+(int)($stats['ratings'][4]??0);
$max=max(array_merge([1],array_map('intval',array_values($stats['days']))));
?>
<section class="panel ss-stats">
    <h1>Fréquentation et satisfaction</h1>
    <p><a class="button" href="index.php?action=ss_stats">Actualiser</a></p>
    <div class="ss-metrics">
        <article><span>Utilisateurs connectés actifs</span><strong><?= (int)$stats['active']['members'] ?></strong><small>Activité dans les 5 dernières minutes</small></article>
        <article><span>Sessions anonymes actives</span><strong><?= (int)$stats['active']['guests'] ?></strong></article>
        <article><span>Sessions ayant consulté aujourd'hui</span><strong><?= (int)$stats['visits'] ?></strong><small>Une session ne représente pas forcément une personne unique.</small></article>
        <article><span>Sessions sur 7 jours</span><strong><?= (int)$stats['week'] ?></strong></article>
        <article><span>Sessions sur 30 jours</span><strong><?= (int)$stats['month'] ?></strong></article>
        <article><span>Taux de satisfaction</span><strong><?= $total?round(100*$satisfied/$total).'%':'—' ?></strong><small><?= $total ?> avis</small></article>
    </div>
    <h2>Fréquentation des 7 derniers jours</h2>
    <div class="ss-bars">
        <?php for ($i=6;$i>=0;$i--): $day=date('Y-m-d',strtotime("-$i days")); $n=(int)($stats['days'][$day]??0); ?>
        <div><span><?= e(date('d/m',strtotime($day))) ?></span><meter min="0" max="<?= $max ?>" value="<?= $n ?>"></meter><strong><?= $n ?></strong></div>
        <?php endfor ?>
    </div>
    <h2>Répartition des avis</h2>
    <div class="ss-metrics"><?php foreach ($labels as $n=>$label): ?><article><span><?= e($label) ?></span><strong><?= (int)($stats['ratings'][$n]??0) ?></strong></article><?php endforeach ?></div>
    <h2>Derniers avis</h2>
    <div class="ss-table-wrap"><table><thead><tr><th>Utilisateur</th><th>Avis</th><th>Commentaire</th><th>Date</th></tr></thead><tbody>
    <?php foreach ($stats['reviews'] as $row): ?><tr><td><?= e($row['username']) ?></td><td data-ss-translate><?= e($labels[(int)$row['note']]??'—') ?></td><td><?= e($row['commentaire']) ?></td><td><?= e($row['created_at']) ?></td></tr><?php endforeach ?>
    </tbody></table></div>
    <?php if (!$stats['reviews']): ?><p>Aucun avis pour le moment.</p><?php endif ?>
</section>
