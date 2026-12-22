<?php
// Textes complémentaires FR/EN (inclus après lang/xx.php)
$_x = ($langid === 'en') ? array(
  'login'=>'Login',
  'alert'=>'Alert!',
  'invalid_login'=>'Invalid username or password.',
  'connected'=>'Connected',
  'not_connected'=>'Not Connected',
  'logging_out'=>'Logout...',
  'not_conn_msg'=>'Mikhmon not connected!\nPlease check the IP, User, Password and port API must be enabled.',
  'item'=>'item',
  'items'=>'items',
  'vch'=>'vcr',
  'enable'=>'Enable',
  'disable'=>'Disable',
  'connect'=>'Connect',
  'mikhmon_data'=>'Mikhmon Data',
  'confirm_del'=>'Are you sure to delete data',
  'greeting'=>'Welcome',
  'user_ph'=>'Username',
  'pass_ph'=>'Password'
) : array(
  'login'=>'Se connecter',
  'alert'=>'Attention !',
  'invalid_login'=>'Nom d’utilisateur ou mot de passe incorrect.',
  'connected'=>'Connecté',
  'not_connected'=>'Non connecté',
  'logging_out'=>'Déconnexion...',
  'not_conn_msg'=>'Mikhmon n’est pas connecté !\nVérifiez l’IP, l’utilisateur, le mot de passe et que le port API est activé.\nSi vous utilisez un VPN, vérifiez qu’il est connecté.',
  'item'=>'élément',
  'items'=>'éléments',
  'vch'=>'tickets',
  'enable'=>'Activer',
  'disable'=>'Désactiver',
  'connect'=>'Connecter',
  'mikhmon_data'=>'Données Mikhmon',
  'confirm_del'=>'Voulez-vous vraiment supprimer les données de',
  'greeting'=>'Bienvenue',
  'user_ph'=>'Nom d’utilisateur',
  'pass_ph'=>'Mot de passe'
);
foreach ($_x as $k => $v) { ${'_'.$k} = $v; }

function fmtdate($d) {
  global $langid;
  if ($langid === 'en') { return ucfirst($d); }
  $m = array('jan'=>'janv.','feb'=>'févr.','mar'=>'mars','apr'=>'avr.','may'=>'mai','jun'=>'juin','jul'=>'juil.','aug'=>'août','sep'=>'sept.','oct'=>'oct.','nov'=>'nov.','dec'=>'déc.');
  $p = explode('/', strtolower($d));
  if (count($p) == 3 && isset($m[$p[0]])) { return $p[1].' '.$m[$p[0]].' '.$p[2]; }
  return ucfirst($d);
}
function trlog($s) {
  global $langid;
  if ($langid === 'en') { return $s; }
  $a = array('logged in'=>'connecté','logged out'=>'déconnecté','login failed'=>'échec de connexion','invalid username or password'=>'identifiants invalides',
  'log in by'=>'connexion par','keepalive timeout'=>'délai keepalive dépassé','session time limit reached'=>'durée de session atteinte',
  'uptime limit reached'=>'durée limite atteinte','traffic limit reached'=>'quota de données atteint','idle timeout'=>'inactivité',
  'user is already active'=>'utilisateur déjà actif','no more sessions are allowed'=>'nombre de sessions maximal atteint','not allowed to login'=>'connexion non autorisée',
  'is not a valid mac'=>'adresse MAC invalide','mac address'=>'adresse MAC','shared users limit reached'=>'limite d’utilisateurs partagés atteinte','trying to'=>'tentative de');
  return str_ireplace(array_keys($a), array_values($a), $s);
}

if ($langid === 'en') {
  $_welcome='Sign in to manage your WiFi tickets.'; $_slogan='Simple, fast and secure WiFi ticket management';
  $_foot1='© 2026 Les Cantiques Prestation (LCPREST)'; $_foot2='Based on Mikhmon by Laksamadi Guko, GPL v2 licence'; $_support='Support WhatsApp';
} else {
  $_welcome='Connectez-vous pour gérer vos tickets WiFi.'; $_slogan='Gestion de tickets WiFi simple, rapide et sécurisée';
  $_foot1='© 2026 Les Cantiques Prestation (LCPREST)'; $_foot2='Basé sur Mikhmon, par Laksamadi Guko, licence GPL v2'; $_support='Support WhatsApp';
}
