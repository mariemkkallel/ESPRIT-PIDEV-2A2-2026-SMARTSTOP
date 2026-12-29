<?php ob_start(); $title='Nouveau mot de passe'; ?>
<section class="auth-card panel"><p class="eyebrow">SMARTSTOP · MON COMPTE</p><h1>Nouveau mot de passe</h1><p class="success">Code vérifié. Choisissez votre nouveau mot de passe.</p>
<?php require __DIR__ . '/Commun/errors.php'; ?>
<form method="post" action="index.php?action=reset_password" data-validate="account">
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
<label>Nouveau mot de passe<input name="password" type="password" autocomplete="new-password" required minlength="6" maxlength="72"></label>
<label>Confirmer le mot de passe<input name="password_confirm" type="password" autocomplete="new-password" required></label>
<button class="button">Modifier le mot de passe</button></form>
<p><a href="index.php?action=login">← Retour à la connexion</a></p></section>
<?php $content=ob_get_clean(); require __DIR__ . '/Commun/layout.php'; ?>
