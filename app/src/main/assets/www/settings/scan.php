<?php
/*
 *  Mikhmon - assistant "Ajouter un routeur" (scan reseau + connexion auto)
 *  Endpoint AJAX reserve a l'administrateur connecte.
 *  Compatible PHP 5.3+ (MikhmonServer portable).
 */
session_start();
error_reporting(E_ALL);
ini_set('display_errors', '0');
@set_time_limit(60);
$GLOBALS['ar_deadline'] = microtime(true) + 30;
ob_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$GLOBALS['ar_sent'] = false;

function ar_json($arr)
{
    $GLOBALS['ar_sent'] = true;
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $out = json_encode($arr);
    if ($out === false || $out === '') {
        $out = json_encode(array('ok' => false, 'error' => 'Reponse non encodable (caracteres invalides).'));
    }
    echo $out;
    exit;
}

// si PHP plante, on renvoie quand meme un JSON lisible avec la cause
function ar_shutdown()
{
    if (!empty($GLOBALS['ar_sent'])) {
        return;
    }
    $e = error_get_last();
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $msg = 'Erreur PHP interne dans scan.php';
    if ($e) {
        $msg .= ' : ' . $e['message'] . ' (' . basename($e['file']) . ':' . $e['line'] . ')';
    }
    echo json_encode(array('ok' => false, 'error' => $msg));
}
register_shutdown_function('ar_shutdown');

if (!isset($_SESSION['mikhmon'])) {
    header('HTTP/1.1 401 Unauthorized');
    ar_json(array('ok' => false, 'error' => 'Session expiree. Reconnectez-vous.'));
}

$token = isset($_SESSION['ar_token']) ? $_SESSION['ar_token'] : '';
if ($token === '' || !isset($_POST['token']) || $_POST['token'] !== $token) {
    header('HTTP/1.1 403 Forbidden');
    ar_json(array('ok' => false, 'error' => 'Jeton de securite invalide. Rechargez la page.'));
}

// la session n'a plus besoin d'etre verrouillee (les scans peuvent durer plusieurs secondes)
session_write_close();

require_once dirname(__FILE__) . '/../lib/routeros_api.class.php';

/* ---------- utilitaires ---------- */

function ar_ip2f($ip)
{
    return (float) sprintf('%u', ip2long($ip));
}

function ar_is_private($ip)
{
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return false;
    }
    $v = ar_ip2f($ip);
    $ranges = array(
        array('10.0.0.0', '10.255.255.255'),
        array('172.16.0.0', '172.31.255.255'),
        array('192.168.0.0', '192.168.255.255'),
        array('100.64.0.0', '100.127.255.255'),
    );
    foreach ($ranges as $r) {
        if ($v >= ar_ip2f($r[0]) && $v <= ar_ip2f($r[1])) {
            return true;
        }
    }
    return false;
}

function ar_clean($s, $max = 64)
{
    $s = preg_replace('/[^\x20-\x7E]/', '', (string) $s);
    return substr($s, 0, $max);
}

/* sous-reseaux /24 de la machine qui heberge Mikhmon */
function ar_local_subnets()
{
    $ips = array();
    if (!empty($_SERVER['SERVER_ADDR'])) {
        $ips[] = $_SERVER['SERVER_ADDR'];
    }
    $h = @gethostname();
    if ($h) {
        $l = @gethostbynamel($h);
        if ($l) {
            foreach ($l as $i) {
                $ips[] = $i;
            }
        }
    }
    $out = array();
    foreach (array_unique($ips) as $ip) {
        if (!ar_is_private($ip)) {
            continue;
        }
        $p = explode('.', $ip);
        $c = $p[0] . '.' . $p[1] . '.' . $p[2] . '.0/24';
        $out[$c] = $c;
    }
    return array_slice(array_values($out), 0, 4);
}

