<?php ob_start(); ?>
<section class="panel">
    <h1>Suivi des interventions</h1>
    <p>Suivez les demandes liées aux incidents signalés ou affectés à votre compte. Les interventions affichées sont internes à SmartStop : aucun appel réel aux secours n'est effectué.</p>
    <?php foreach ($errors as $error): ?><p class="alert" role="alert"><?= e($error) ?></p><?php endforeach; ?>
    <p><a class="button" href="index.php?action=interventions">Actualiser</a>
       <a class="button button-secondary" href="index.php?action=incident_notifications">Notifications</a></p>

    <h2>Carte des stations et incidents actifs</h2>
    <p>Vert : aucun incident actif · Orange : incident actif · Rouge : accident.</p>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="Views/Utilisateur/assets/interventions.js"></script>
    <div id="incident-map" style="height:340px;border-radius:10px"
         data-url="index.php?action=interventions&amp;format=json"></div>
    <p id="missing-stations"></p><p id="intervention-refresh" aria-live="polite"></p>

    <?php if (!$rows): ?><p>Aucune intervention ou aucun incident associé à votre compte.</p><?php endif; ?>
    <?php foreach ($rows as $row): ?>
        <?php
        $etat = $row['etat'] ?? null;
        $next = match ($etat) {
            'attente' => ['acceptee', 'refusee'],
            'acceptee' => ['en_cours'],
            'en_cours' => ['terminee'],
            default => []
        };
        ?>
        <article class="panel" style="margin:14px 0" data-incident="<?= (int)$row['id'] ?>">
            <h3>#<?= (int)$row['id'] ?> — <?= e($row['type_incident']) ?> — <?= e($row['station']) ?></h3>
            <p><strong>Signalement :</strong> <span data-status><?= e($row['statut']) ?></span></p>
            <p><strong>Partenaire :</strong> <?= e($row['partenaire'] ?? 'En attente d’affectation') ?></p>
            <p><strong>Intervention :</strong> <span data-state><?= e($etat ?? 'Non affectée') ?></span></p>
            <p><?= e($row['description']) ?></p>

            <?php if ((int)($row['partenaire_user'] ?? 0) === $uid && $row['statut'] !== 'resolu'): ?>
                <?php foreach ($next as $nextState): ?>
                    <form method="post" style="display:inline-block;margin:4px">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="op" value="etat">
                        <input type="hidden" name="id" value="<?= (int)$row['intervention_id'] ?>">
                        <button class="button" name="etat" value="<?= e($nextState) ?>" type="submit">
                            <?= e(match ($nextState) {
                                'acceptee' => 'Accepter',
                                'refusee' => 'Refuser',
                                'en_cours' => 'Démarrer',
                                'terminee' => 'Terminer'
                            }) ?>
                        </button>
                    </form>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ((int)$row['user_id'] === $uid && $row['statut'] === 'resolu' && $row['note'] === null): ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="op" value="evaluation">
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                    <label>Votre note
                        <select name="note" required>
                            <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>"><?= $i ?>/5</option><?php endfor; ?>
                        </select>
                    </label>
                    <label>Commentaire
                        <textarea name="commentaire" maxlength="1000"></textarea>
                    </label>
                    <button class="button" type="submit">Envoyer l’évaluation</button>
                </form>
            <?php elseif ($row['note'] !== null && ((int)$row['user_id'] === $uid || $role === 'admin')): ?>
                <p>Évaluation : <?= (int)$row['note'] ?>/5 — <?= e($row['commentaire']) ?></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<?php $content = ob_get_clean(); require __DIR__ . '/../Utilisateur/Commun/layout.php'; ?>
