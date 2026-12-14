<?php
require_once __DIR__ . '/lib.php';
if (isset($_GET['out'])) { session_destroy(); header('Location: ./?admin'); exit; }
if (isset($_POST['pw'])) { $h = get('hash'); if ($h ? password_verify($_POST['pw'], $h) : $_POST['pw'] === 'admin123') $_SESSION['a'] = 1; }
$bad = isset($_POST['pw']) && empty($_SESSION['a']); $ms = [];
if (!empty($_SESSION['a'])) {
  $ck = trim($_POST['cookie'] ?? '');
  if ($ck !== '') $ms[] = (put('cookie', $ck) && put('tk', null) && put('jar', [])) ? ['ok', 'কুকি সেভ হয়েছে (' . strlen($ck) . ' অক্ষর)'] : ['er', 'ফাইলে লিখতে পারছে না। htdocs ফোল্ডারের পারমিশন দেখুন'];
  if (!empty($_POST['test'])) {
    $c = code($_POST['test']); $t = $c ? tok($c, true) : null; $r = $t ? info($c, $t) : [];
    $ms[] = !get('cookie') ? ['er', 'আগে কুকি দিন, এখনও কুকি সেভ নেই'] : ($t ? (($r['errno'] ?? 1) == 0 ? ['ok', 'সব ঠিক আছে: লিংক, টোকেন ও কুকি কাজ করছে'] : ['er', 'টোকেন পাওয়া গেছে, কিন্তু ফাইল তালিকা আসেনি (errno ' . ($r['errno'] ?? '?') . ')। কুকি পুরোনো হতে পারে']) : ['er', 'টোকেন আনা যায়নি: লিংক মুছে গেছে বা কুকি পুরোনো']);
  }
  if (isset($_POST['ui'])) {
    $d0 = ui(); $nu = [];
    foreach (['ac', 'bg', 'card', 'tx', 'fc', 'fi'] as $k) $nu[$k] = preg_match('/^#[0-9a-f]{6}$/i', $_POST[$k] ?? '') ? $_POST[$k] : $d0[$k];
    $nu['play'] = isset($_POST['play']) ? 1 : 0; $nu['dl'] = isset($_POST['dl']) ? 1 : 0;
    $nu['title'] = mb_substr(trim($_POST['title'] ?? ''), 0, 40) ?: 'Terabox Link';
    $ms[] = put('ui', $nu) ? ['ok', 'ডিজাইন ও সেটিংস সেভ হয়েছে'] : ['er', 'সেভ হয়নি'];
  }
  if (isset($_POST['pop'])) {
    $it = [];
    foreach ((array)($_POST['pi_u'] ?? []) as $k => $raw) {
      $t = $_POST['pi_t'][$k] ?? 'website'; if (!isset(POPT[$t])) $t = 'website';
      $n = mb_substr(trim($_POST['pi_n'][$k] ?? ''), 0, 40); $dd = mb_substr(trim($_POST['pi_d'][$k] ?? ''), 0, 120); $uu = popurl($raw);
      if ($uu === '') { if (trim($raw) !== '') $ms[] = ['er', 'লিংক ঠিক নয়, বাদ গেছে: ' . mb_substr(trim($raw), 0, 60)]; continue; }
      $it[] = ['t' => $t, 'n' => $n ?: POPT[$t], 'd' => $dd, 'u' => $uu];
      if (count($it) >= 12) break;
    }
    $pp = ['on' => isset($_POST['pon']) ? 1 : 0, 'title' => mb_substr(trim($_POST['ptitle'] ?? ''), 0, 60) ?: 'Join Community', 'desc' => mb_substr(trim($_POST['pdesc'] ?? ''), 0, 800), 'items' => $it];
    $ms[] = put('pop', $pp) ? ['ok', 'পপআপ সেভ হয়েছে (' . count($it) . 'টা বাটন)'] : ['er', 'পপআপ সেভ হয়নি'];
  }
  if (isset($_POST['lgf'])) { // লোগো
    if (!empty($_POST['rmlogo'])) {
      $o = get('logo'); if ($o) @unlink(__DIR__ . '/uploads/' . basename($o));
      $ms[] = put('logo', '') ? ['ok', 'লোগো মুছে ফেলা হয়েছে'] : ['er', 'সেভ হয়নি'];
    } elseif (!empty($_FILES['logo']['name'])) {
      [$lf, $le] = logo_save($_FILES['logo']);
      if ($lf) { $o = get('logo'); if ($o && $o !== $lf) @unlink(__DIR__ . '/uploads/' . basename($o)); $ms[] = put('logo', $lf) ? ['ok', 'লোগো বদলেছে'] : ['er', 'লোগো সেভ হয়নি']; }
      else $ms[] = ['er', $le];
    } else $ms[] = ['er', 'কোনো ছবি বাছাই করা হয়নি'];
  }
  if (isset($_POST['dbs'])) { // ডাটাবেজের তথ্য + ইউজার সিস্টেম চালু/বন্ধ
    $o = get('db') ?: [];
    put('db', ['h' => trim($_POST['dh'] ?? '') ?: 'localhost', 'n' => trim($_POST['dn'] ?? ''), 'u' => trim($_POST['du'] ?? ''), 'p' => ($_POST['dp'] ?? '') !== '' ? $_POST['dp'] : ($o['p'] ?? '')]);
    $dbg_ok = false;
    try { dbinit(); $dbg_ok = true; $ms[] = ['ok', 'ডাটাবেজ যুক্ত হয়েছে, টেবিল তৈরি আছে']; }
    catch (Throwable $e) { $ms[] = ['er', 'ডাটাবেজে সংযোগ হয়নি: ' . $e->getMessage()]; }
    $want = isset($_POST['uon']) ? 1 : 0;
    if ($want && !$dbg_ok) { $want = 0; $ms[] = ['er', 'ডাটাবেজ ঠিক না হওয়া পর্যন্ত ইউজার সিস্টেম চালু করা গেল না']; }
    put('usr', ['on' => $want]);
    if ($dbg_ok) $ms[] = ['ok', $want ? 'ইউজার সিস্টেম চালু: এখন লগইন ছাড়া কেউ লিংক খুলতে পারবে না' : 'ইউজার সিস্টেম বন্ধ: সবাই লগইন ছাড়া ব্যবহার করতে পারবে'];
  }
  if (isset($_POST['uact'])) try { // ইউজার তৈরি / সেভ / রিসেট / ডিলিট
    $d = db(); if (!$d) throw new Exception('আগে ডাটাবেজ যুক্ত করুন');
    $act = $_POST['uact']; $id = (int)($_POST['uid'] ?? 0);
    $per = in_array($_POST['per'] ?? '', ['total', 'day', 'month'], true) ? $_POST['per'] : 'total';
    $lim = trim($_POST['lim'] ?? '') === '' ? null : max(0, (int)$_POST['lim']);
    if ($act === 'add') {
      $un = trim($_POST['un'] ?? ''); $pw = (string)($_POST['pw2'] ?? '');
      if (!preg_match('/^[A-Za-z0-9_.@-]{3,30}$/', $un)) $ms[] = ['er', 'ইউজারনেম ৩-৩০ অক্ষরের হবে, শুধু ইংরেজি অক্ষর, সংখ্যা এবং _ . @ -'];
      elseif (strlen($pw) < 4) $ms[] = ['er', 'পাসওয়ার্ড কমপক্ষে ৪ অক্ষর দিন'];
      else {
        try { $d->prepare('INSERT INTO tb_users (username, pw, lim, per, active, created) VALUES (?,?,?,?,1,?)')->execute([$un, password_hash($pw, PASSWORD_DEFAULT), $lim, $per, time()]); $ms[] = ['ok', 'ইউজার তৈরি হয়েছে: ' . $un]; }
        catch (PDOException $e) { $ms[] = ['er', $e->getCode() == 23000 ? 'এই ইউজারনেম আগে থেকেই আছে' : 'ইউজার তৈরি হয়নি: ' . $e->getMessage()]; }
      }
    } elseif ($act === 'save') {
      $d->prepare('UPDATE tb_users SET lim=?, per=?, active=? WHERE id=?')->execute([$lim, $per, isset($_POST['active']) ? 1 : 0, $id]);
      $npw = (string)($_POST['npw'] ?? '');
      if ($npw !== '') { if (strlen($npw) < 4) $ms[] = ['er', 'নতুন পাসওয়ার্ড কমপক্ষে ৪ অক্ষর দিন']; else $d->prepare('UPDATE tb_users SET pw=? WHERE id=?')->execute([password_hash($npw, PASSWORD_DEFAULT), $id]); }
      $ms[] = ['ok', 'ইউজারের তথ্য সেভ হয়েছে'];
    } elseif ($act === 'reset') {
      $d->prepare('DELETE FROM tb_usage WHERE uid=?')->execute([$id]); $ms[] = ['ok', 'ব্যবহারের হিসাব রিসেট হয়েছে, আবার পুরো সীমা পাবে'];
    } elseif ($act === 'del') {
      $d->prepare('DELETE FROM tb_usage WHERE uid=?')->execute([$id]); $d->prepare('DELETE FROM tb_users WHERE id=?')->execute([$id]); $ms[] = ['ok', 'ইউজার ডিলিট হয়েছে'];
    }
  } catch (Throwable $e) { $ms[] = ['er', 'ডাটাবেজ ত্রুটি: ' . $e->getMessage()]; }
  if (!empty($_POST['np'])) $ms[] = put('hash', password_hash($_POST['np'], PASSWORD_DEFAULT)) ? ['ok', 'পাসওয়ার্ড বদলেছে'] : ['er', 'পাসওয়ার্ড সেভ হয়নি'];
}
$dbc = get('db') ?: []; $dbok = false; $dberr = '';
if (!empty($_SESSION['a']) && !empty($dbc['n'])) { try { db()->query('SELECT 1 FROM tb_users LIMIT 1'); $dbok = true; } catch (Throwable $e) { $dberr = $e->getMessage(); } }
?><!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><title>Admin</title>
<link rel=stylesheet href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"><?= uicss() ?>
<h1>অ্যাডমিন প্যানেল</h1>
<?php if (!empty($_SESSION['a'])): ?><p class=anav><a href="#lg">লোগো</a><a href="#us">ইউজার</a><a href="#db">ডাটাবেজ</a><a href="#pp">পপআপ</a></p><?php endif ?>
<?php if (empty($_SESSION['a'])): ?>
<form method=post><input type=password name=pw placeholder="পাসওয়ার্ড"><?= $bad ? '<p class=er>পাসওয়ার্ড ভুল</p>' : '' ?><br><button>লগইন</button></form>
<?php else: foreach ($ms as $x) echo '<p class=' . $x[0] . '>' . htmlspecialchars($x[1]) . '</p>'; ?>
<form method=post>
<h3>TeraBox কুকি</h3>
<p class=<?= get('cookie') ? 'ok' : 'er' ?>><?= get('cookie') ? 'কুকি সেট আছে (' . strlen(get('cookie')) . ' অক্ষর)' : 'কুকি এখনও সেট নেই' ?></p>
<?php $nm = array_values(array_filter(array_map(fn($p) => trim(explode('=', $p, 2)[0]), explode(';', get('cookie') ?? '')))); ?>
<p class=mu>কুকির অংশ (<?= count($nm) ?>টা): <?= htmlspecialchars(implode(', ', $nm)) ?: '—' ?></p>
<?php if ($nm && count($nm) < 4): ?><p class=er>⚠️ কুকিতে মাত্র <?= count($nm) ?>টা অংশ আছে। ফোল্ডারের তালিকার জন্য ব্রাউজার থেকে পুরো কুকি (Header String) দিন।</p><?php endif ?>
<textarea name=cookie rows=6 placeholder="নতুন কুকি এখানে পেস্ট করুন (ফাঁকা রাখলে আগেরটাই থাকবে)"></textarea>
<h3>টেস্ট লিংক</h3>
<input name=test placeholder="একটা TeraBox লিংক (ঐচ্ছিক)">
<br><button>সেভ করুন ও টেস্ট করুন</button></form>
<?php $u = ui(); ?>
<form method=post><h3>ডিজাইন ও সেটিংস</h3>
<label class=lb>সাইটের নাম<input name=title value="<?= htmlspecialchars($u['title']) ?>"></label>
<div class=cl>
<label>বাটনের রং<input type=color name=ac value="<?= $u['ac'] ?>"></label>
<label>ব্যাকগ্রাউন্ড<input type=color name=bg value="<?= $u['bg'] ?>"></label>
<label>কার্ডের রং<input type=color name=card value="<?= $u['card'] ?>"></label>
<label>লেখার রং<input type=color name=tx value="<?= $u['tx'] ?>"></label>
<label>ফোল্ডারের রং<input type=color name=fc value="<?= $u['fc'] ?>"></label>
<label>ফাইল আইকনের রং<input type=color name=fi value="<?= $u['fi'] ?>"></label></div>
<label class=ck><input type=checkbox name=play <?= $u['play'] ? 'checked' : '' ?>> ভিডিও প্লে চালু</label>
<label class=ck><input type=checkbox name=dl <?= $u['dl'] ? 'checked' : '' ?>> ডাউনলোড চালু</label>
<input type=hidden name=ui value=1><button>সেভ করুন</button></form>
<?php $lgu = logo_url(); ?>
<form method=post enctype="multipart/form-data" id=lg><h3>লোগো (সাইটের নামের পাশে দেখাবে)</h3>
<div class=lgp><?= $lgu ? '<img class=lg src="' . hs($lgu) . '?v=' . time() . '" alt="">' : '<span class="lg ini">' . hs(mb_strtoupper(mb_substr($u['title'], 0, 1))) . '</span>' ?><span class=mu><?= $lgu ? 'বর্তমান লোগো' : 'এখনও লোগো নেই, নামের প্রথম অক্ষর দেখাচ্ছে' ?></span></div>
<input type=file name=logo accept="image/jpeg,image/png,image/gif,image/webp">
<p class=mu>গোল ফ্রেমে কাটা হবে, তাই চৌকো ছবি দিন (JPG, PNG, GIF, WEBP, সর্বোচ্চ ৩ MB)। বড় ছবি নিজে থেকেই ছোট হয়ে যাবে।</p>
<?php if ($lgu): ?><label class=ck><input type=checkbox name=rmlogo> বর্তমান লোগো মুছে ফেলুন</label><?php endif ?>
<input type=hidden name=lgf value=1><button>লোগো সেভ করুন</button></form>
<?php $pc = popcfg(); ?>
<form method=post id=pp><h3>পপআপ ও চ্যানেলের লিংক</h3>
<p class=mu>সাইটে ঢুকলেই এটা দেখাবে। ✕ দিলে বন্ধ হবে, রিলোড দিলে প্রতিবার আবার আসবে।</p>
<label class=ck><input type=checkbox name=pon <?= $pc['on'] ? 'checked' : '' ?>> পপআপ চালু</label>
<label class=lb>শিরোনাম<input name=ptitle value="<?= htmlspecialchars($pc['title'], ENT_QUOTES) ?>"></label>
<label class=lb>ডেসক্রিপশন (নতুন অনুচ্ছেদের জন্য একটা ফাঁকা লাইন দিন)<textarea name=pdesc rows=6><?= htmlspecialchars($pc['desc']) ?></textarea></label>
<h3>বাটন ও চ্যানেল (<span id=pcn><?= count($pc['items']) ?></span>টা)</h3>
<div id=pil><?php foreach ($pc['items'] as $x) prow($x); ?></div>
<button type=button class=ghost onclick="addp('telegram')">+ টেলিগ্রাম চ্যানেল</button>
<button type=button class=ghost onclick="addp('youtube')">+ ইউটিউব</button>
<button type=button class=ghost onclick="addp('website')">+ অন্য বাটন</button>
<template id=pit><?php prow([]); ?></template>
<input type=hidden name=pop value=1><br><button>সেভ করুন</button></form>
<script>
const PL=document.getElementById('pil'),PT=document.getElementById('pit');
function pnum(){[...PL.children].forEach((c,i)=>c.querySelector('.pn').textContent='বাটন '+(i+1));document.getElementById('pcn').textContent=PL.children.length}
function addp(t){const n=PT.content.firstElementChild.cloneNode(true);n.querySelector('select').value=t;PL.append(n);pnum();n.querySelector('input').focus()}
function rmp(b){b.closest('.pi').remove();pnum()}
pnum();
</script>
<h3 id=us>ইউজার ও লিংকের সীমা</h3>
<?php if (!$dbok): ?><p class=er>ইউজার বানাতে আগে নিচের "ডাটাবেজ" অংশে MySQL ডাটাবেজ যুক্ত করুন।</p>
<?php else: $us = db()->query('SELECT * FROM tb_users ORDER BY id DESC')->fetchAll(); ?>
<p class=mu>সীমা ফাঁকা রাখলে আনলিমিটেড। ০ দিলে কোনো লিংকই খুলতে পারবে না। একই লিংক একই সময়কালে আবার খুললে আলাদা করে গোনা হয় না।</p>
<form method=post class=uc><b>➕ নতুন ইউজার</b>
<input name=un placeholder="ইউজারনেম (ইংরেজিতে)" autocapitalize=off autocomplete=off><input name=pw2 placeholder="পাসওয়ার্ড (কমপক্ষে ৪ অক্ষর)" autocomplete=off>
<div class=g2><label>কয়টা লিংক খুলতে পারবে<input type=number min=0 name=lim placeholder="ফাঁকা = আনলিমিটেড"></label>
<label>সীমার ধরন<select name=per><option value=total>মোট</option><option value=day>প্রতিদিন</option><option value=month>প্রতি মাসে</option></select></label></div>
<div><button name=uact value=add>ইউজার তৈরি করুন</button></div></form>
<?php foreach ($us as $r): $qq = quota($r); ?>
<form method=post class=uc><input type=hidden name=uid value="<?= (int)$r['id'] ?>">
<div class=ph><b>👤 <?= hs($r['username']) ?></b><span class=mu><?= $r['active'] ? '' : '⛔ বন্ধ · ' ?>ব্যবহৃত <?= $qq['used'] ?><?= $qq['lim'] === null ? '' : ' / ' . $qq['lim'] ?> (<?= ['total' => 'মোট', 'day' => 'আজ', 'month' => 'এই মাসে'][$r['per']] ?? '' ?>)</span></div>
<p class=mu style="margin:0">শেষ লগইন: <?= $r['last_login'] ? date('d M Y, h:i A', $r['last_login']) : 'কখনো না' ?></p>
<div class=g2><label>লিংক সীমা<input type=number min=0 name=lim value="<?= $r['lim'] === null ? '' : (int)$r['lim'] ?>" placeholder="ফাঁকা = আনলিমিটেড"></label>
<label>সীমার ধরন<select name=per><?php foreach (['total' => 'মোট', 'day' => 'প্রতিদিন', 'month' => 'প্রতি মাসে'] as $k => $v) echo '<option value="' . $k . '"' . ($r['per'] === $k ? ' selected' : '') . '>' . $v . '</option>'; ?></select></label></div>
<input name=npw placeholder="নতুন পাসওয়ার্ড (বদলাতে চাইলে)" autocomplete=off>
<label class=ck><input type=checkbox name=active <?= $r['active'] ? 'checked' : '' ?>> অ্যাকাউন্ট চালু</label>
<div><button name=uact value=save>সেভ</button><button name=uact value=reset class=ghost onclick="return confirm('এই ইউজারের ব্যবহারের হিসাব শূন্য করবেন?')">ব্যবহার রিসেট</button><button name=uact value=del class="ghost dl" onclick="return confirm('এই ইউজার ডিলিট করবেন?')">ডিলিট</button></div></form>
<?php endforeach; if (!$us) echo '<p class=mu>এখনও কোনো ইউজার নেই</p>'; endif ?>

