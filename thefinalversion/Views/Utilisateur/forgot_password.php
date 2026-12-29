<?php ob_start(); $title='Mot de passe oublié'; ?>
<section class="auth-card panel"><p class="eyebrow">SMARTSTOP · MON COMPTE</p><h1>Mot de passe oublié ?</h1><p>Saisissez l'adresse email associée à votre compte.</p>
<?php require __DIR__ . '/Commun/errors.php'; ?>
<form method="post" action="index.php?action=forgot_password" data-validate="forgot"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><label>Email<input type="email" name="email" required maxlength="150" autocomplete="email" value="<?= e(is_string($old['email']??null)?$old['email']:'') ?>"></label><button class="button">Envoyer le code</button></form><p><a href="index.php?action=login">← Retour à la connexion</a></p></section>
<?php $content=ob_get_clean(); require __DIR__ . '/Commun/layout.php'; ?>
