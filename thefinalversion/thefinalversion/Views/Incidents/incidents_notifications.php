<?php ob_start(); $title = 'Notifications'; ?>
<div class="heading"><div><p class="eyebrow">SMARTSTOP · CENTRE DE NOTIFICATIONS</p><h1>Notifications</h1><p><?php if ($current->getRole() === 'user'): ?>Vous pouvez uniquement voir les notifications. Les détails des incidents et des réservations spéciales ne sont pas accessibles avec ce compte.<?php else: ?>Cette page affiche uniquement les notifications. Pour consulter ou traiter un incident ou une réservation, utilisez l'espace autorisé pour votre rôle.<?php endif; ?></p></div><a class="button" href="index.php?action=incident_notifications">Actualiser</a></div>
<section class="panel notification-list">
<?php foreach ($notifications as $n): ?>
    <?php $isReservation = ($n['notification_type'] ?? '') === 'reservation_speciale'; ?>
    <article class="notification-card" style="border:1px solid #cce1e8;border-radius:12px;padding:16px;margin:12px 0">
        <div class="incident-section-heading"><div>
            <span class="pill <?= $isReservation ? 'reservation' : 'incident' ?>"><?= $isReservation ? 'Réservation spéciale' : 'Incident' ?></span>
            <strong><?= e($n['message']) ?></strong>
        </div><small><?= e(date('d/m/Y H:i', strtotime((string)$n['created_at']))) ?></small></div>
        <p><?= $isReservation ? 'Notification de réservation spéciale.' : 'Notification de nouvel incident.' ?></p>
        <?php if (empty($n['lu_at'])): ?>
            <form method="post" action="index.php?action=incident_notifications"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>"><input type="hidden" name="type" value="<?= e($n['notification_type']) ?>"><button class="button" type="submit">Marquer comme lu</button></form>
        <?php else: ?><small>Lu le <?= e($n['lu_at']) ?></small><?php endif; ?>
    </article>
<?php endforeach; ?>
<?php if (!$notifications): ?><p>Aucune notification pour le moment.</p><?php endif; ?>
</section>
<?php $content = ob_get_clean(); require __DIR__ . '/../Utilisateur/Commun/layout.php'; ?>
