<?php
$mapCounts=['operational'=>0,'maintenance'=>0,'fault'=>0];
foreach($stations as $st){
    $k=$st->getStatut();
    if(!isset($mapCounts[$k])) continue;
    $mapCounts[$k]++;
}
?>
<section class="panel">
    <h2>SmartStop Map — Carte des stations</h2>
        <div class="map-legend-cards">
        <div class="map-legend-card operational"><svg class="map-stat-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg><strong><?= $mapCounts['operational'] ?></strong><small>Opérationnelles</small></div>
        <div class="map-legend-card maintenance"><svg class="map-stat-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4L15 12l-3-3z"/></svg><strong><?= $mapCounts['maintenance'] ?></strong><small>En maintenance</small></div>
        <div class="map-legend-card fault"><svg class="map-stat-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 21h20L12 3Z"/><path d="M12 9v5m0 3h.01"/></svg><strong><?= $mapCounts['fault'] ?></strong><small>En panne</small></div>
        <div class="map-legend-card total"><svg class="map-stat-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="16" rx="3"/><path d="M4 11h16M8 19v2m8-2v2M8 15h.01M16 15h.01"/></svg><strong><?= count($stations) ?></strong><small>Total des stations</small></div>
    </div>
    <div id="station-map" class="station-map" data-admin="<?= isset($mapAdmin)&&$mapAdmin?'1':'0' ?>" data-back="1"></div>
    <div id="map-points" hidden><?php foreach($stations as $p): if($p->getLatitude()===null||$p->getLongitude()===null)continue; ?><span data-id="<?= $p->getId() ?>" data-lat="<?= e($p->getLatitude()) ?>" data-lon="<?= e($p->getLongitude()) ?>" data-name="<?= e($p->getNom()) ?>" data-status="<?= e($p->getStatut()) ?>" data-label="<?= e($p->getStatusLabel()) ?>" data-temp="<?= e($p->getTemperature()??'—') ?>" data-hum="<?= e($p->getHumidite()??'—') ?>" data-cool="<?= $p->getCommande()===1?'1':'0' ?>" data-heat="<?= $p->getChauffage()===1?'1':'0' ?>"></span><?php endforeach; ?></div>
    <p id="map-message" role="status"></p>
    <p><a href="https://www.google.com/maps/search/?api=1&amp;query=Tunisie" target="_blank" rel="noopener noreferrer">Ouvrir la carte de la Tunisie dans Google Maps</a></p>
    <link rel="stylesheet" href="Views/Utilisateur/assets/map.css?v=10">
    <script defer src="Views/Utilisateur/assets/map-geography.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="Views/Utilisateur/assets/map-detail.js?v=4"></script>
    <script defer src="Views/Utilisateur/assets/map.js?v=10"></script>
</section>