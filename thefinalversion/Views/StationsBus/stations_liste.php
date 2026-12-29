<?php ob_start(); $title=$action==='favoris'?'Favoris':'Stations'; ?>
<section>
<p class="eyebrow">SMARTSTOP · MOBILITÉ INTELLIGENTE</p>
<h1><?= $action==='favoris'?'Vos stations favorites':'Choisissez votre abribus' ?></h1>
<p>Consultez les conditions et la disponibilité de votre station.</p><?php if (!empty($incidentNotice)): ?><div class="panel incident-flash" role="status"><?= e($incidentNotice) ?></div><?php endif; ?>
<div class="map-controls"><button type="button" class="button" id="nearest">Station la plus proche</button><select id="route-from" aria-label="Départ"><option value="">Départ</option><?php foreach($stations as $p): if($p->getLatitude()===null||$p->getLongitude()===null)continue; ?><option value="<?= $p->getId() ?>"><?= e($p->getNom()) ?></option><?php endforeach; ?></select><select id="route-to" aria-label="Destination"><option value="">Destination</option><?php foreach($stations as $p): if($p->getLatitude()===null||$p->getLongitude()===null)continue; ?><option value="<?= $p->getId() ?>"><?= e($p->getNom()) ?></option><?php endforeach; ?></select><button type="button" class="button" id="route-go">Itinéraire routier</button></div><div class="map-controls"><input id="station-search" placeholder="Rechercher une station ou ville" aria-label="Recherche"><select id="station-filter" aria-label="Filtre"><option value="all">Toutes</option><option value="operational">Opérationnelles</option><option value="maintenance">Maintenance</option><option value="fault">En panne</option><option value="cool">Climatisation active</option><option value="heat">Chauffage actif</option></select></div><?php $mapAdmin=false; require __DIR__ . '/stations_carte.php'; ?>
<p id="station-count" class="station-count" role="status"></p>
<div class="station-grid">
<?php foreach($stations as $s): $favori=in_array($s->getId(),$favoriteIds,true); $ouverts=$incidentsOuverts[$s->getId()]??0; ?>
    <article id="station-<?= $s->getId() ?>" class="station-card station-card-front" data-station-card="<?= $s->getId() ?>" data-name="<?= e($s->getNom().' '.$s->getLocalisation()) ?>" data-status="<?= e($s->getStatut()) ?>" data-cool="<?= (int)($s->getCommande()===1) ?>" data-heat="<?= (int)($s->getChauffage()===1) ?>">
        <img class="station-photo" src="https://thumb.wikimedia.org/wikipedia/commons/thumb/0/0e/Seoul_Smart_Shelter_outside.jpg/960px-Seoul_Smart_Shelter_outside.jpg" data-fallback="Views/Utilisateur/assets/shelter.jpg" alt="Abribus moderne, illustration">
        <h2><?= e($s->getNom()) ?></h2>
        <p><?= e($s->getLocalisation()) ?></p>
        <p class="station-weather"><?= $s->isFresh()&&$s->getTemperature()!==null?e($s->getTemperature()).' °C · Humidité '.e($s->getHumidite()).' %':'Météo indisponible' ?></p>
        <div class="station-card-bottom">
            <p class="station-state"><?= e($s->getStatusLabel()) ?></p>
            <?php if($ouverts): ?><p class="station-incidents">⚠ <?= $ouverts ?> incident<?= $ouverts>1?'s':'' ?> en cours</p><?php endif; ?>
            <a class="button" href="index.php?action=station_details&amp;id=<?= $s->getId() ?>">Consulter la station →</a>
            <?php if($current): ?>
            <form method="post" action="index.php?action=favorite_toggle">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= $s->getId() ?>">
                <input type="hidden" name="op" value="<?= $favori?'remove':'add' ?>">
                <input type="hidden" name="retour" value="<?= $action==='favoris'?'favoris':'stations' ?>">
                <button class="button"><?= $favori?'Retirer des favoris':'Ajouter aux favoris' ?></button>
            </form>
            <?php endif; ?>
            <?php if($current && in_array($current->getRole(),['user','driver','admin'],true)): ?>
            <a class="button incident-report-button" href="index.php?action=signaler_incident&amp;id=<?= $s->getId() ?>">⚠ Il y a un incident ici</a>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
</div>
<?php if(!$stations): ?><p class="panel"><?php if($action==='favoris'): ?>Vous n’avez pas encore de station favorite. <a href="index.php?action=stations">Choisir une station</a><?php else: ?>Aucune station enregistrée.<?php endif; ?></p><?php endif; ?>
<?php if($action==='stations'): ?>
<section class="panel incident-bus-panel">
    <h2>Bus en circulation</h2>
    <p>Liste des bus actifs du réseau SmartStop.</p>
    <div class="table-wrap incident-bus-table-wrap">
        <table class="incident-table incident-table-compact"><thead><tr><th>Code bus</th><th>Immatriculation</th><th>Ligne</th><th>Incidents</th><th>Dernier incident</th></tr></thead><tbody>
        <?php $busTypeLabels = ['accident'=>'Accident','panne'=>'Panne','securite'=>'Problème de sécurité','equipement'=>'Équipement','autre'=>'Autre']; $busStatusLabels = ['en_attente'=>'En attente','resolu'=>'Résolu','non_resolu'=>'Non résolu']; ?>
        <?php foreach ($buses as $bus): ?><tr><td><strong><?= e($bus['code_bus']) ?></strong></td><td><?= e($bus['immatriculation'] ?: '—') ?></td><td><?= e($bus['ligne'] ?: '—') ?></td><td><strong><?= (int) ($bus['total_incidents'] ?? 0) ?></strong><?php if (!empty($bus['incidents_en_attente'])): ?><small><?= (int) $bus['incidents_en_attente'] ?> en attente</small><?php endif; ?></td><td><?php if (!empty($bus['dernier_type'])): ?><strong><?= e($busTypeLabels[$bus['dernier_type']] ?? $bus['dernier_type']) ?></strong><small><?= e($bus['dernier_station'] ?? '—') ?> · <?= e(date('d/m/Y H:i', strtotime($bus['dernier_date']))) ?></small><span class="incident-status status-<?= e($bus['dernier_statut']) ?>"><?= e($busStatusLabels[$bus['dernier_statut']] ?? $bus['dernier_statut']) ?></span><?php else: ?>Aucun incident<?php endif; ?></td></tr><?php endforeach; ?>
        <?php if (!$buses): ?><tr><td colspan="5">Aucun bus actif enregistré pour le moment.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
</section>
<?php endif; ?>
</section>
<script src="Views/Utilisateur/assets/stations.js" defer></script>
<?php $content=ob_get_clean(); require __DIR__ . '/../Utilisateur/Commun/layout.php'; ?>