<form method=post id=db><h3>ডাটাবেজ (MySQL)</h3>
<p class=<?= $dbok ? 'ok' : ($dbc ? 'er' : 'mu') ?>><?= $dbok ? '✅ ডাটাবেজ যুক্ত আছে' : ($dbc ? '❌ সংযোগ হয়নি: ' . hs($dberr) : 'এখনও ডাটাবেজ যুক্ত করা হয়নি') ?></p>
<p class=mu>InfinityFree: Control Panel → MySQL Databases → একটা ডাটাবেজ বানান। তারপর সেখানের Host (sqlXXX.infinityfree.com), Database Name (if0_..._নাম), User Name আর পাসওয়ার্ড (আপনার হোস্টিং অ্যাকাউন্টের পাসওয়ার্ড) এখানে দিন। টেবিল নিজে থেকেই তৈরি হবে।</p>
<label class=lb>Host<input name=dh value="<?= hs($dbc['h'] ?? '') ?>" placeholder="sql123.infinityfree.com" autocomplete=off></label>
<label class=lb>Database Name<input name=dn value="<?= hs($dbc['n'] ?? '') ?>" placeholder="if0_12345678_tb" autocomplete=off></label>
<label class=lb>User Name<input name=du value="<?= hs($dbc['u'] ?? '') ?>" placeholder="if0_12345678" autocomplete=off></label>
<label class=lb>পাসওয়ার্ড<input type=password name=dp placeholder="<?= !empty($dbc['p']) ? '(আগেরটাই থাকবে, বদলাতে চাইলে লিখুন)' : 'ডাটাবেজের পাসওয়ার্ড' ?>" autocomplete=new-password></label>
<label class=ck><input type=checkbox name=uon <?= usersOn() ? 'checked' : '' ?>> ইউজার সিস্টেম চালু (লগইন ছাড়া কেউ লিংক খুলতে পারবে না)</label>
<p class=mu>অ্যাডমিন হিসেবে লগইন থাকলে আপনি নিজে সব সময় সীমা ছাড়াই সাইট ব্যবহার করতে পারবেন।</p>
<input type=hidden name=dbs value=1><button>সেভ করে টেস্ট করুন</button></form>
<form method=post><h3>নতুন পাসওয়ার্ড</h3><input type=password name=np placeholder="নতুন পাসওয়ার্ড"><br><button class=ghost>বদলান</button></form>
<h3>শেষ ১০টা লিংক</h3>
<?php foreach (get('hist') ?: [] as $h) echo '<p class=mu>' . htmlspecialchars($h[0] . '  ' . $h[1]) . '</p>'; ?>
<a class="btn ghost" href="./">সাইট</a> <a class="btn ghost" href="./?admin&out=1">লগআউট</a>
<?php endif ?>
