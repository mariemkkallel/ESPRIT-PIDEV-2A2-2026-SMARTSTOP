<?php
$typeNames = [
    'livraison' => 'Livraison',
    'touristique' => 'Touristique',
    'prioritaire' => 'Prioritaire',
];
$priorityNames = [
    'femme_enceinte' => 'Femme enceinte',
    'handicap' => 'Personne en situation de handicap',
    'personne_agee' => 'Personne âgée',
];
$statusNames = [
    'confirmed' => 'En attente du chauffeur',
    'completed' => 'Réservation effectuée',
    'not_completed' => 'Réservation non effectuée',
    'cancelled' => 'Annulée',
];
$statusClasses = [
    'confirmed' => 'pending',
    'completed' => 'complete',
    'not_completed' => 'incomplete',
    'cancelled' => 'cancelled',
];
?>
<div class="heading">
    <div>
        <p class="eyebrow">SMARTSTOP · ADMINISTRATION</p>
        <h1>Tableau de bord</h1>
        <p><a class="button" href="index.php?action=ss_stats">Fréquentation et satisfaction</a></p>
        <p>Bienvenue, <?= e($current->getUsername()) ?>.</p>
    </div>
    <a class="button" href="index.php?action=create">＋ Ajouter un utilisateur</a>
</div>


<section class="panel admin-reservations-snapshot" id="reservations-speciales-dashboard">
    <div class="reservation-list-heading">
        <div>
            <p class="eyebrow">SUIVI DES COMMANDES</p>
            <h2>Réservation spéciale</h2>
            <p>Livraisons, demandes touristiques et assistance prioritaire. Le résultat est mis à jour par le chauffeur.</p>
        </div>
        <a class="button" href="index.php?action=reservations_speciales">Voir toutes les réservations →</a>
    </div>

    <?php if ($reservationError !== ''): ?>
        <div class="alert reservation-setup-alert" role="alert">
            <strong>Affichage des réservations indisponible.</strong>
            <p><?= e($reservationError) ?></p>
            <p>Fichier à importer : <code>smartstop.sql</code></p>
        </div>
    <?php else: ?>
        <div class="stats reservation-stats">
            <article class="stat"><div><strong><?= (int) $reservationStats['total'] ?></strong><small>Total des commandes</small></div></article>
            <article class="stat"><div><strong><?= (int) $reservationStats['en_attente'] ?></strong><small>En attente du chauffeur</small></div></article>
            <article class="stat"><div><strong><?= (int) $reservationStats['effectuees'] ?></strong><small>Effectuées</small></div></article>
            <article class="stat"><div><strong><?= (int) $reservationStats['non_effectuees'] ?></strong><small>Non effectuées</small></div></article>
        </div>

        <div class="table-wrap">
            <table class="reservation-table dashboard-reservation-table">
                <thead>
                    <tr>
                        <th>Nom d'utilisateur</th>
                        <th>Adresse email</th>
                        <th>Type</th>
                        <th>Détails</th>
                        <th>Montant</th>
                        <th>Date de réservation</th>
                        <th>Résultat du chauffeur</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recentSpecialReservations as $reservation): ?>
                    <?php
                    $type = (string) ($reservation['type_assistance'] ?? '');
                    $status = (string) ($reservation['statut'] ?? 'confirmed');
                    if ($type === 'livraison') {
                        $details = 'De ' . ($reservation['station_depart_nom'] ?: 'Station inconnue')
                            . ' vers ' . ($reservation['station_arrivee_nom'] ?: 'Station inconnue')
                            . ' · ' . number_format((int) ($reservation['poids_grammes'] ?? 0), 0, ',', ' ') . ' g';
                    } elseif ($type === 'touristique') {
                        $names = $reservation['stations_touristiques_noms'] ?? [];
                        $details = (int) ($reservation['nombre_membres'] ?? 1) . ' membre(s) · '
                            . ($names ? implode(', ', $names) : 'Stations non précisées');
                    } elseif ($type === 'prioritaire') {
                        $details = ($priorityNames[$reservation['categorie_priorite'] ?? ''] ?? 'Priorité')
                            . ' · ' . ($reservation['station_depart_nom'] ?: 'Station inconnue')
                            . ' → ' . ($reservation['station_arrivee_nom'] ?: 'Station inconnue');
                    } else {
                        $details = '—';
                    }
                    ?>
                    <tr>
                        <td><strong><?= e($reservation['username'] ?? '') ?></strong></td>
                        <td><?= e($reservation['email'] ?? '') ?></td>
                        <td><span class="reservation-type type-<?= e($type) ?>"><?= e($typeNames[$type] ?? $type) ?></span></td>
                        <td class="reservation-detail-cell"><?= e($details) ?></td>
                        <td><?= e(number_format((float) ($reservation['montant'] ?? 0), 3, ',', ' ')) ?> DT</td>
                        <td><?= e(date('d/m/Y H:i', strtotime((string) ($reservation['created_at'] ?? 'now')))) ?></td>
                        <td><span class="reservation-status status-<?= e($statusClasses[$status] ?? 'pending') ?>"><?= e($statusNames[$status] ?? $status) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recentSpecialReservations): ?>
                    <tr><td colspan="7" class="reservation-empty">Aucune réservation spéciale enregistrée pour le moment.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ((int) $reservationStats['total'] > count($recentSpecialReservations)): ?>
            <p class="reservation-more-link"><a href="index.php?action=reservations_speciales">Afficher les <?= (int) $reservationStats['total'] ?> réservations →</a></p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="panel incident-dashboard-panel" id="incidents-dashboard">
    <div class="incident-section-heading">
        <div>
            <p class="eyebrow">ALERTES DES STATIONS</p>
            <h2>Gestion des incidents</h2>
            <p>Consultez les signalements et leur état en lecture seule. Seul l’agent de sécurité peut choisir « Résolu » ou « Non résolu ».</p>
        </div>
        <a class="button" href="index.php?action=incidents">Voir tous les incidents →</a>
    </div>
    <?php if (!empty($incidentError)): ?>
        <div class="alert" role="alert"><?= e($incidentError) ?></div>
    <?php else: ?>
        <div class="stats incident-stats">
            <article class="stat"><div><strong><?= (int) $incidentStats['total'] ?></strong><small>Total incidents</small></div></article>
            <article class="stat"><div><strong><?= (int) $incidentStats['en_attente'] ?></strong><small>En attente</small></div></article>
            <article class="stat"><div><strong><?= (int) $incidentStats['resolus'] ?></strong><small>Résolus</small></div></article>
            <article class="stat"><div><strong><?= (int) $incidentStats['non_resolus'] ?></strong><small>Non résolus</small></div></article>
        </div>
        <div class="table-wrap">
            <table class="incident-table">
                <thead><tr><th>Station / lieu</th><th>Problème</th><th>Déclaré par</th><th>Date et heure</th><th>État (lecture seule)</th></tr></thead>
                <tbody>
                <?php foreach ($recentIncidents as $incident): ?>
                    <tr>
                        <td><strong><?= e($incident['station_nom']) ?></strong><small><?= e($incident['lieu']) ?></small></td>
                        <td><?= e(match($incident['type_incident']) {'accident'=>'Accident','panne'=>'Panne','securite'=>'Sécurité','equipement'=>'Équipement',default=>'Autre'}) ?><small><?= e($incident['description']) ?></small></td>
                        <td><?= e($incident['declarant_nom']) ?><small><?= e($incident['declarant_email']) ?></small></td>
                        <td><?= e(date('d/m/Y H:i', strtotime($incident['created_at']))) ?></td>
                        <td><span class="incident-status status-<?= e($incident['statut']) ?>"><?= e(match($incident['statut']) {'resolu'=>'Résolu','non_resolu'=>'Non résolu',default=>'En attente'}) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recentIncidents): ?><tr><td colspan="5">Aucun incident signalé pour le moment.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <p>Nombre total de comptes</p>
    <div class="admin-summary"><?= array_sum($counts) ?></div>
