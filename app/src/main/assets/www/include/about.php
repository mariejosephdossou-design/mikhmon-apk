<?php
/*
 *  Copyright (C) 2018 Laksamadi Guko.
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */
session_start();
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) { header("Location:../admin.php?id=login"); exit; }
$T = ($langid === 'en') ? array('desc'=>'MIKHMON by LCPREST is a customised version of Mikhmon for managing a MikroTik hotspot: WiFi ticket creation and printing, user profiles, connection monitoring and sales reports. It works with RouterOS 6 only.', 'mods'=>'What has been changed', 'l'=>array('Redesigned dashboard: header, cards, quick access to User Profiles and Tickets', 'Bilingual French / English interface, French by default, with a language button on the login page and in the top bar', 'Login page, notifications, dates and hotspot log translated into French', '“Vouchers” renamed “Tickets”', 'New identity: name, logo and colours', 'Removed the technical lock on the application name and the original project’s update check'), 'ro'=>'RouterOS 6 only', 'cred'=>'Credits and licence', 'by'=>'Customised version by', 'base'=>'Based on Mikhmon', 'orig'=>'original code', 'mod_'=>'modifications') : array('desc'=>'MIKHMON by LCPREST est une version personnalisée de Mikhmon pour gérer un hotspot MikroTik : création et impression de tickets WiFi, profils utilisateur, suivi des connexions et rapports de vente. Elle fonctionne uniquement avec RouterOS 6.', 'mods'=>'Ce qui a été modifié', 'l'=>array('Tableau de bord redessiné : en-tête, cartes, accès rapides aux Profils utilisateur et aux Tickets', 'Interface bilingue français / anglais, français par défaut, avec bouton de langue sur la page de connexion et dans la barre du haut', 'Page de connexion, notifications, dates et journal hotspot traduits en français', '« Vouchers » renommés « Tickets »', 'Nouvelle identité : nom, logo et couleurs', 'Retrait du verrou technique sur le nom de l’application et de la vérification de mise à jour du projet d’origine'), 'ro'=>'RouterOS 6 & 7', 'cred'=>'Crédits et licence', 'by'=>'Version personnalisée par', 'base'=>'Basé sur Mikhmon', 'orig'=>'code d’origine', 'mod_'=>'modifications');
?>
<div class="row"><div class="col-12"><div class="card">
  <div class="card-header"><h3><i class="fa fa-info-circle"></i> <?= $_about ?></h3></div>
  <div class="card-body">
    <h3>MIKHMON by LCPREST V1.0 <span class="chip"><?= $T['ro'] ?></span></h3>
    <p><?= $T['desc'] ?></p>
    <h3><?= $T['mods'] ?></h3>
    <ul><?php foreach ($T['l'] as $x) { echo '<li>'.$x.'</li>'; } ?></ul>
    <h3><?= $_support ?></h3>
    <p><a href="https://wa.me/2290166117914" target="_blank" rel="noopener"><i class="fa fa-whatsapp"></i> 01 66 11 79 14</a></p>
    <h3><?= $T['cred'] ?></h3>
    <ul>
      <li><?= $T['by'] ?> Les Cantiques Prestation (LCPREST)</li>
      <li><?= $T['base'] ?> V<?= $_SESSION['v']; ?>, Laksamadi Guko, <a href="https://github.com/laksa19/mikhmonv2/blob/master/LICENSE">GPLv2</a></li>
      <li>API Class : <a href="https://github.com/BenMenking/routeros-api">routeros-api</a></li>
    </ul>
    <i>Copyright &copy; 2018 Laksamadi Guko (<?= $T['orig'] ?>) / &copy; 2026 LCPREST (<?= $T['mod_'] ?>)</i>
  </div>
</div></div></div>
