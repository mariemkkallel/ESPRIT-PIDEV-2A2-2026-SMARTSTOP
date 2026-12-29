<?php ob_start(); $title='Supprimer mon compte'; ?>
<section class="panel auth-card">
    <h1>Supprimer mon compte</h1>
    <?php if ($current->getRole()==='admin'): ?>
        <p>La suppression personnelle du compte administrateur est interdite.</p>
    <?php else: ?>
        <p>Cette action est irréversible. Saisissez votre mot de passe pour confirmer la suppression définitive de votre compte.</p>
        <?php require __DIR__ . '/Commun/errors.php'; ?>
        <form method="post" action="index.php?action=profile_delete" data-validate="login">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <label>Mot de passe actuel<input type="password" name="password" autocomplete="current-password" required></label>
            <button class="button button-danger" type="submit">Confirmer la suppression</button>
        </form>
    <?php endif; ?>
    <a href="index.php?action=profile">← Annuler et revenir au profil</a>
</section>
<?php $content=ob_get_clean(); require __DIR__ . '/Commun/layout.php'; ?>
