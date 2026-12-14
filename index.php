<?php header('Cache-Control: no-store'); require __DIR__ . '/lib.php'; if (isset($_GET['admin'])) { require __DIR__ . '/admin.php'; exit; } $u = ui();
$uo = usersOn() && empty($_SESSION['a']); $me = $uo ? me() : false; $gate = $uo && !$me; $lg = logo_url();
$q = null; if ($me) { try { $q = quota($me); } catch (Throwable $e) { $q = null; } } ?>
<!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><title><?= hs($u['title']) ?></title>
<?php if ($lg): ?><link rel=icon href="<?= hs($lg) ?>"><link rel=apple-touch-icon href="<?= hs($lg) ?>"><?php endif ?>
<link rel=stylesheet href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"><?= uicss() ?>
<div class=top><div class=brand><?= $lg ? '<img class=lg src="' . hs($lg) . '" alt="">' : '<span class="lg ini">' . hs(mb_strtoupper(mb_substr($u['title'], 0, 1))) . '</span>' ?><h1><?= hs($u['title']) ?></h1></div>
<?php if ($gate): ?>
<form class=lgn onsubmit="return lgin(event)"><h2>লগইন করুন</h2><p class=mu>অ্যাডমিনের দেওয়া ইউজারনেম ও পাসওয়ার্ড দিন</p>
<input id=lu placeholder="ইউজারনেম" autocomplete=username autocapitalize=off><input id=lp type=password placeholder="পাসওয়ার্ড" autocomplete=current-password>
<button>লগইন</button><p id=m<?= !empty($GLOBALS['dberr']) ? ' class=er' : '' ?>><?= !empty($GLOBALS['dberr']) ? 'ডাটাবেজে সংযোগ হচ্ছে না, অ্যাডমিনকে জানান' : '' ?></p></form></div>
<?php else: ?>
<?php if ($me): ?><div class=qp><div class=qh><b>👤 <?= hs($me['username']) ?></b><button class=ghost onclick="lo()">লগআউট</button></div>
<div class=qb><i id=qf></i></div><p id=qt></p></div><?php endif ?>
<div class=bar><div class=inw><span class=li><svg viewBox="0 0 24 24" width=22 height=22 fill=none stroke=currentColor stroke-width=2 stroke-linecap=round stroke-linejoin=round><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></span><input id=u placeholder="TeraBox লিংক পেস্ট করুন" autocomplete=off oninput="sx()" onfocus="this.select()" onkeydown="if(event.key==='Enter')st()"><button class=cx id=cx hidden onclick="clr()" aria-label="লিংক মুছুন"><svg viewBox="0 0 24 24" width=16 height=16 fill=none stroke=currentColor stroke-width=3 stroke-linecap=round><path d="M6 6l12 12M18 6 6 18"/></svg></button></div><button class=ghost onclick="ps()">📋 পেস্ট করুন</button><button onclick="st()">খুলুন</button></div>
<p id=m></p></div>
<div id=cur class=fh hidden></div><div id=bcw></div>
<div id=ls></div><div id=pl hidden></div>
<?php endif ?>
<?php $pc = popcfg(); if ($pc['on'] && $pc['items']): ?>
<div id=pop class=pop hidden><div class=pc role=dialog aria-modal=true>
<button class=px onclick="pcl()" aria-label="বন্ধ করুন"><svg viewBox="0 0 24 24" width=22 height=22 fill=none stroke=currentColor stroke-width=3 stroke-linecap=round><path d="M6 6l12 12M18 6 6 18"/></svg></button>
<div class=pi0><?= popicon('telegram', 26) ?></div>
<h2><?= htmlspecialchars($pc['title']) ?></h2><i class=pln></i>
<div class=pd><?php foreach (preg_split('/\n{2,}/', str_replace("\r", '', trim($pc['desc']))) as $para) if (trim($para) !== '') echo '<p>' . nl2br(htmlspecialchars($para)) . '</p>'; ?></div>
<div class=pg><?php foreach ($pc['items'] as $x): ?><a class=pb href="<?= htmlspecialchars($x['u']) ?>" target=_blank rel="noopener noreferrer"><span><?= htmlspecialchars($x['n']) ?> <?= popicon($x['t'], 20) ?></span><?= $x['d'] !== '' ? '<small>' . htmlspecialchars($x['d']) . '</small>' : '' ?></a><?php endforeach ?></div>
</div></div>
<?php endif ?>
<script>const CFG=<?= json_encode(['play' => (int)$u['play'], 'dl' => (int)$u['dl'], 'q' => $q]) ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js"></script>
<script src="app.js?v=<?= filemtime(__DIR__ . '/app.js') ?>"></script>
