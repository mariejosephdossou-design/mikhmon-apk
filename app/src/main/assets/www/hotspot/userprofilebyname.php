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
// hide all error
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
} else {


  if (substr($userprofile, 0, 1) == "*") {
    $userprofile = $userprofile;
  } elseif (substr($userprofile, 0, 1) != "") {
    $getprofile = $API->comm("/ip/hotspot/user/profile/print", array(
      "?name" => "$userprofile",
    ));
    $userprofile = $getprofile[0]['.id'];
    if ($userprofile == "") {
      echo "<b>User Profile not found</b>";
    }
  }

  $getpool = $API->comm("/ip/pool/print");

  $getprofile = $API->comm("/ip/hotspot/user/profile/print", array(
    "?.id" => "$userprofile"
  ));
  $profiledetalis = $getprofile[0];
  $pid = $profiledetalis['.id'];
  $pname = $profiledetalis['name'];
  $psharedu = $profiledetalis['shared-users'];
  $pratelimit = $profiledetalis['rate-limit'];
  $ponlogin = $profiledetalis['on-login'];
  $ppool = $profiledetalis['address-pool'];
  $sparent = $profiledetalis['parent-queue'];

  if(empty($ppool)){$ppool = "none";}
  if(empty($sparent)){$sparent = "none";}

  $getexpmode = explode(",", $ponlogin)[1];
  $exp_label = array("rem" => $_exp_remove, "ntf" => $_exp_notice, "remc" => $_exp_remove_record, "ntfc" => $_exp_notice_record);

  if ($getexpmode == "rem") {
    $getexpmodet = "Remove";
  } elseif ($getexpmode == "ntf") {
    $getexpmodet = "Notice";
  } elseif ($getexpmode == "remc") {
    $getexpmodet = "Remove & Record";
  } elseif ($getexpmode == "ntfc") {
    $getexpmodet = "Notice & Record";
  } else {
    $getexpmode = "0";
    $getexpmodet = "None";
  }

  $getprice = explode(",", $ponlogin)[2];
  if ($getprice == "0") {
    $getprice = "";
  } else {
    $getprice = $getprice;
  }

  $getsprice = explode(",", $ponlogin)[4];
  if ($getsprice == "0") {
    $getsprice = "";
  } else {
    $getsprice = $getsprice;
  }

  $getvalid = explode(",", $ponlogin)[3];

  $getgracep = explode(",", $ponlogin)[4];

  $getlocku = explode(",", $ponlogin)[6];
  if ($getlocku == "") {
    $getlocku = "Disable";
  } else {
    $getlocku = $getlocku;
  }

  $getallqueue = $API->comm("/queue/simple/print", array(
    "?dynamic" => "false",
  ));

  $srvlist = $API->comm("/ip/hotspot/print");

  // --- Paramètres de génération des tickets stockés dans le profil (champ n°7 de on-login) ---
  $g_server = "all"; $g_user = "up"; $g_userl = "4"; $g_prefix = "";
  $g_char = "lower"; $g_time = ""; $g_data = ""; $g_mbgb = "1048576"; $g_comment = "";
  $g_raw = explode(",", $ponlogin);
  $g_raw = isset($g_raw[7]) ? $g_raw[7] : "";
  if (substr_count($g_raw, "~") == 8) {
    $g_p = explode("~", $g_raw);
    if ($g_p[0] != "") { $g_server = $g_p[0]; }
    if ($g_p[1] == "vc" || $g_p[1] == "up") { $g_user = $g_p[1]; }
    if ($g_p[2] != "") { $g_userl = $g_p[2]; }
    $g_prefix = $g_p[3];
    if ($g_p[4] != "") { $g_char = $g_p[4]; }
    $g_time = $g_p[5];
    $g_data = $g_p[6];
    if ($g_p[7] == "1073741824") { $g_mbgb = "1073741824"; }
    $g_comment = $g_p[8];
  }

  $getmonexpired = $API->comm("/system/scheduler/print", array(
    "?name" => "$pname",
  ));
  $monexpired = $getmonexpired[0];
  $monid = $monexpired['.id'];
	$pmon = $monexpired['name'];
	$chkpmon = $monexpired['disabled'];
	if(empty($pmon) || $chkpmon == "true"){$moncolor = "text-orange";}else{$moncolor = "text-green";}

  if (isset($_POST['name'])) {
    $name = (preg_replace('/\s+/', '-',$_POST['name']));
    $sharedusers = ($_POST['sharedusers']);
    $ratelimit = ($_POST['ratelimit']);
    $expmode = ($_POST['expmode']);
    $validity = ($_POST['validity']);
    $graceperiod = ($_POST['graceperiod']);
    $getprice = ($_POST['price']);
    $getsprice = ($_POST['sprice']);
    $addrpool = ($_POST['ppool']);
    if ($getprice == "") {
      $price = "0";
    } else {
      $price = $getprice;
    }
    if ($getsprice == "") {
      $sprice = "0";
    } else {
      $sprice = $getsprice;
    }
    $getlock = ($_POST['lockunlock']);
    if ($getlock == "Enable") {
      $lock = '; [:local mac $"mac-address"; /ip hotspot user set mac-address=$mac [find where name=$user]]';
    } else {
      $lock = "";
    }

    // --- Paramètres de génération des tickets (déplacés depuis generateuser.php) ---
    $gsrv = preg_replace('/[^A-Za-z0-9 _.\-]/', '', $_POST['server']);
    if ($gsrv == "") { $gsrv = "all"; }
    $guser = ($_POST['user'] == "vc") ? "vc" : "up";
    $guserl = (int)$_POST['userl'];
    if ($guserl < 3 || $guserl > 8) { $guserl = 4; }
    $gprefix = preg_replace('/[^A-Za-z0-9_.\-]/', '', $_POST['prefix']);
    $gchar = preg_replace('/[^a-z0-9]/', '', $_POST['char']);
    if ($gchar == "") { $gchar = "lower"; }
    $gtime = preg_replace('/[^A-Za-z0-9]/', '', $_POST['timelimit']);
    $gdata = preg_replace('/[^0-9]/', '', $_POST['datalimit']);
    $gmbgb = ($_POST['mbgb'] == "1073741824") ? "1073741824" : "1048576";
    $gcomment = preg_replace('/[^A-Za-z0-9 _.\-]/', '', $_POST['adcomment']);
    // format stocké dans on-login (champ n°7) : sans virgule, séparé par ~
    $gen = $gsrv.'~'.$guser.'~'.$guserl.'~'.$gprefix.'~'.$gchar.'~'.$gtime.'~'.$gdata.'~'.$gmbgb.'~'.$gcomment;

    $randstarttime = "0".rand(1,5).":".rand(10,59).":".rand(10,59);
    $randinterval = "00:02:".rand(10,59);

    $parent = ($_POST['parent']);

    $record = '; :local mac $"mac-address"; :local time [/system clock get time ]; /system script add name="$date-|-$time-|-$user-|-'.$price.'-|-$address-|-$mac-|-' . $validity . '-|-'.$name.'-|-$comment" owner="$month$year" source="$date" comment="mikhmon"';
    
    $onlogin = ':put (",'.$expmode.',' . $price . ',' . $validity . ','.$sprice.',,' . $getlock . ',' . $gen . ',"); {:local comment [ /ip hotspot user get [/ip hotspot user find where name="$user"] comment]; :local ucode [:pic $comment 0 2]; :if ($ucode = "vc" or $ucode = "up" or $comment = "") do={ :local date [ /system clock get date ]; /sys sch add name="$user" disable=no start-date=$date interval="' . $validity . '"; :if ([:pick $date 4 5] = "-") do={:local mn ("jan","feb","mar","apr","may","jun","jul","aug","sep","oct","nov","dec"); :local mi [:find ("01","02","03","04","05","06","07","08","09","10","11","12") [:pick $date 5 7]]; :set date ([:pick $mn $mi] . "/" . [:pick $date 8 10] . "/" . [:pick $date 0 4]); }; :local year [ :pick $date 7 11 ];:local month [ :pick $date 0 3 ]; :delay 5s; :local exp [ /sys sch get [ /sys sch find where name="$user" ] next-run]; :if ([:pick $exp 4 5] = "-") do={:local tm [:pick $exp 11 19]; :local mn ("jan","feb","mar","apr","may","jun","jul","aug","sep","oct","nov","dec"); :local mi [:find ("01","02","03","04","05","06","07","08","09","10","11","12") [:pick $exp 5 7]]; :set exp ([:pick $mn $mi] . "/" . [:pick $exp 8 10] . "/" . [:pick $exp 0 4]); :set exp ($exp . " " . $tm);}; :local getxp [:len $exp]; :if ($getxp = 15) do={ :local d [:pic $exp 0 6]; :local t [:pic $exp 7 16]; :local s ("/"); :local exp ("$d$s$year $t"); /ip hotspot user set comment="$exp" [find where name="$user"];}; :if ($getxp = 8) do={ /ip hotspot user set comment="$date $exp" [find where name="$user"];}; :if ($getxp > 15) do={ /ip hotspot user set comment="$exp" [find where name="$user"];};:delay 5s; /sys sch remove [find where name="$user"]';
    

    if ($expmode == "rem") {
      $onlogin = $onlogin . $lock . "}}";
      $mode = "remove";
    } elseif ($expmode == "ntf") {
      $onlogin = $onlogin . $lock . "}}";
      $mode = "set limit-uptime=1s";
    } elseif ($expmode == "remc") {
      $onlogin = $onlogin . $record . $lock . "}}";
      $mode = "remove";
    } elseif ($expmode == "ntfc") {
      $onlogin = $onlogin . $record . $lock . "}}";
      $mode = "set limit-uptime=1s";
    } elseif ($expmode == "0" && $price != "") {
      $onlogin = ':put (",,' . $price . ',,,noexp,' . $getlock . ',' . $gen . ',")' . $lock;
    } else {
      $onlogin = "";
    }

    $bgservice = ':local dateint do={:local montharray ( "jan","feb","mar","apr","may","jun","jul","aug","sep","oct","nov","dec" );:local days [ :pick $d 4 6 ];:local month [ :pick $d 0 3 ];:local year [ :pick $d 7 11 ];:local monthint ([ :find $montharray $month]);:local month ($monthint + 1);:if ( [len $month] = 1) do={:local zero ("0");:return [:tonum ("$year$zero$month$days")];} else={:return [:tonum ("$year$month$days")];}}; :local timeint do={ :local hours [ :pick $t 0 2 ]; :local minutes [ :pick $t 3 5 ]; :return ($hours * 60 + $minutes) ; }; :local date [ /system clock get date ]; :if ([:pick $date 4 5] = "-") do={:local mn ("jan","feb","mar","apr","may","jun","jul","aug","sep","oct","nov","dec"); :local mi [:find ("01","02","03","04","05","06","07","08","09","10","11","12") [:pick $date 5 7]]; :set date ([:pick $mn $mi] . "/" . [:pick $date 8 10] . "/" . [:pick $date 0 4]); }; :local time [ /system clock get time ]; :local today [$dateint d=$date] ; :local curtime [$timeint t=$time] ; :foreach i in [ /ip hotspot user find where profile="'.$name.'" ] do={ :local comment [ /ip hotspot user get $i comment]; :local name [ /ip hotspot user get $i name]; :if (([:pick $comment 4 5] = "-") and ([:pick $comment 7 8] = "-") and ([:pick $comment 13 14] = ":")) do={:local tm [:pick $comment 11 19]; :local mn ("jan","feb","mar","apr","may","jun","jul","aug","sep","oct","nov","dec"); :local mi [:find ("01","02","03","04","05","06","07","08","09","10","11","12") [:pick $comment 5 7]]; :set comment ([:pick $mn $mi] . "/" . [:pick $comment 8 10] . "/" . [:pick $comment 0 4]); :set comment ($comment . " " . $tm);}; :local gettime [:pic $comment 12 20]; :if ([:pic $comment 3] = "/" and [:pic $comment 6] = "/") do={:local expd [$dateint d=$comment] ; :local expt [$timeint t=$gettime] ; :if (($expd < $today and $expt < $curtime) or ($expd < $today and $expt > $curtime) or ($expd = $today and $expt < $curtime)) do={ [ /ip hotspot user '.$mode.' $i ]; [ /ip hotspot active remove [find where user=$name] ];}}}';
    

    $API->comm("/ip/hotspot/user/profile/set", array(
			  		  /*"add-mac-cookie" => "yes",*/
      ".id" => "$pid",
      "name" => "$name",
      "address-pool" => "$addrpool",
      "rate-limit" => "$ratelimit",
      "shared-users" => "$sharedusers",
      "status-autorefresh" => "1m",
//       "transparent-proxy" => "yes",
      "on-login" => "$onlogin",
      "parent-queue" => "$parent",
    ));
    if($expmode != "0"){
    if (empty($monid)){
      $API->comm("/system/scheduler/add", array(
        "name" => "$name",
        "start-time" => "$randstarttime",
        "interval" => "$randinterval",
        "on-event" => "$bgservice",
        "disabled" => "no",
        "comment" => "Monitor Profile $name",
        ));
    }else{
    $API->comm("/system/scheduler/set", array(
      ".id" => "$monid",
      "name" => "$name",
      "start-time" => "$randstarttime",
      "interval" => "$randinterval",
      "on-event" => "$bgservice",
      "disabled" => "no",
      "comment" => "Monitor Profile $name",
      ));
    }}else{
      $API->comm("/system/scheduler/remove", array(
        ".id" => "$monid"));
    }

    echo "<script>window.location='./?user-profile=" . $pid . "&session=" . $session . "'</script>";
  }
}
?>
<div class="row">
<div class="col-8">
<div class="card">
<div class="card-header">
    <h3><i class="fa fa-edit"></i> <?= $_edit." ".$_user_profile ?> </h3>
