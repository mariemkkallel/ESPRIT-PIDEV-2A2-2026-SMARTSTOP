<?php ob_start(); $title='Vérification de sécurité'; ?>
<div class="otp-modal-backdrop">
<section class="otp-modal panel" role="dialog" aria-modal="true" aria-labelledby="otp-title">
<p class="eyebrow">SMARTSTOP · SÉCURITÉ</p>
<h1 id="otp-title">Vérifiez votre adresse email</h1>
<p>Nous avons envoyé un code à 6 chiffres à cette adresse. Saisissez-le ci-dessous pour terminer votre inscription. Le code est valable 10 minutes.</p>
<div class="otp-email"><strong>Code envoyé à</strong><br><?= e($_SESSION['registration_otp']['data']['email']) ?></div>
<?php require __DIR__ . '/Commun/errors.php'; ?>
<form class="otp-entry-form" method="post" action="index.php?action=verify_registration" autocomplete="off">
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
<label for="registration-code">Code de vérification</label>
<input id="registration-code" class="otp-input" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autocapitalize="off" spellcheck="false" maxlength="6" minlength="6" pattern="[0-9]{6}" placeholder="000000" aria-label="Code de vérification à six chiffres" autofocus required>
<button class="button" type="submit">Vérifier le code</button>
</form>
<form class="otp-resend" method="post" action="index.php?action=verify_registration" data-resend-seconds="<?= max(0,59-(time()-(int)($_SESSION['registration_request_at']??0))) ?>">
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
<input type="hidden" name="resend" value="1">
<p>Vous n'avez pas reçu le code ?</p>
<strong class="otp-clock" role="status"></strong>
<button class="button resend-button" type="submit">Renvoyer le code</button>
<noscript>Le renvoi est autorisé après 59 secondes.</noscript>
</form>
<p class="otp-back-link"><a href="index.php?action=register">← Retour à l'inscription</a></p>
</section>
</div>
<?php $content=ob_get_clean(); require __DIR__ . '/Commun/layout.php'; ?>
