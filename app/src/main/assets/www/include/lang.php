<?php
// Langue : français par défaut, choix mémorisé (session + cookie)
$ok = array('fr','en');
if (isset($_GET['setlang']) && in_array($_GET['setlang'], $ok, true)) {
    $_SESSION['lang'] = $_GET['setlang'];
    setcookie('mikhmon_lang', $_GET['setlang'], time() + 31536000, '/');
    $langid = $_GET['setlang'];
} else {
    $l = isset($_SESSION['lang']) ? $_SESSION['lang'] : (isset($_COOKIE['mikhmon_lang']) ? $_COOKIE['mikhmon_lang'] : 'fr');
    $langid = in_array($l, $ok, true) ? $l : 'fr';
}
