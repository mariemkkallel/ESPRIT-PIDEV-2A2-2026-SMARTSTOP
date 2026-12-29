<?php ob_start(); $title='Mon profil'; ?>
<section class="panel profile-card">
    <p class="eyebrow">SMARTSTOP · MON COMPTE</p>
    <h1>Mon profil</h1>
    <?php if ($notice): ?><p class="success" role="status"><?= e($notice) ?></p><?php endif; ?>
    <div class="ss-profile-photo">
        <?php if (!empty(SmartStopOptionsController::preference($current)['has_photo'])): ?>
            <img class="ss-avatar" src="index.php?action=ss_photo" alt="Photo de profil">
        <?php else: ?><span class="ss-avatar ss-initial"><?= e(strtoupper(substr($current->getUsername(),0,1))) ?></span><?php endif ?>
        <form method="post" enctype="multipart/form-data" action="index.php?action=ss_photo_save">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <label>Photo de profil<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
            <button class="button" type="submit">Enregistrer la photo</button>
        </form>
        <?php if (!empty(SmartStopOptionsController::preference($current)['has_photo'])): ?>
        <form method="post" action="index.php?action=ss_photo_save">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="remove" value="1">
            <button class="button" type="submit">Supprimer la photo</button>
        </form>
        <?php endif ?>
    </div>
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
