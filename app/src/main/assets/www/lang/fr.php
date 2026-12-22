<?php
include(__DIR__.'/en.php'); // repli pour les textes d’aide
$langid="fr";
$langname="Français";
$language="Langue";
$_about="À propos";
$_action="Action";
$_add="Ajouter";
$_add_router="Ajouter un routeur";
$_add_user="Ajouter un utilisateur";
$_add_user_profile="Ajouter un profil";
$_admin="Admin";
$_admin_settings="Paramètres admin";
$_all="Tous";
$_auto_reload="Actualisation auto";
$_bluetooth_ac="Imprimer le code BT";
$_board_name="Carte";
$_by_comment="Par commentaire";
$_cancel="Annuler";
$_character="Caractères";
$_close="Fermer";
$_comment="Commentaire";
$_confirm="Confirmer";
$_connecting="Connexion";
$_cpu_load="Charge CPU";
$_currency="Devise";
$_dashboard="Tableau de bord";
$_data_limit="Limite de données";
$_date="Date";
$_days="jours";
$_delete_data="Supprimer les données";
$_delete="Supprimer";
$_dhcp_leases="Baux DHCP";
$_dns_name="Nom DNS";
$_edit="Modifier";
$_edit_user="Modifier l’utilisateur";
$_end="Fin";
$_expired="Expiré";
$_expired_mode="Mode d’expiration";
$_extend_expired_date="Prolonger l’expiration";
$_format_file_name="Format du nom de fichier";
$_free_hdd="Disque libre";
$_free_memory="Mémoire libre";
$_generate_code="Générer le code";
$_generate="Générer";
$_generate_user="Générer des utilisateurs";
$_grace_period="Délai de grâce";
$_help="Aide";
$_hosts="Hôtes";
$_hotspot_active="Actifs";
$_hotspot_cookies="Cookies";
$_hotspot_log="Journal hotspot";
$_hotspot_name="Nom du hotspot";
$_hotspot_users="Utilisateurs hotspot";
$_hours="heures";
$_idle_timeout="Délai d’inactivité";
$_income="Revenus";
$_interface="Interface";
$_ip_bindings="Liaisons IP";
$_last_generate="Dernière génération";
$_list_logo="Liste des logos";
$_live_report="Rapport en direct";
$_loading="Chargement";
$_loading_interface="Chargement de l’interface";
$_loading_theme="Chargement du thème";
$_lock_user="Verrouiller l’utilisateur";
$_log="Journal";
$_logout="Déconnexion";
$_messages="Messages";
$_min="min";
$_minutes="minutes";
$_model="Modèle";
$_name="Nom";
$_no="Non";
$_open="Ouvrir";
$_package="Forfait";
$_password="Mot de passe";
$_please_login="Veuillez vous connecter";
$_ppp_active="PPP actifs";
$_ppp_profiles="Profils PPP";
$_ppp_secrets="Secrets PPP";
$_prefix="Préfixe";
$_price="Prix";
$_print_default="Défaut";
$_print="Imprimer";
$_print_qr="QR";
$_print_small="Petit";
$_processing="Traitement...";
$_profile="Profil";
$_qty="Qté";
$_quick_print="Impression rapide";
$_random="Aléatoire";
$_readme="Lisez-moi";
$_reboot="Voulez-vous vraiment redémarrer";
$_reduce_expired_date="Réduire l’expiration";
$_remove="Retirer";
$_report="Rapport";
$_reset_start_date="Réinitialiser la date de début";
$_resume="Résumé";
$_router_list="Liste des routeurs";
$_save="Enregistrer";
$_search="Rechercher";
$_sec="s";
$_seconds="secondes";
$_selected="Sélectionnés";
$_select_interface="Choisir l’interface";
$_selling_price="Prix de vente";
$_selling_report="Rapport des ventes";
$_send_to_WA="Envoyer sur WhatsApp";
$_session_name="Nom de session";
$_session="Session";
$_session_settings="Paramètres de session";
$_settings="Paramètres";
$_share="Partager";
$_show_all="Tout afficher";
$_shutdown="Voulez-vous vraiment éteindre";
$_start="Début";
$_system_date_time="Date et heure système";
$_system_off="Éteindre";
$_system_reboot="Redémarrer";
$_system_scheduler="Planificateur";
$_system="Système";
$_template_editor="Éditeur de modèle";
$_theme="Thème";
$_this_month="Ce mois";
$_time_limit="Durée limite";
$_time="Heure";
$_today="Aujourd’hui";
$_total="Total";
$_traffic_interface="Interface de trafic";
$_traffic_monitor="Moniteur de trafic";
$_traffic="Trafic";
$_upload="Téléverser";
$_upload_logo="Téléverser un logo";
$_uptime="Actif depuis";
$_uptime_user="Temps de connexion";
$_user_length="Longueur du nom";
$_user_list="Liste des utilisateurs";
$_user_log="Journal des utilisateurs";
$_user_mode="Mode utilisateur";
$_user_name="Nom d’utilisateur";
$_user_pass="Utilisateur et mot de passe";
$_user_profile_list="Liste des profils";
$_user_profile="Profils utilisateur";
$_users="Utilisateurs";
$_user_user="Utilisateur = mot de passe";
$_validity="Validité";
$_voucher_code="Code ticket";
$_vouchers="Tickets";
$_yes="Oui";
// --- ajouts : libellés des formulaires profil / génération ---
$_server="Serveur";
$_address_pool="Pool d’adresses";
$_shared_users="Utilisateurs partagés";
$_rate_limit="Limite de débit [montée/descente]";
$_rate_limit_example="Exemple : 512k/1M";
$_select="Choisir...";
$_none="Aucun";
$_exp_remove="Supprimer";
$_exp_notice="Notification";
$_exp_remove_record="Supprimer et enregistrer";
$_exp_notice_record="Notification et enregistrement";
$_enable="Activer";
$_disable="Désactiver";
$_parent_queue="File parente";
$_ticket_gen_settings="Paramètres de génération des tickets";
$_ticket_gen_note="Serveur, mode utilisateur, longueur, préfixe, caractères, durée limite, limite de données et commentaire sont définis dans le profil utilisateur.";

// --- textes d’aide en français (remplacent le repli anglais) ---
$_format_time_limit = '
    Format '.$_time_limit.'.<br>
    [wdhm] Exemple : 30d = 30 '.$_days.', 12h = 12 '.$_hours.', 4w3d = 31 '.$_days.'.
';
$_details_add_user = '
    '.$_add_user.' avec '.$_time_limit.'.<br>
    La '.$_time_limit.' doit être inférieure à la '.$_validity.'.
';
$_details_user_profile = '
Le '.$_expired_mode.' contrôle l’expiration des utilisateurs du hotspot.<br>
Options : Supprimer, Notification, Supprimer et enregistrer, Notification et enregistrement.
<ul>
<li>Supprimer : l’utilisateur est supprimé à l’expiration.</li>
<li>Notification : l’utilisateur n’est pas supprimé et reçoit une notification après son expiration.</li>
<li>Enregistrer : conserve le prix de chaque connexion d’utilisateur, pour calculer le total des ventes du hotspot.</li>
</ul>
</p>

        <p>'.$_lock_user.' : le nom d’utilisateur ne peut être utilisé que sur un seul appareil.</p>
';
$_format_validity = '
Format '.$_validity.'<br>
[wdhm] Exemple : 30d = 30 '.$_days.', 12h = 12 '.$_hours.', 30m = 30 '.$_minutes.'<br>
5 '.$_hours.' 30 '.$_minutes.' = 5h30m';
