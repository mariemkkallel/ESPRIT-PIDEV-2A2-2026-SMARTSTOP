<?php
ob_start();
$title = 'Gestion des incidents';
$typeLabels = ['accident'=>'Accident','panne'=>'Panne','securite'=>'Problème de sécurité','equipement'=>'Équipement','autre'=>'Autre'];
$statusLabels = ['en_attente'=>'En attente','resolu'=>'Résolu','non_resolu'=>'Non résolu'];
$roleLabels = ['user'=>'Utilisateur','driver'=>'Chauffeur'];
?>
<div class="heading incident-page-heading">
    <div>
        <p class="eyebrow">SMARTSTOP · ALERTES DES STATIONS</p>
        <h1>Gestion des incidents</h1>
        <p><?php if ($canUpdateIncidentStatus): ?>Consultez les signalements et indiquez si le problème est résolu ou non.<?php elseif (in_array($current->getRole(), ['admin','driver','user'], true)): ?>Consultez les signalements et leur état en lecture seule. Seul l’agent de sécurité peut modifier le statut.<?php else: ?>Consultez les signalements. Seul l’agent de sécurité peut modifier le statut.<?php endif; ?></p>
    </div>
</div>
<?php if ($incidentNotice): ?><div class="panel incident-flash" role="status"><?= e($incidentNotice) ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endforeach; ?>
<?php if ($incidentError): ?><div class="alert" role="alert"><strong>Gestion des incidents indisponible.</strong><p><?= e($incidentError) ?></p><p>Fichier à importer : <code>smartstop.sql</code></p></div><?php else: ?>
<div class="stats incident-stats">
    <article class="stat"><div><strong><?= (int) $incidentStats['total'] ?></strong><small>Total incidents</small></div></article>
    <article class="stat"><div><strong><?= (int) $incidentStats['en_attente'] ?></strong><small>En attente</small></div></article>
    <article class="stat"><div><strong><?= (int) $incidentStats['resolus'] ?></strong><small>Résolus</small></div></article>
    <article class="stat"><div><strong><?= (int) $incidentStats['non_resolus'] ?></strong><small>Non résolus</small></div></article>
</div>

<?php if ($canManageBuses): ?>
<section class="panel incident-bus-panel">
    <h2>Entité Bus</h2>
    <p>Ajoutez les bus qui pourront être associés à un signalement. Le bus reste facultatif pour un incident lié uniquement à une station.</p>
    <form method="post" action="index.php?action=incidents" class="incident-bus-form" data-validate="bus">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="op" value="add_bus">
        <label>Code du bus<input name="code_bus" required maxlength="50" placeholder="BUS-001"></label>
        <label>Immatriculation<input name="immatriculation" maxlength="30" placeholder="123 TUNIS 4567 (facultatif)"></label>
        <label>Ligne<input name="ligne" maxlength="100" placeholder="Tunis - Sfax (facultatif)"></label>
        <button class="button" type="submit">Ajouter le bus</button>
    </form>
    <div class="table-wrap incident-bus-table-wrap">
        <table class="incident-table"><thead><tr><th>Code bus</th><th>Immatriculation</th><th>Ligne</th></tr></thead><tbody>
        <?php foreach ($buses as $bus): ?><tr><td><strong><?= e($bus['code_bus']) ?></strong></td><td><?= e($bus['immatriculation'] ?: '—') ?></td><td><?= e($bus['ligne'] ?: '—') ?></td></tr><?php endforeach; ?>
        <?php if (!$buses): ?><tr><td colspan="3">Aucun bus actif enregistré pour le moment.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
</section>
<?php endif; ?>

<section class="panel incident-list-panel">
    <div class="incident-section-heading"><div><h2>Liste des signalements</h2><p>Station, lieu, date, déclarant et état du problème.</p></div><span class="incident-count"><?= count($incidents) ?> incident(s)</span></div>
    <div class="table-wrap">
        <table class="incident-table">
            <thead><tr><th>Station / lieu</th><th>Type et description</th><th>Bus</th><th>Déclarant</th><th>Date / heure</th><th><?= $canUpdateIncidentStatus ? 'État' : 'État (lecture seule)' ?></th><?php if ($canUpdateIncidentStatus): ?><th>Mise à jour</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($incidents as $incident): ?>
                <tr>
                    <td><strong><?= e($incident['station_nom']) ?></strong><small><?= e($incident['lieu']) ?></small></td>
                    <td><strong><?= e($typeLabels[$incident['type_incident']] ?? $incident['type_incident']) ?></strong><small class="incident-description"><?= e($incident['description']) ?></small><?php if (!empty($incident['has_photo'])): ?><a href="index.php?action=incident_photo&amp;id=<?= (int)$incident['id'] ?>" target="_blank" rel="noopener"><img src="index.php?action=incident_photo&amp;id=<?= (int)$incident['id'] ?>" alt="Photo de l’incident" loading="lazy" class="incident-photo"></a><?php endif; ?></td>
                    <td><?= e($incident['code_bus'] ?: '—') ?><?php if (!empty($incident['bus_ligne'])): ?><small>Ligne <?= e($incident['bus_ligne']) ?></small><?php endif; ?></td>
                    <td><strong><?= e($incident['declarant_nom']) ?></strong><small><?= e($incident['declarant_email']) ?></small><small><?= e($roleLabels[$incident['declarant_role']] ?? $incident['declarant_role']) ?></small></td>
                    <td><?= e(date('d/m/Y', strtotime($incident['created_at']))) ?><small><?= e(date('H:i', strtotime($incident['created_at']))) ?></small></td>
                    <td><span class="incident-status status-<?= e($incident['statut']) ?>"><?= e($statusLabels[$incident['statut']] ?? $incident['statut']) ?></span><?php if (!empty($incident['status_updated_by_nom'])): ?><small>Mis à jour par l’agent <?= e($incident['status_updated_by_nom']) ?></small><?php endif; ?></td>
                    <?php if ($canUpdateIncidentStatus): ?>
                    <td>
                        <?php if (empty($incident['agent_securite_id']) || (int) $incident['agent_securite_id'] === (int) $current->getId()): ?>
                        <?php if (empty($incident['agent_securite_id'])): ?><small class="incident-help">Choisissez l’état après votre intervention.</small><?php endif; ?>
                        <div class="incident-agent-actions">
                            <form method="post" action="index.php?action=incidents"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="op" value="update_status"><input type="hidden" name="alerte_id" value="<?= (int) $incident['id'] ?>"><input type="hidden" name="statut" value="resolu"><button class="button incident-resolved-button" type="submit">Résolu</button></form>
                            <form method="post" action="index.php?action=incidents"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="op" value="update_status"><input type="hidden" name="alerte_id" value="<?= (int) $incident['id'] ?>"><input type="hidden" name="statut" value="non_resolu"><button class="button button-secondary incident-unresolved-button" type="submit">Non résolu</button></form>
                        </div>
                        <?php else: ?>
                        <span class="incident-unassigned">Cet incident est déjà pris en charge par un autre agent.</span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$incidents): ?><tr><td colspan="<?= $canUpdateIncidentStatus ? 7 : 6 ?>" class="incident-empty"><?= $canUpdateIncidentStatus ? 'Aucun incident à traiter pour le moment.' : 'Aucun incident à afficher.' ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php $content = ob_get_clean(); require __DIR__ . '/../Utilisateur/Commun/layout_admin.php'; ?>
