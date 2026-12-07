<?php ob_start(); $title='Abonnements'; $plans=$ac->m->plans(); $subs=$ac->m->liste($current->getId());
$_SESSION['payment_nonce'] ??= bin2hex(random_bytes(24));
$promoEvent=$ac->m->event(); $welcome=!$promoEvent && !$subs && $current->getRole()==='user';
$money=static function($n){return number_format((float)$n,abs($n-round($n))<0.00001?0:3,',',' ').' DT';};
?>
<link rel="stylesheet" href="Views/Utilisateur/assets/abonnements.css?v=2">
<?php require __DIR__ . '/../Utilisateur/Commun/errors.php'; ?>
<?php if(!empty($result)): ?><p class="subscription-note"><?= e($result) ?></p><?php endif; ?><section class="subscription-template" aria-label="Abonnements SmartStop">
<header class="subscription-intro">
<?php if($welcome): ?>
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8H8a3 3 0 1 1 3-3l1 3Zm0 0h4a3 3 0 1 0-3-3l-1 3Z"/></svg>
<h1>Bienvenue chez SmartStop !</h1><div class="subscription-discount">−15 %</div><p>Profitez d’une réduction exclusive sur votre premier abonnement.</p>
<?php else: ?><h1>Abonnements SmartStop</h1><p>Choisissez votre formule ou renouvelez votre abonnement.</p><?php endif; ?>
</header>
<div class="subscription-plans">
<?php foreach($plans as $p): if(!$p['actif'])continue; [$code,$reduc]=$ac->m->reduction($current->getId(),$p); $price=(float)$p['prix']; $amount=round($price*(100-$reduc)/100,3); $annual=(int)$p['mois']===12; ?>
<article class="subscription-plan">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/><?php if($annual): ?><path d="M7 14h10M7 17h6"/><?php else: ?><path d="M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01M16 17h.01"/><?php endif; ?></svg>
<h2><?= $annual?'Annuel':'Mensuel' ?></h2>
<?php if(str_starts_with((string)$code,'EVT_')): ?><p class="subscription-saving"><?= e($promoEvent['titre']??'Promotion') ?> −<?= e($reduc) ?> %</p><?php endif; ?><?php if($code==='FIDELITE'): ?><p class="subscription-saving">Merci pour votre fidélité ! −10 %</p><?php endif; ?>
<?php if($reduc): ?><del><?= e($money($price)) ?></del><?php endif; ?>
<div class="subscription-price"><?= e($money($amount)) ?></div>
<?php if($reduc): ?><p class="subscription-saving">Économisez <?= e($money($price-$amount)) ?></p><?php endif; ?>
<p class="subscription-duration">Validité : <?= $annual?'1 an':'1 mois' ?></p>
<details class="subscription-checkout"><summary class="subscription-button">Souscrire</summary><form method="post" data-payment-form><input type="hidden" name="payment_nonce" value="<?= e($_SESSION['payment_nonce']) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="type" value="<?= e($p['id']) ?>"><label>Mode de paiement<select name="mode"><option value="carte">Carte bancaire — paiement sécurisé Stripe</option><option value="mobile">Mobile (simulation)</option><option value="cash">Espèces (simulation)</option></select></label><p data-stripe-note>Vous serez redirigé vers Stripe Checkout pour payer par carte bancaire. SmartStop n’enregistre jamais les données de votre carte.</p><p data-cash-note hidden>Ce mode est une simulation : aucun argent réel n’est collecté.</p><button class="subscription-button" type="submit">Continuer vers le paiement</button></form></details>
</article><?php endforeach; ?></div></section>
<p class="subscription-note">Paiement par carte bancaire sécurisé via Stripe Checkout (mode test). Les modes mobile et espèces restent des simulations.</p>
<p>Fidélité : après expiration de votre abonnement annuel, bénéficiez automatiquement de −10 % sur le prochain abonnement annuel.</p><section class="panel"><h2>Mes abonnements et reçus</h2><?php if(!$subs): ?><p>Aucun abonnement.</p><?php endif; ?><?php foreach($subs as $a): ?><article class="panel"><h2><?= e($a['nom']) ?> — <?= e(['active'=>'Actif','expired'=>'Expiré','pending'=>'À venir','suspended'=>'Suspendu','cancelled'=>'Annulé'][$a['etat']]) ?></h2><p>Du <?= e($a['debut']) ?> au <?= e($a['fin']) ?></p><p>Montant payé : <?= e($a['montant']) ?> DT · <?= e($a['offre']??'Sans offre') ?></p><p>Reçu : <?= e($a['reference']) ?> · <?= e($a['date_paiement']) ?></p><?php if($a['etat']==='active'): ?><div data-pass-token="<?= e($a['token']) ?>"></div><p>Code personnel à présenter à l’agent :</p><input readonly value="<?= e($a['token']) ?>" aria-label="Code personnel"><small>Ne partagez pas ce code.</small><form method="post" action="index.php?action=abonnements" onsubmit="return confirm('Confirmer l’annulation de cet abonnement ?')"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="op" value="cancel_own"><input type="hidden" name="id" value="<?= e($a['id']) ?>"><button type="submit" class="subscription-button">Annuler mon abonnement</button></form><?php endif; ?></article><?php endforeach; ?></section><script defer src="Views/Utilisateur/assets/pass-qr.js"></script><script defer src="Views/Utilisateur/assets/payment.js"></script>
<script>document.querySelectorAll('[data-payment-form]').forEach(f=>f.addEventListener('submit',e=>{if(!f.elements.type.value){e.preventDefault();alert('Choisissez une formule valide.');}}));</script>
<?php $content=ob_get_clean(); require __DIR__ . '/../Utilisateur/Commun/layout.php'; ?>
