<?php
ob_start();
$title  =  'Historique et statistiques';
require __DIR__  .  '/reglages_statistiques.php';
$content  =  ob_get_clean();
require __DIR__  .  '/../Utilisateur/Commun/'  .  ($current->getRole()  ===  'admin'  ?  'layout_admin.php' : 'layout.php');