/* "192.168.100.0/24" -> liste d'IP hotes (prefixe 22 a 30, reseaux prives uniquement) */
function ar_expand_cidr($cidr)
{
    if (!preg_match('/^(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})\/(\d{1,2})$/', trim($cidr), $m)) {
        return false;
    }
    $base = $m[1] . '.' . $m[2] . '.' . $m[3] . '.' . $m[4];
    $p = (int) $m[5];
    if ($p < 22 || $p > 30 || !ar_is_private($base)) {
        return false;
    }
    $count = 1 << (32 - $p);
    $low = ((int) $m[3]) * 256 + (int) $m[4];
    $start = $low - ($low % $count);
    $ips = array();
    for ($i = $start + 1; $i < $start + $count - 1; $i++) {
        $ips[] = $m[1] . '.' . $m[2] . '.' . ($i >> 8) . '.' . ($i & 255);
    }
    return $ips;
}

/* test parallele d'un port TCP sur une liste d'IP */
function ar_probe_port($ips, $port, $timeout)
{
    $open = array();
    foreach (array_chunk($ips, 30) as $chunk) {
        if (microtime(true) > $GLOBALS['ar_deadline']) {
            break;
        }
        $pending = array();
        foreach ($chunk as $ip) {
            $errno = 0;
            $errstr = '';
            $s = @stream_socket_client('tcp://' . $ip . ':' . $port, $errno, $errstr, 0, STREAM_CLIENT_ASYNC_CONNECT | STREAM_CLIENT_CONNECT);
            if ($s) {
                stream_set_blocking($s, 0);
                $pending[$ip] = $s;
            }
        }
        $all = $pending;
        $end = microtime(true) + $timeout;
        while (count($pending) > 0) {
            $left = $end - microtime(true);
            if ($left <= 0) {
                break;
            }
            $r = null;
            $w = array_values($pending);
            $e = array_values($pending);
            $sec = (int) floor($left);
            $usec = (int) (($left - $sec) * 1000000);
            $n = @stream_select($r, $w, $e, $sec, $usec);
            if ($n === false || $n == 0) {
                break;
            }
            foreach ($pending as $ip => $s) {
                if (in_array($s, $e, true)) {
                    unset($pending[$ip]);
                } elseif (in_array($s, $w, true)) {
                    unset($pending[$ip]);
                    if (@stream_socket_get_name($s, true)) {
                        $open[] = $ip;
                    }
                }
            }
        }
        foreach ($all as $s) {
            @fclose($s);
        }
    }
    return $open;
}

/* Fait resoudre l'ARP pour chaque IP (paquet UDP, sans connexion : fermeture instantanee) */
function ar_nudge($ips)
{
    foreach ($ips as $ip) {
        $en = 0;
        $es = '';
        $s = @stream_socket_client('udp://' . $ip . ':9', $en, $es, 0.05);
        if ($s) {
            @fwrite($s, "\x00");
            @fclose($s);
        }
        if (microtime(true) > $GLOBALS['ar_deadline']) {
            break;
        }
    }
}

/* IP des voisins deja connus de la machine (table ARP) */
function ar_arp_ips()
{
    $txt = '';
    if (@is_readable('/proc/net/arp')) {
        $txt .= @file_get_contents('/proc/net/arp');
    }
    if (function_exists('shell_exec')) {
        $cmd = (stripos(PHP_OS, 'win') === 0) ? 'arp -a' : 'arp -an';
        $out = @shell_exec($cmd);
        if ($out) {
            $txt .= "\n" . $out;
        }
    }
    $ips = array();
    if ($txt !== '' && preg_match_all('/\b(\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3})\b/', $txt, $m)) {
        $ips = array_unique($m[1]);
    }
    return $ips;
}

/* ---------- MNDP (MikroTik Neighbor Discovery, UDP 5678) ---------- */