</div>
<div class="card-body">
<form autocomplete="off" method="post" action="">
  <div>
    <a class="btn bg-warning" href="./?hotspot=user-profiles&session=<?= $session; ?>"> <i class="fa fa-close"></i> <?= $_close?></a>
    <button type="submit" name="save" class="btn bg-primary" ><i class="fa fa-save"></i> <?= $_save ?></button>
  </div>
<table class="table">
  <tr>
    <td><?= $_name ?> <i class="fa fa-ci fa-circle <?= $moncolor ?>"></i></td><td><input class="form-control" type="text" onchange="remSpace();" autocomplete="off" name="name" value="<?= $pname; ?>" required="1" autofocus></td>
  </tr>
  <tr>
    <td class="align-middle"><?= $_address_pool ?></td>
    <td>
    <select class="form-control " name="ppool">
      <option value="<?= $ppool; ?>"><?= ($ppool == "none") ? $_none : $ppool; ?></option>
      <option value="none"><?= $_none ?></option>
        <?php $TotalReg = count($getpool);
        for ($i = 0; $i < $TotalReg; $i++) {

          echo "<option>" . $getpool[$i]['name'] . "</option>";
        }
        ?>
    </select>
    </td>
  </tr>
  <tr>
    <td><?= $_shared_users ?></td><td><input class="form-control" type="text" size="4" autocomplete="off" name="sharedusers" value="<?= $psharedu; ?>" required="1"></td>
  </tr>
  <tr>
    <td><?= $_rate_limit ?></td><td><input class="form-control" type="text" name="ratelimit" autocomplete="off" value="<?= $pratelimit; ?>" placeholder="<?= $_rate_limit_example ?>" ></td>
  </tr>
  <tr>
    <td><?= $_expired_mode ?></td><td>
      <select class="form-control" onchange="RequiredV();" id="expmode" name="expmode" required="1">
        <option value="<?= $getexpmode; ?>"><?= isset($exp_label[$getexpmode]) ? $exp_label[$getexpmode] : $_none; ?></option>
        <option value="0"><?= $_none ?></option>
        <option value="rem"><?= $_exp_remove ?></option>
        <option value="ntf"><?= $_exp_notice ?></option>
        <option value="remc"><?= $_exp_remove_record ?></option>
        <option value="ntfc"><?= $_exp_notice_record ?></option>
      </select>
    </td>
  </tr>
  <tr id="validity" <?php if ($getexpmodet == "None") {echo 'style="display:none;"';}?>>
    <td><?= $_validity ?></td><td><input class="form-control" type="text" id="validi" size="4" autocomplete="off" name="validity" value="<?= $getvalid; ?>" required="1"></td>
  </tr>
  <tr>
    <td><?= $_price." ". $currency; ?></td><td><input class="form-control" type="text" min="0" name="price" value="<?= $getprice; ?>" ></td>
  </tr>
  <tr>
    <td class="align-middle"><?= $_selling_price.' '.$currency; ?></td><td><input class="form-control" type="text" size="10" min="0" name="sprice" value="<?= $getsprice; ?>" ></td>
  </tr>
  <tr>
    <td><?= $_lock_user ?></td><td>
      <select class="form-control" id="lockunlock" name="lockunlock" required="1">
        <option value="<?= $getlocku; ?>"><?= ($getlocku == "Enable") ? $_enable : $_disable; ?></option>
        <option value="Enable"><?= $_enable ?></option>
        <option value="Disable"><?= $_disable ?></option>
      </select>
    </td>
  </tr>
  <tr>
    <td class="align-middle"><?= $_parent_queue ?></td>
    <td>
    <select class="form-control " name="parent">
      <option value="<?= $sparent; ?>"><?= ($sparent == "none") ? $_none : $sparent; ?></option>
      <option value="none"><?= $_none ?></option>
        <?php $TotalReg = count($getallqueue);
        for ($i = 0; $i < $TotalReg; $i++) {

          echo "<option>" . $getallqueue[$i]['name'] . "</option>";
        }
        ?>
    </select>
    </td>
  </tr>
  <tr>
    <td colspan="2" class="align-middle"><b><i class="fa fa-ticket"></i> <?= $_ticket_gen_settings ?></b></td>
  </tr>
  <tr>
    <td class="align-middle"><?= $_server ?></td>
    <td>
      <select class="form-control " name="server" required="1">
        <option value="all"<?= ($g_server == "all") ? ' selected' : ''; ?>><?= $_all ?></option>
        <?php foreach ($srvlist as $g_s) {
          $g_sn = htmlspecialchars($g_s['name']);
          echo "<option" . (($g_s['name'] == $g_server) ? " selected" : "") . ">" . $g_sn . "</option>";
        } ?>
      </select>
    </td>
  </tr>
  <tr>
    <td class="align-middle"><?= $_user_mode ?></td><td>
      <select class="form-control " onchange="defUserl();" id="user" name="user" required="1">
        <option value="up"<?= ($g_user == "up") ? ' selected' : ''; ?>><?= $_user_pass ?></option>
        <option value="vc"<?= ($g_user == "vc") ? ' selected' : ''; ?>><?= $_user_user ?></option>
      </select>
    </td>
  </tr>
  <tr>
    <td class="align-middle"><?= $_user_length ?></td><td>
      <select class="form-control " id="userl" name="userl" required="1">
        <option>4</option>
        <option>3</option>
        <option>4</option>
        <option>5</option>
        <option>6</option>
        <option>7</option>
        <option>8</option>
      </select>
    </td>
  </tr>
  <tr>
    <td class="align-middle"><?= $_prefix ?></td><td><input class="form-control " type="text" size="6" maxlength="6" autocomplete="off" name="prefix" value="<?= htmlspecialchars($g_prefix); ?>"></td>
  </tr>
  <tr>
    <td class="align-middle"><?= $_character ?></td><td>
      <select class="form-control " name="char" required="1">
        <option id="lower" style="display:block;" value="lower"><?= $_random ?> abcd</option>
        <option id="upper" style="display:block;" value="upper"><?= $_random ?> ABCD</option>
        <option id="upplow" style="display:block;" value="upplow"><?= $_random ?> aBcD</option>
        <option id="lower1" style="display:none;" value="lower"><?= $_random ?> abcd2345</option>
        <option id="upper1" style="display:none;" value="upper"><?= $_random ?> ABCD2345</option>
        <option id="upplow1" style="display:none;" value="upplow"><?= $_random ?> aBcD2345</option>
        <option id="mix" style="display:block;" value="mix"><?= $_random ?> 5ab2c34d</option>
        <option id="mix1" style="display:block;" value="mix1"><?= $_random ?> 5AB2C34D</option>
        <option id="mix2" style="display:block;" value="mix2"><?= $_random ?> 5aB2c34D</option>
        <option id="num" style="display:none;" value="num"><?= $_random ?> 1234</option>
      </select>
    </td>
  </tr>
  <tr>
    <td class="align-middle"><?= $_time_limit ?></td><td><input class="form-control " type="text" size="4" autocomplete="off" name="timelimit" value="<?= htmlspecialchars($g_time); ?>"></td>
  </tr>
  <tr>
    <td class="align-middle"><?= $_data_limit ?></td><td>
      <div class="input-group">
        <div class="input-group-10 col-box-9">
          <input class="group-item group-item-l" type="number" min="0" max="9999" name="datalimit" value="<?= htmlspecialchars($g_data); ?>">
        </div>
        <div class="input-group-2 col-box-3">
          <select style="padding:4.2px;" class="group-item group-item-r" name="mbgb" required="1">
            <option value="1048576"<?= ($g_mbgb == "1048576") ? ' selected' : ''; ?>>MB</option>
            <option value="1073741824"<?= ($g_mbgb == "1073741824") ? ' selected' : ''; ?>>GB</option>
          </select>
        </div>
      </div>
    </td>
  </tr>
  <tr>
    <td class="align-middle"><?= $_comment ?></td><td><input class="form-control " type="text" title="No special characters" id="comment" autocomplete="off" name="adcomment" value="<?= htmlspecialchars($g_comment); ?>"></td>
  </tr>
</table>
</form>
</div>
</div>
</div>
<div class="col-4">
  <div class="card">
    <div class="card-header">
      <h3><i class="fa fa-book"></i> <?= $_readme ?></h3>
    </div>
    <div class="card-body">
<table class="table">
    <tr>
    <td colspan="2">
      <p style="padding:0px 5px;">
        <?= $_details_user_profile ?>
      </p>
      <p style="padding:0px 5px;">
        <?= $_format_validity ?>
      </p>
    </td>
  </tr>
</table>
</div>
</div>
</div>
</div>
<script type="text/javascript">
// Applique les valeurs enregistrées (mode utilisateur, longueur, caractères) une fois mikhmon.js chargé
window.addEventListener('load', function () {
  var gu = "<?= $g_user; ?>", gc = "<?= $g_char; ?>", gl = "<?= $g_userl; ?>";
  document.getElementById("user").value = gu;
  defUserl();
  var cid = gc;
  if (gu == "vc" && (gc == "lower" || gc == "upper" || gc == "upplow")) { cid = gc + "1"; }
  var el = document.getElementById(cid);
  if (el) { el.selected = true; }
  document.getElementById("userl").value = gl;
});
</script>