</section>
<section class="stats">
    <?php foreach ($counts as $key => $count): ?>
        <article class="stat <?= e($key) ?>"><span class="stat-icon">◉</span><div><strong><?= $count ?></strong><small><?= e($roles[$key]) ?></small></div></article>
    <?php endforeach; ?>
</section>
<div class="admin-grid">
    <section class="panel">
        <h2>Répartition des rôles</h2>
        <?php foreach ($counts as $key => $count): ?>
            <div class="metric"><span><?= e($roles[$key]) ?></span><progress max="<?= max(1, array_sum($counts)) ?>" value="<?= $count ?>"></progress><b><?= $count ?></b></div>
        <?php endforeach; ?>
    </section>
    <section class="panel">
        <h2>Derniers comptes créés</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Utilisateur</th><th>Rôle</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $u): ?>
                    <tr><td><a href="index.php?action=show&amp;id=<?= $u->getId() ?>"><?= e($u->getUsername()) ?></a></td><td><span class="pill <?= e($u->getRole()) ?>"><?= e($roles[$u->getRole()]) ?></span></td></tr>
                <?php endforeach; ?>
                <?php if (!$recent): ?><tr><td colspan="2">Aucun compte.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <p><a href="index.php?action=users">Voir tous les utilisateurs →</a></p>
    </section>
</div>

<section class="panel">
    <h2>Stations et confort thermique</h2>
    <?php
    $metrics = [
        'Total' => count($stations),
        'Opérationnelles' => count(array_filter($stations, fn($s) => $s->getStatut() === 'operational')),
        'En panne' => count(array_filter($stations, fn($s) => $s->getStatut() === 'fault')),
        'Maintenance' => count(array_filter($stations, fn($s) => $s->getStatut() === 'maintenance')),
        'Climatisations actives' => count(array_filter($stations, fn($s) => $s->getCommande() === 1)),
        'Chauffages actifs' => count(array_filter($stations, fn($s) => $s->getChauffage() === 1)),
    ];
    $temps = array_filter(array_map(fn($s) => $s->getTemperature(), $stations), fn($t) => $t !== null);
    ?>
    <div class="stats">
        <?php foreach ($metrics as $label => $value): ?>
            <article class="stat"><div><strong><?= $value ?></strong><small><?= e($label) ?></small></div></article>
        <?php endforeach; ?>
    </div>
    <p>Température moyenne simulée : <?= $temps ? e(round(array_sum($temps) / count($temps), 1)) . ' °C' : '—' ?></p>
    <?php foreach (array_slice($metrics, 1, 3, true) as $label => $value): ?>
        <div class="metric"><span><?= e($label) ?></span><progress max="<?= max(1, count($stations)) ?>" value="<?= $value ?>"></progress><b><?= $value ?></b></div>
    <?php endforeach; ?>
</section>
<?php $mapAdmin = false; require __DIR__ . '/../StationsBus/stations_carte_admin.php'; ?>
