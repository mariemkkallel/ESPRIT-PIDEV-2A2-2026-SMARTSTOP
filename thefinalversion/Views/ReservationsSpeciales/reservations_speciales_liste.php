<?php
ob_start();
$title = 'Réservations spéciales';
$typeLabels = [
    'livraison' => 'Livraison',
    'touristique' => 'Touristique',
    'prioritaire' => 'Prioritaire',
];
$priorityLabels = [
    'femme_enceinte' => 'Femme enceinte',
    'handicap' => 'Personne en situation de handicap',
    'personne_agee' => 'Personne âgée',
];
$statusLabels = [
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
        <p class="eyebrow">SMARTSTOP · SUIVI DES COMMANDES</p>
        <h1>Réservation spéciale</h1>
        <p><?php if ($canUpdateReservations): ?>Consultez les commandes et indiquez si chaque réservation a été effectuée.<?php elseif ($current->getRole() === 'user'): ?>Consultez uniquement vos propres réservations et le résultat communiqué par les chauffeurs.<?php else: ?>Consultez toutes les demandes d’assistance et le résultat communiqué par les chauffeurs.<?php endif; ?></p>
    </div>
</div>
<?php if ($reservationNotice): ?><p class="panel reservation-notice" role="status"><?= e($reservationNotice) ?></p><?php endif; ?>
<?php if (!empty($reservationError)): ?>
    <div class="alert reservation-setup-alert" role="alert">
        <strong>Réservations non disponibles.</strong>
        <p><?= e($reservationError) ?></p>
        <p>Importez le fichier <code>smartstop.sql</code> dans la base <code>smartstop</code>.</p>
    </div>
<?php endif; ?>
<?php foreach ($errors as $error): ?><p class="alert"><?= e($error) ?></p><?php endforeach; ?>
<div class="stats reservation-stats">
    <article class="stat"><div><strong><?= (int) $reservationStats['total'] ?></strong><small>Total des réservations</small></div></article>
    <article class="stat"><div><strong><?= (int) $reservationStats['en_attente'] ?></strong><small>En attente</small></div></article>
    <article class="stat"><div><strong><?= (int) $reservationStats['effectuees'] ?></strong><small>Effectuées</small></div></article>
    <article class="stat"><div><strong><?= (int) $reservationStats['non_effectuees'] ?></strong><small>Non effectuées</small></div></article>
</div>
<section class="panel reservation-list-panel">
    <div class="reservation-list-heading"><div><h2>Liste des réservations</h2><p>Les nouvelles demandes apparaissent avec le statut « En attente du chauffeur ».</p></div><span class="reservation-count"><?= count($reservations) ?> demande(s)</span></div>
    <div class="table-wrap">
        <table class="reservation-table">
            <thead><tr>
                <th>Utilisateur</th><th>Type de réservation</th><th>Détails de la commande</th><th>Montant</th><th>Date</th><th>Résultat</th>
                <?php if ($canUpdateReservations): ?><th>Action du chauffeur</th><?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($reservations as $reservation): ?>
                <?php
                    $type = (string) $reservation['type_assistance'];
                    $status = (string) $reservation['statut'];
                    $details = '—';
                    if ($type === 'livraison') {
                        $weight = (int) ($reservation['poids_grammes'] ?? 0);
                        $details = 'De ' . ($reservation['station_depart_nom'] ?: 'Station inconnue') . ' vers ' . ($reservation['station_arrivee_nom'] ?: 'Station inconnue') . ' · ' . number_format($weight, 0, ',', ' ') . ' g';
                    } elseif ($type === 'prioritaire') {
                        $details = ($priorityLabels[$reservation['categorie_priorite'] ?? ''] ?? 'Priorité') . ' · ' . ($reservation['station_depart_nom'] ?: 'Station inconnue') . ' → ' . ($reservation['station_arrivee_nom'] ?: 'Station inconnue');
                    } elseif ($type === 'touristique') {
                        $names = $reservation['stations_touristiques_noms'] ?? [];
                        $details = (int) ($reservation['nombre_membres'] ?? 1) . ' membre(s) · ' . ($names ? implode(', ', $names) : 'Stations non précisées');
                    }
                ?>
                <tr>
                    <td><strong><?= e($reservation['username']) ?></strong><small class="reservation-email"><?= e($reservation['email']) ?></small></td>
                    <td><span class="reservation-type type-<?= e($type) ?>"><?= e($typeLabels[$type] ?? $type) ?></span><?php if ($type === 'prioritaire'): ?><small class="reservation-subtype"><?= e($priorityLabels[$reservation['categorie_priorite'] ?? ''] ?? '') ?></small><?php endif; ?></td>
                    <td class="reservation-detail-cell"><?= e($details) ?></td>
                    <td><strong><?= e(number_format((float) $reservation['montant'], 3, ',', ' ')) ?> DT</strong></td>
                    <td><?= e(date('d/m/Y H:i', strtotime((string) $reservation['created_at']))) ?></td>
                    <td><span class="reservation-status status-<?= e($statusClasses[$status] ?? 'pending') ?>"><?= e($statusLabels[$status] ?? $status) ?></span></td>
                    <?php if ($canUpdateReservations): ?>
                    <td>
                        <?php if ($status === 'cancelled'): ?>
                            <small>Commande annulée</small>
                        <?php else: ?>
                            <div class="reservation-driver-actions">
                                <form method="post" action="index.php?action=reservations_speciales">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">
                                    <input type="hidden" name="statut" value="completed">
                                    <button class="button reservation-done-button" type="submit">Réservation effectuée</button>
                                </form>
                                <form method="post" action="index.php?action=reservations_speciales">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">
                                    <input type="hidden" name="statut" value="not_completed">
                                    <button class="button button-danger reservation-not-done-button" type="submit">Réservation non effectuée</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reservations): ?><tr><td colspan="<?= $canUpdateReservations ? 7 : 6 ?>" class="reservation-empty">Aucune réservation spéciale pour le moment.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php $content = ob_get_clean(); require __DIR__ . '/../Utilisateur/Commun/layout_admin.php'; ?>
