<?php $ssLang=SmartStopOptionsController::language($current); ?>
<form class="ss-language" method="post" action="index.php?action=ss_language">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="return" value="<?= e(http_build_query($_GET+['action'=>'home'])) ?>">
    <label class="ss-sr" for="ss-language">Langue</label>
    <select id="ss-language" name="language" aria-label="Langue">
        <?php foreach (SmartStopOptionsController::LANGUAGES as $key=>$name): ?>
            <option value="<?= e($key) ?>" <?= $ssLang===$key?'selected':'' ?>><?= e($name) ?></option>
        <?php endforeach ?>
    </select>
    <noscript><button type="submit">Appliquer</button></noscript>
</form>
<div class="ss-theme-picker">
    <label class="ss-sr" for="ss-theme">Thème d’affichage</label>
    <select id="ss-theme" aria-label="Thème d’affichage">
        <option value="light">☀ Mode clair</option>
        <option value="dark">☾ Mode sombre</option>
    </select>
</div>
