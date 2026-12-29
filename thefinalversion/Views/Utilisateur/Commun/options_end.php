<?php $ssReview=SmartStopOptionsController::eligible($current); ?>
<div id="ss-options" hidden data-language="<?= e(SmartStopOptionsController::language($current)) ?>" data-csrf="<?= e($csrfToken) ?>" data-review="<?= $ssReview?'1':'0' ?>" data-review-user="<?= $ssReview?(int)$current->getId():0 ?>"></div>
<?php if ($ssReview): ?>
<dialog id="ss-review" class="ss-dialog" aria-labelledby="ss-review-title">
    <form id="ss-review-form">
        <h2 id="ss-review-title">Votre avis nous intéresse !</h2>
        <p>Comment évaluez-vous votre expérience avec SmartStop ?</p>
        <div class="ss-faces">
            <?php foreach ([1=>['🙁','Insatisfait'],2=>['😐','Moyen'],3=>['🙂','Satisfait'],4=>['😄','Très satisfait']] as $score=>$item): ?>
                <label><input type="radio" name="score" value="<?= $score ?>" required><span class="ss-face ss-face-<?= $score ?>"><?= $item[0] ?></span><span><?= e($item[1]) ?></span></label>
            <?php endforeach ?>
        </div>
        <label>Commentaire (facultatif)<textarea name="comment" maxlength="500" rows="3"></textarea></label>
        <p id="ss-review-error" role="status"></p>
        <button class="button" type="submit">Envoyer mon avis</button>
        <button class="button" type="button" id="ss-review-later">Plus tard</button>
    </form>
</dialog>
<?php endif ?>
<script defer src="Views/Utilisateur/assets/options-i18n-extra.js?v=avis2"></script>
<script defer src="Views/Utilisateur/assets/options-i18n.js"></script>
<script defer src="Views/Utilisateur/assets/options.js?v=avis2"></script>