function ar_mndp_parse($b)
{
    $len = strlen($b);
    $o = 4; // en-tete (2 octets) + numero de sequence (2 octets)
    $d = array();
    while ($o + 4 <= $len) {
        $t = unpack('n', substr($b, $o, 2));
        $l = unpack('n', substr($b, $o + 2, 2));
        $t = $t[1];
        $l = $l[1];
        $o += 4;
        if ($o + $l > $len) {
            break;
        }
        $v = substr($b, $o, $l);
        $o += $l;
        switch ($t) {
            case 1:
                if ($l == 6) {
                    $d['mac'] = strtoupper(implode(':', str_split(bin2hex($v), 2)));
                }
                break;
            case 5:
                $d['identity'] = ar_clean($v);
                break;
            case 7:
                $d['version'] = ar_clean($v, 32);
                break;
            case 8:
                $d['platform'] = ar_clean($v, 32);
                break;
            case 12:
                $d['board'] = ar_clean($v, 32);
                break;
            case 17:
                if ($l == 4) {
                    $d['ip'] = ord($v[0]) . '.' . ord($v[1]) . '.' . ord($v[2]) . '.' . ord($v[3]);
                }
                break;
        }
    }
    if (isset($d['mac']) || isset($d['identity'])) {
        return $d;
    }
    return null;
}

/* ouvre la socket MNDP et envoie la requete (les reponses s'accumulent pendant la suite du scan) */
function ar_mndp_open($subnets)
{
    if (!function_exists('socket_create')) {
        return null;
    }
    $s = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
    if (!$s) {
        return null;
    }
    @socket_set_option($s, SOL_SOCKET, SO_REUSEADDR, 1);
    @socket_set_option($s, SOL_SOCKET, SO_BROADCAST, 1);
    if (!@socket_bind($s, '0.0.0.0', 5678)) {
        @socket_close($s);
        return null;
    }
    // meme requete que Winbox : 4 octets nuls en broadcast
    $probe = "\x00\x00\x00\x00";
    @socket_sendto($s, $probe, 4, 0, '255.255.255.255', 5678);
    foreach ($subnets as $c) {
        $p = explode('.', $c);
        @socket_sendto($s, $probe, 4, 0, $p[0] . '.' . $p[1] . '.' . $p[2] . '.255', 5678);
    }
    return $s;
}

