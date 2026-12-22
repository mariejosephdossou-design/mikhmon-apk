<?php $cur = $GLOBALS['langid']; ?>
<span class="lang-switch" role="group" aria-label="Langue / Language">
<?php foreach (array('fr'=>'FR','en'=>'EN') as $k=>$v) { ?>
<a href="?<?= htmlspecialchars(http_build_query(array_merge($_GET, array('setlang'=>$k)))) ?>" class="<?= $cur==$k?'on':'' ?>"><?= $v ?></a>
<?php } ?>
</span>
