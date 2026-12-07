<?php
ob_start();
$title = 'Réservation spéciale';
$money = static fn($amount) => number_format((float)$amount, 3, ',', ' ') . ' DT';
?>
<link rel="stylesheet" href="Views/Utilisateur/assets/reservation-speciale.css?v=1">
<section class="special-reservation-page">
    <header class="special-reservation-heading">
        <p class="eyebrow">SMARTSTOP · SERVICES À LA DEMANDE</p>
        <h1>Réservation spéciale</h1>
        <p>Choisissez le service qui vous convient : livraison entre deux stations, découverte touristique ou assistance prioritaire.</p>
    </header>

    <?php if ($reservationBlocked): ?>
        <div class="special-reservation-block notice" role="status">
            <h2>Ce service est réservé aux membres sans abonnement actif.</h2>
            <p>Votre compte possède actuellement un abonnement SmartStop actif. Vous pouvez continuer à utiliser les services inclus dans votre abonnement.</p>
            <a class="button" href="index.php?action=abonnements">Consulter mes abonnements</a>
        </div>
    <?php elseif (!$availableStations): ?>
        <div class="special-reservation-block notice" role="status">
            <h2>Aucune station disponible pour le moment.</h2>
            <p>Les réservations nécessitent des stations opérationnelles. Revenez un peu plus tard.</p>
            <a class="button" href="index.php?action=stations">Voir les stations</a>
        </div>
    <?php else: ?>
        <?php require __DIR__ . '/../Utilisateur/Commun/errors.php'; ?>
        <div class="special-reservation-card">
            <form id="special-reservation-form" method="post" action="index.php?action=reservation_speciale" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <fieldset class="service-choice-fieldset">
                    <legend>1. Choisissez votre assistance</legend>
                    <div class="service-choice-grid">
                        <label class="service-choice-card">
                            <input type="radio" name="type_assistance" value="livraison" <?= (($old['type_assistance']??'livraison')==='livraison')?'checked':'' ?>>
                            <span class="service-choice-icon" aria-hidden="true">📦</span>
                            <span class="service-choice-copy"><strong>Livraison</strong><small>Envoyer un colis d'une station à une autre.</small></span>
                        </label>
                        <label class="service-choice-card">
                            <input type="radio" name="type_assistance" value="touristique" <?= (($old['type_assistance']??'')==='touristique')?'checked':'' ?>>
                            <span class="service-choice-icon" aria-hidden="true">🧭</span>
                            <span class="service-choice-copy"><strong>Touristique</strong><small>Découvrir plusieurs stations avec votre groupe.</small></span>
                        </label>
                        <label class="service-choice-card">
                            <input type="radio" name="type_assistance" value="prioritaire" <?= (($old['type_assistance']??'')==='prioritaire')?'checked':'' ?>>
                            <span class="service-choice-icon" aria-hidden="true">♿</span>
                            <span class="service-choice-copy"><strong>Priorité</strong><small>Un accompagnement pour les personnes prioritaires.</small></span>
                        </label>
                    </div>
                </fieldset>

                <section class="service-detail-panel" data-service-panel="livraison" aria-labelledby="delivery-title" <?= (($old['type_assistance']??'livraison')==='livraison')?'':'hidden' ?>>
                    <div class="service-detail-heading"><span>📦</span><div><h2 id="delivery-title">Assistance livraison</h2><p>Indiquez les deux stations et le poids exact du colis en grammes.</p></div></div>
                    <div class="reservation-fields-grid">
                        <label>Station de départ
                            <select name="station_depart_id" required>
                                <option value="">Choisir la station de départ</option>
                                <?php foreach ($availableStations as $station): ?><option value="<?= (int)$station['id'] ?>" <?= (string)($old['station_depart_id']??'')===(string)$station['id']?'selected':'' ?>><?= e($station['nom']) ?> — <?= e($station['localisation']) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                        <label>Station de destination
                            <select name="station_arrivee_id" required>
                                <option value="">Choisir la station d'arrivée</option>
                                <?php foreach ($availableStations as $station): ?><option value="<?= (int)$station['id'] ?>" <?= (string)($old['station_arrivee_id']??'')===(string)$station['id']?'selected':'' ?>><?= e($station['nom']) ?> — <?= e($station['localisation']) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                        <label>Poids du colis (en grammes)
                            <input type="number" name="poids_grammes" min="1" max="100000" step="1" inputmode="numeric" placeholder="Ex. 750" value="<?= e($old['poids_grammes']??'') ?>" required>
                            <small>De 1 à 100 000 grammes (100 kg maximum).</small>
                        </label>
                    </div>
                    <p class="service-price-note">Tarif : <strong>2 DT / kg</strong>. Le montant est calculé automatiquement selon le poids saisi.</p>
                </section>

                <section class="service-detail-panel" data-service-panel="touristique" aria-labelledby="tourism-title" <?= (($old['type_assistance']??'')==='touristique')?'':'hidden' ?>>
                    <div class="service-detail-heading"><span>🧭</span><div><h2 id="tourism-title">Assistance touristique</h2><p>Sélectionnez les stations que votre groupe souhaite découvrir.</p></div></div>
                    <fieldset class="tourism-station-fieldset">
                        <legend>Stations à visiter</legend>
                        <div class="tourism-station-grid">
                            <?php foreach ($availableStations as $station): ?>
                                <label class="tourism-station-option"><input type="checkbox" name="stations_touristiques[]" value="<?= (int)$station['id'] ?>" <?= in_array((string)$station['id'],array_map('strval',(array)($old['stations_touristiques']??[])),true)?'checked':'' ?>><span><strong><?= e($station['nom']) ?></strong><small><?= e($station['localisation']) ?></small></span></label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <div class="reservation-fields-grid one-column-mobile">
                        <label>Nombre total de membres (vous inclus)
                            <input type="number" name="nombre_membres" min="1" max="30" step="1" value="<?= e($old['nombre_membres']??'1') ?>" required>
                            <small>De 1 à 30 personnes.</small>
                        </label>
                    </div>
                    <p class="service-price-note">Tarif : <strong>5 DT par station et par membre</strong>.</p>
                </section>

                <section class="service-detail-panel" data-service-panel="prioritaire" aria-labelledby="priority-title" <?= (($old['type_assistance']??'')==='prioritaire')?'':'hidden' ?>>
                    <div class="service-detail-heading"><span>💚</span><div><h2 id="priority-title">Assistance prioritaire</h2><p>Pour faciliter le déplacement des personnes ayant besoin d'une attention particulière.</p></div></div>
                    <div class="reservation-fields-grid">
                        <label>Catégorie de priorité
                            <select name="categorie_priorite" required>
                                <option value="">Choisir une catégorie</option>
                                <option value="femme_enceinte" <?= ($old['categorie_priorite']??'')==='femme_enceinte'?'selected':'' ?>>Femme enceinte</option>
                                <option value="handicap" <?= ($old['categorie_priorite']??'')==='handicap'?'selected':'' ?>>Personne en situation de handicap</option>
                                <option value="personne_agee" <?= ($old['categorie_priorite']??'')==='personne_agee'?'selected':'' ?>>Personne âgée</option>
                            </select>
                        </label>
                        <label>Station de départ
                            <select name="station_depart_id" required>
                                <option value="">Choisir la station de départ</option>
                                <?php foreach ($availableStations as $station): ?><option value="<?= (int)$station['id'] ?>" <?= (string)($old['station_depart_id']??'')===(string)$station['id']?'selected':'' ?>><?= e($station['nom']) ?> — <?= e($station['localisation']) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                        <label>Station de destination
                            <select name="station_arrivee_id" required>
                                <option value="">Choisir la station d'arrivée</option>
                                <?php foreach ($availableStations as $station): ?><option value="<?= (int)$station['id'] ?>" <?= (string)($old['station_arrivee_id']??'')===(string)$station['id']?'selected':'' ?>><?= e($station['nom']) ?> — <?= e($station['localisation']) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <p class="service-price-note">Tarif prioritaire proposé : <strong><?= e($money(ReservationModel::PRIORITY_RATE)) ?> par trajet</strong>.</p>
                </section>

                <div class="reservation-total-box" aria-live="polite">
                    <div><small>Montant estimé</small><strong id="reservation-total">0,000 DT</strong></div>
                    <p id="reservation-calculation">Choisissez vos options pour calculer le tarif.</p>
                </div>
                <p class="reservation-disclaimer">La réservation sera enregistrée après confirmation. Aucun paiement en ligne n'est effectué dans cette version.</p>
                <div class="reservation-submit-row"><button class="button" type="submit">Confirmer la réservation</button><a href="index.php" class="reservation-cancel-link">Annuler</a></div>
            </form>
        </div>
    <?php endif; ?>
</section>
<script defer src="Views/Utilisateur/assets/reservation-speciale.js?v=1"></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/../Utilisateur/Commun/layout.php';
?>
