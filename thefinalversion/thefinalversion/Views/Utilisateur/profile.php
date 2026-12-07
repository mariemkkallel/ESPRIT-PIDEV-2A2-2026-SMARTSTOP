<?php ob_start(); $title='Mon profil'; ?>
<section class="panel profile-card">
    <p class="eyebrow">SMARTSTOP · MON COMPTE</p>
    <h1>Mon profil</h1>
    <?php if ($notice): ?><p class="success" role="status"><?= e($notice) ?></p><?php endif; ?>
    <dl>
        <dt>Nom d'utilisateur</dt><dd><?= e($current->getUsername()) ?></dd>
        <dt>Email</dt><dd><?= e($current->getEmail()) ?></dd>
        <dt>Téléphone</dt><dd><?= e($current->getPhone()) ?></dd>
        <dt>Rôle</dt><dd><span class="pill <?= e($current->getRole()) ?>"><?= e($roles[$current->getRole()]) ?></span></dd>
        <dt>Inscrit depuis</dt><dd><?= e($current->getCreatedAt()) ?></dd>
    </dl>
    <div class="profile-actions"><a class="button" href="index.php?action=profile_edit">Modifier mes informations</a></div>
</section>
<?php if ($current->getRole()!=='admin'): ?>
<section class="panel profile-card">
    <h2>Suppression du compte</h2>
    <p>Cette action est définitive. Votre compte et ses informations seront supprimés.</p>
    <a class="button button-danger" href="index.php?action=profile_delete">Supprimer mon compte</a>
</section>
<?php endif; ?>
<?php $content=ob_get_clean(); require __DIR__.($adminLayout?'/Commun/layout_admin.php':'/Commun/layout.php'); ?>
