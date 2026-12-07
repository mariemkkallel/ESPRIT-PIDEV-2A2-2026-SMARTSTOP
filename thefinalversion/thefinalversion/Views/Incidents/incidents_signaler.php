<?php
ob_start();
$title = 'Signaler un incident';
$typeLabels = [
    'accident' => 'Accident',
    'panne' => 'Panne',
    'securite' => 'Problème de sécurité',
    'equipement' => 'Équipement de la station',
    'autre' => 'Autre problème',
];
?>
<section class="panel incident-report-card">
    <p class="eyebrow">SMARTSTOP · SIGNALEMENT</p>
    <h1>Signaler un incident</h1>
    <p>Votre signalement est notifié à l’administration, aux agents et aux partenaires concernés. En cas de danger immédiat, contactez directement les secours : cette application ne déclenche aucune intervention réelle.</p>
    <div class="incident-station-summary">
        <strong><?= e($incidentStation['nom']) ?></strong>
        <span><?= e($incidentStation['localisation']) ?></span>
    </div>
    <?php foreach ($errors as $error): ?><p class="alert" role="alert"><?= e($error) ?></p><?php endforeach; ?>
    <form method="post" enctype="multipart/form-data" action="index.php?action=signaler_incident&amp;id=<?= (int) $incidentStation['id'] ?>" class="incident-form">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="station_id" value="<?= (int) $incidentStation['id'] ?>">
        <label>Type de problème
            <select name="type_incident" required>
                <?php foreach ($typeLabels as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($old['type_incident'] ?? 'autre') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Bus concerné (facultatif)
            <select name="bus_id">
                <option value="">Aucun bus précis / non concerné</option>
                <?php foreach ($availableBuses as $bus): ?>
                    <option value="<?= (int) $bus['id'] ?>" <?= (string) ($old['bus_id'] ?? '') === (string) $bus['id'] ? 'selected' : '' ?>>
                        <?= e($bus['code_bus']) ?><?= !empty($bus['ligne']) ? ' · Ligne ' . e($bus['ligne']) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Lieu précis
            <input type="text" name="lieu" maxlength="200" value="<?= e(is_string($old['lieu'] ?? null) ? $old['lieu'] : $incidentStation['localisation']) ?>" placeholder="Précisez le lieu dans la station">
        </label>
        <label>Description du problème
            <textarea name="description" rows="5" minlength="5" maxlength="2000" required placeholder="Expliquez ce qui s'est passé..."><?= e(is_string($old['description'] ?? null) ? $old['description'] : '') ?></textarea>
        </label>
        <label>Photo de l’incident (facultative)
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
            <small>JPEG, PNG ou WebP · 2 Mo maximum. Évitez les visages et les informations personnelles.</small>
        </label>
        <div class="incident-form-actions">
            <button class="button" type="submit">Envoyer le signalement</button>
            <a class="button button-secondary" href="index.php?action=stations">Annuler</a>
        </div>
    </form>
</section>
<?php $content = ob_get_clean(); require __DIR__ . '/../Utilisateur/Commun/layout.php'; ?>