/* lit les reponses MNDP pendant $listen secondes puis ferme la socket */
function ar_mndp_collect($s, $listen)
{
    $found = array();
    if (!$s) {
        return $found;
    }
    $end = microtime(true) + $listen;
    while (microtime(true) < $end) {
        $r = array($s);
        $w = null;
        $e = null;
        $left = $end - microtime(true);
        $n = @socket_select($r, $w, $e, 0, (int) max(10000, min(500000, $left * 1000000)));
        if ($n === false) {
            break;
        }
        if ($n < 1) {
            continue;
        }
        $buf = '';
        $from = '';
        $port = 0;
        $len = @socket_recvfrom($s, $buf, 2048, 0, $from, $port);
        if (!$len || $len < 8) {
            continue;
        }
        $d = ar_mndp_parse($buf);
        if ($d === null) {
            continue;
        }
        if (empty($d['ip'])) {
            $d['ip'] = $from;
        }
        if (filter_var($d['ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $found[$d['ip']] = $d;
        }
    }
    @socket_close($s);
    return $found;
}

/* ---------- ecriture dans include/config.php ---------- */

function ar_q($v)
{
    $v = str_replace(array("\r", "\n"), '', (string) $v);
    return str_replace(array('\\', "'"), array('\\\\', "\\'"), $v);
}

function ar_field($v, $max = 64)
{
    // retire les caracteres qui servent de separateurs dans config.php
    $v = preg_replace('/[^\x20-\x7E]/', '', (string) $v);
    $v = preg_replace('/[%^&*()=@|#!<>\'"\\\\]/', '', $v);
    return trim(substr($v, 0, $max));
}

function ar_existing_sessions($cfg)
{
    $names = array();
    $c = @file_get_contents($cfg);
    if ($c !== false && preg_match_all('/\$data\[\'([^\']+)\'\]/', $c, $m)) {
        $names = $m[1];
    }
    return $names;
}

/* ---------- actions ---------- */

$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action === 'scan') {
    $subnets = ar_local_subnets();
    $ranges = $subnets;
    $custom = isset($_POST['range']) ? trim($_POST['range']) : '';
    if ($custom !== '') {
        $ranges = array();
        foreach (preg_split('/[\s,;]+/', $custom) as $c) {
            if ($c === '') {
                continue;
            }
            if (ar_expand_cidr($c) === false) {
                ar_json(array('ok' => false, 'error' => 'Plage invalide : ' . ar_clean($c, 40) . ' (format 192.168.88.0/24, reseau prive, prefixe /22 a /30).'));
            }
            $ranges[] = $c;
        }
    }
    if (count($ranges) == 0) {
        ar_json(array('ok' => false, 'error' => 'Impossible de detecter le reseau local du serveur Mikhmon. Saisissez une plage (ex. 192.168.88.0/24) ou entrez l\'IP du routeur manuellement.'));
    }

    $devices = array();
    $mndpSock = ar_mndp_open($ranges);

    $ips = array();
    $edges = array();
    foreach ($ranges as $c) {
        $x = ar_expand_cidr($c);
        if ($x) {
            $ips = array_merge($ips, $x);
            $edges[] = $x[0];
            $edges[] = $x[count($x) - 1];
        }
    }
    $ips = array_slice(array_unique($ips), 0, 1024);
    $inRange = array_flip($ips);

    // 1) on force la resolution ARP, 2) on lit les voisins connus, 3) on teste le port API sur ceux-la
    ar_nudge($ips);
    $mndp = ar_mndp_collect($mndpSock, 1.5);
    if (!$mndpSock) {
        usleep(1200000);
    }
    foreach ($mndp as $ip => $d) {
        $d['via'] = array('mndp');
        $devices[$ip] = $d;
    }
    $cand = array();
    foreach (ar_arp_ips() as $ip) {
        if (isset($inRange[$ip]) && substr($ip, -4) != '.255') {
            $cand[$ip] = $ip;
        }
    }
    foreach ($edges as $ip) {
        $cand[$ip] = $ip;
    }
    foreach ($devices as $ip => $d) {
        $cand[$ip] = $ip;
    }
    $cand = array_slice(array_values($cand), 0, 120);
    $open = ar_probe_port($cand, 8728, 0.7);
    foreach ($open as $ip) {
        if (!isset($devices[$ip])) {
            $devices[$ip] = array('ip' => $ip, 'via' => array());
        }
        $devices[$ip]['api'] = true;
        $devices[$ip]['via'][] = 'api';
    }

    $list = array();
    foreach ($devices as $ip => $d) {
        $list[] = array(
            'ip' => $ip,
            'identity' => isset($d['identity']) ? $d['identity'] : '',
            'mac' => isset($d['mac']) ? $d['mac'] : '',
            'board' => isset($d['board']) ? $d['board'] : '',
            'version' => isset($d['version']) ? $d['version'] : '',
            'platform' => isset($d['platform']) ? $d['platform'] : '',
            'api' => !empty($d['api']),
            'via' => $d['via'],
        );
    }
    usort($list, 'ar_cmp_ip');
    ar_json(array('ok' => true, 'ranges' => $ranges, 'devices' => $list, 'mndp' => function_exists('socket_create'), 'probed' => count($cand)));
}

function ar_cmp_ip($a, $b)
{
    $x = ar_ip2f($a['ip']);
    $y = ar_ip2f($b['ip']);
    if ($x == $y) {
        return 0;
    }
    return ($x < $y) ? -1 : 1;
}

if ($action === 'connect') {
    $ip = isset($_POST['ip']) ? trim($_POST['ip']) : '';
    $user = isset($_POST['user']) ? $_POST['user'] : '';
    $pass = isset($_POST['pass']) ? $_POST['pass'] : '';
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        ar_json(array('ok' => false, 'error' => 'Adresse IP invalide.'));
    }
    if ($user === '') {
        ar_json(array('ok' => false, 'error' => 'Saisissez le nom d\'utilisateur du routeur.'));
    }

    $API = new RouterosAPI();
    $API->debug = false;
    $API->attempts = 1;
    $API->delay = 0;
    $API->timeout = 4;
    if (!$API->connect($ip, $user, $pass)) {
        ar_json(array('ok' => false, 'error' => 'Connexion refusee par ' . $ip . '. Verifiez le nom d\'utilisateur / mot de passe et que le service API (port 8728) est active : /ip service enable api'));
    }

    $r = $API->comm('/system/identity/print');
    $identity = (isset($r[0]['name'])) ? $r[0]['name'] : '';
    $r = $API->comm('/system/resource/print');
    $version = (isset($r[0]['version'])) ? $r[0]['version'] : '';
    $board = (isset($r[0]['board-name'])) ? $r[0]['board-name'] : '';
    $servers = $API->comm('/ip/hotspot/print');
    $profiles = $API->comm('/ip/hotspot/profile/print');
    $API->disconnect();

    $hsName = '';
    $iface = '';
    $dns = '';
    $hasHotspot = false;
    if (is_array($servers) && isset($servers[0]['name'])) {
        $hasHotspot = true;
        $srv = $servers[0];
        foreach ($servers as $cand) {
            if (isset($cand['disabled']) && $cand['disabled'] == 'false') {
                $srv = $cand;
                break;
            }
        }
        $hsName = $srv['name'];
        $iface = isset($srv['interface']) ? $srv['interface'] : '';
        $pname = isset($srv['profile']) ? $srv['profile'] : '';
        if (is_array($profiles)) {
            foreach ($profiles as $p) {
                if (isset($p['name']) && $p['name'] == $pname) {
                    if (!empty($p['dns-name'])) {
                        $dns = $p['dns-name'];
                    } elseif (!empty($p['hotspot-address'])) {
                        $dns = $p['hotspot-address'];
                    }
                    break;
                }
            }
        }
    }
    if ($hsName === '') {
        $hsName = $identity;
    }
    if ($dns === '') {
        $dns = $ip;
    }

    // nom de session : lettres, chiffres et tirets (Mikhmon refuse "_" et les symboles)
    $cfg = dirname(__FILE__) . '/../include/config.php';
    if (!is_writable($cfg)) {
        ar_json(array('ok' => false, 'error' => 'include/config.php n\'est pas modifiable par le serveur (droits d\'ecriture).'));
    }
    $base = trim(preg_replace('/[^A-Za-z0-9\-]+/', '-', $identity), '-');
    if ($base === '') {
        $base = 'routeur';
    }
    $base = substr($base, 0, 30);
    $taken = array_map('strtolower', ar_existing_sessions($cfg));
    $taken[] = 'mikhmon';
    $name = $base;
    $i = 2;
    while (in_array(strtolower($name), $taken)) {
        $name = $base . '-' . $i;
        $i++;
    }

    $n = $name;
    $line = "\n\$data['" . $n . "'] = array ('1'=>'" . $n . "!" . ar_q($ip) . "',"
        . "'" . $n . "@|@" . ar_q($user) . "',"
        . "'" . $n . "#|#" . ar_q(encrypt($pass)) . "',"
        . "'" . $n . "%" . ar_q(ar_field($hsName)) . "',"
        . "'" . $n . "^" . ar_q(ar_field($dns)) . "',"
        . "'" . $n . "&CFA',"
        . "'" . $n . "*10',"
        . "'" . $n . "(" . ar_q(ar_field($iface, 32)) . "',"
        . "'" . $n . ")',"
        . "'" . $n . "=10',"
        . "'" . $n . "@!@enable');";

    if (@file_put_contents($cfg, $line, FILE_APPEND | LOCK_EX) === false) {
        ar_json(array('ok' => false, 'error' => 'Ecriture dans include/config.php impossible.'));
    }

    ar_json(array(
        'ok' => true,
        'session' => $name,
        'ip' => $ip,
        'identity' => ar_clean($identity),
        'hotspot' => ar_clean($hsName),
        'dns' => ar_clean($dns),
        'iface' => ar_clean($iface, 32),
        'version' => ar_clean($version, 32),
        'board' => ar_clean($board, 32),
        'hasHotspot' => $hasHotspot,
        'currency' => 'CFA',
        'livereport' => 'enable'
    ));
}

ar_json(array('ok' => false, 'error' => 'Action inconnue.'));
