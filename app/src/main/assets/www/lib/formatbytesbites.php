<?php
// RouterOS >= 7.10 renvoie les dates en yyyy-mm-dd : retour au format mmm/dd/yyyy
function legacydate($d){
  if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $x)) {
    $m = array('jan','feb','mar','apr','may','jun','jul','aug','sep','oct','nov','dec');
    return $m[$x[2]-1].'/'.$x[3].'/'.$x[1];
  }
  return $d;
}

// Ventes : lit les enregistrements mmm/dd/yyyy ET yyyy-mm-dd (ancien Mikhmon ROS7)
function salesdata($API, $key, $val, $props = '') {
  $m = array('jan','feb','mar','apr','may','jun','jul','aug','sep','oct','nov','dec');
  $vals = array($val);
  if ($key == '?source' && preg_match('#^([a-z]{3})/(\d{2})/(\d{4})$#', $val, $x)) {
    $i = array_search($x[1], $m);
    if ($i !== false) { $vals[] = $x[3].'-'.sprintf('%02d', $i + 1).'-'.$x[2]; }
  }
  if ($key == '?owner' && preg_match('/^([a-z]{3})(\d{4})$/', $val, $x)) {
    $i = array_search($x[1], $m);
    if ($i !== false) { $vals[] = sprintf('%02d', $i + 1).$x[2]; }
  }
  $out = array();
  foreach ($vals as $v) {
    $q = array($key => "$v");
    if ($props != '') { $q['.proplist'] = $props; }
    $r = $API->comm("/system/script/print", $q);
    if (!is_array($r) || isset($r['!trap'])) { continue; }
    foreach ($r as $row) {
      if (isset($row['name'])) {
        $p = explode("-|-", $row['name']);
        $p[0] = legacydate($p[0]);
        $row['name'] = implode("-|-", $p);
      }
      $out[] = $row;
    }
  }
  return $out;
}

// function  format bytes
function formatBytes($size, $decimals = 0){
$unit = array(
'0' => 'Byte',
'1' => 'KiB',
'2' => 'MiB',
'3' => 'GiB',
'4' => 'TiB',
'5' => 'PiB',
'6' => 'EiB',
'7' => 'ZiB',
'8' => 'YiB'
);

for($i = 0; $size >= 1024 && $i <= count($unit); $i++){
$size = $size/1024;
}

return round($size, $decimals).' '.$unit[$i];
}

// function  format bytes2
function formatBytes2($size, $decimals = 0){
$unit = array(
'0' => 'Byte',
'1' => 'KB',
'2' => 'MB',
'3' => 'GB',
'4' => 'TB',
'5' => 'PB',
'6' => 'EB',
'7' => 'ZB',
'8' => 'YB'
);

for($i = 0; $size >= 1000 && $i <= count($unit); $i++){
$size = $size/1000;
}

return round($size, $decimals).''.$unit[$i];
}


// function  format bites
function formatBites($size, $decimals = 0){
$unit = array(
'0' => 'bps',
'1' => 'kbps',
'2' => 'Mbps',
'3' => 'Gbps',
'4' => 'Tbps',
'5' => 'Pbps',
'6' => 'Ebps',
'7' => 'Zbps',
'8' => 'Ybps'
);

for($i = 0; $size >= 1000 && $i <= count($unit); $i++){
$size = $size/1000;
}

return round($size, $decimals).' '.$unit[$i];
}
?>