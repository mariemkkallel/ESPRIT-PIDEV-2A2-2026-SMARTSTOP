<?php
$same = true;
$cmd = $s->getCommande();
$icons  =  [
    'temp' => '<path d="M10 14V5a2 2 0 0 1 4 0v9a4 4 0 1 1-4 0Z"/>',
    'water'  =>  '<path d="M12 3C9 8 5 11 5 15a7 7 0 0 0 14 0c0-4-4-7-7-12Z"/>',
    'fan'  =>  '<circle cx="12" cy="12" r="2"/><path d="M12 10C4 10 5 2 10 4s3 6 2 6m2 2c0-8 8-7 6-2s-6 3-6 2m-2 2c8 0 7 8 2 6s-3-6-2-6m-2-2c0 8-8 7-6 2s6-3 6-2"/>',
    'shield'  =>  '<path d="M12 3l8 3v6c0 5-8 9-8 9s-8-4-8-9V6Z"/><path d="m8 12 3 3 5-6"/>'
];
$icon = static fn($key) => '<svg aria-hidden="true" width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $icons[$key] . '</svg>';
?>
<div class="conditions-panel">
    <div class="conditions-info">
        <small>Source : <a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer">Open-Meteo</a> · <?= e($s->getLocalisation()) ?> · <?= $s->getLatitude() === null || $s->getLongitude() === null ? 'Position GPS à renseigner':($s->getReference() === null ? 'Météo indisponible':($s->isFresh() ? 'Météo du ' . e(date('d/m H:i',strtotime($s->getReference()))):'Dernière météo disponible (ancienne) · ' . e(date('d/m H:i',strtotime($s->getReference()))))) ?></small>
    </div>
    <div class="conditions-clock">
        <span data-tunis-date><?= e(date('d/m/Y')) ?></span>
        <strong data-tunis-clock><?= e(date('H:i')) ?></strong>
        <small>Heure locale tunisienne</small>
    </div>
    <div class="conditions-grid">
        <div class="condition-tile">
            <span class="weather-icon heat">♨</span>
            <small>Réchauffement automatique</small>
            <strong><?= $s->getChauffage() === null ? 'Indéterminé':($s->getChauffage() ? 'Activé':'Désactivé') ?></strong>
            <small>Seuil : <?= e($s->getSeuilChauffage() ?? '—') ?> °C</small>
        </div>
        <div class="condition-tile">
            <span class="weather-icon <?= $cmd === 1 ? 'good':'muted' ?>"><?= $icon('fan') ?></span>
            <small>Commande climatisation</small>
            <strong class="<?= $cmd === 1 ? 'good':'muted' ?>"><?= $cmd === null ? 'Indéterminée':($cmd === 1 ? 'Activée':'Désactivée') ?></strong>
            <small>Mode automatique</small>
        </div>
        <div class="condition-tile">
            <span class="weather-icon heat"><?= $icon('temp') ?></span>
            <small>Température extérieure</small>
            <strong class="measure-value"><?= $s->getTemperature() !== null ? e($s->getTemperature()) . '°C':'—' ?></strong>
        </div>
        <div class="condition-tile">
            <span class="weather-icon water"><?= $icon('water') ?></span>
            <small>Humidité extérieure</small>
            <strong class="measure-value"><?= $s->getHumidite() !== null ? e($s->getHumidite()) . '%':'—' ?></strong>
        </div>
        <div class="condition-tile condition-status">
            <span class="weather-icon <?= $s->getStatut() === 'operational' ? 'good':($s->getStatut() === 'fault' ? 'bad':'muted') ?>"><?= $icon('shield') ?></span>
            <small>État de la station</small>
            <strong class="<?= $s->getStatut() === 'operational' ? 'good':($s->getStatut() === 'fault' ? 'bad':'muted') ?>"><?= e($s->getStatusLabel()) ?></strong>
            <small>État déclaré par l’administrateur</small>
        </div>
    </div>
    <div class="conditions-info">
        <h3>Informations complémentaires</h3>
        <div>
            <span>Seuil de refroidissement</span>
            <strong><?= $s->getSeuil() === null ? 'Non configuré':e($s->getSeuil()) . '°C' ?></strong>
        </div>
        <div>
            <span>Dernière mise à jour</span>
            <strong><?= e($s->getDateMesure() ?? '—') ?></strong>
        </div>
        <div>
            <span>Indicateur thermique (simplifié)</span>
            <strong><?= $s->getTemperature() === null ? '—':($s->getTemperature() < 15 ? 'Froid':($s->getTemperature() <= 30 ? 'Tempéré':($s->getTemperature() <= 35 ? 'Chaud':($s->getTemperature() <= 40 ? 'Très chaud':'Chaleur intense')))) ?></strong>
        </div>
        <small>Conditions météo extérieures, commandes logicielles. <?= $s->getStatut() !== 'operational' ? 'Équipements indisponibles : station non opérationnelle.':($s->getSeuil() === null ? 'Aucun réglage configuré.':($s->getChauffage() === 1 ? 'Température sous le seuil de chauffage.':($cmd === 1 ? 'Température au-dessus du seuil de climatisation.':'Aucun équipement requis ou mesure indisponible.'))) ?></small>
    </div>
</div>
