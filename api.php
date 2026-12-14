<?php
require __DIR__ . '/lib.php';
// প্রথম ভার্সনের কাজ-করা পদ্ধতি: www.terabox.com/share/list, jsToken/sign ছাড়াই, শুধু লগইন কুকি দিয়ে
function dirlist($c, $dir, $cookie, $prof = 0) {
  $all = [];
  for ($page = 1; $page <= 30; $page++) {
    $u = 'https://www.terabox.com/share/list?' . http_build_query(['app_id' => '250528', 'web' => '1', 'channel' => 'dubox', 'clienttype' => '0',
      'shorturl' => substr($c, 1), 'root' => '0', 'dir' => $dir, 'page' => $page, 'num' => 100]);
    $ch = curl_init($u);
    $ua = $prof ? 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36'
                : 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Mobile Safari/537.36';
    $hd = $prof ? ['Accept: application/json, text/plain, */*', 'Referer: https://www.terabox.com/']
                : ['Accept: application/json, text/plain, */*', 'Accept-Language: en-US,en;q=0.9', 'Referer: https://www.terabox.com/'];
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_FOLLOWLOCATION => 1, CURLOPT_MAXREDIRS => 5, CURLOPT_TIMEOUT => 20, CURLOPT_ENCODING => '',
      CURLOPT_SSL_VERIFYPEER => 0, CURLOPT_USERAGENT => $ua, CURLOPT_HTTPHEADER => $hd]);
    if ($cookie) curl_setopt($ch, CURLOPT_COOKIE, $cookie);
    $body = curl_exec($ch); curl_close($ch);
    $j = json_decode((string)$body, true, 512, JSON_BIGINT_AS_STRING);
    if (!is_array($j)) return [null, 'nojson'];
    if (($j['errno'] ?? -1) != 0) return [null, 'e' . ($j['errno'] ?? '?')];
    $items = $j['list'] ?? [];
    foreach ($items as $f) $all[] = $f;
    if (count($items) < 100) break;
  }
  return [$all, 'ok'];
}
$a0 = $_GET['a'] ?? '';
if ($a0 === 'logout') { unset($_SESSION['uid'], $_SESSION['okc']); out(['ok' => 1]); }
if ($a0 === 'login') { // ইউজারের লগইন
  if (!usersOn()) out(['err' => 'ইউজার সিস্টেম চালু নেই']);
  $un = mb_substr(trim($_POST['u'] ?? ''), 0, 60); $pw = (string)($_POST['p'] ?? ''); $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  try {
    $d = db(); $d->prepare('DELETE FROM tb_fail WHERE ts<?')->execute([time() - 600]);
    $n = $d->prepare('SELECT COUNT(*) FROM tb_fail WHERE ip=? OR un=?'); $n->execute([$ip, $un]);
    if ((int)$n->fetchColumn() >= 10) out(['err' => 'অনেকবার ভুল হয়েছে। ১০ মিনিট পরে আবার চেষ্টা করুন']);
    $st = $d->prepare('SELECT * FROM tb_users WHERE username=?'); $st->execute([$un]); $r = $st->fetch();
    if (!$r || !password_verify($pw, $r['pw'])) { $d->prepare('INSERT INTO tb_fail (ip, un, ts) VALUES (?,?,?)')->execute([$ip, $un, time()]); out(['err' => 'ইউজারনেম বা পাসওয়ার্ড ভুল']); }
    if (!$r['active']) out(['err' => 'আপনার অ্যাকাউন্ট এখন বন্ধ আছে। অ্যাডমিনের সাথে যোগাযোগ করুন']);
    session_regenerate_id(true); $_SESSION['uid'] = (int)$r['id'];
    $d->prepare('UPDATE tb_users SET last_login=? WHERE id=?')->execute([time(), $r['id']]);
    $d->prepare('DELETE FROM tb_fail WHERE un=?')->execute([$un]);
  } catch (Throwable $e) { out(['err' => 'ডাটাবেজে সংযোগ হচ্ছে না, অ্যাডমিনকে জানান']); }
  out(['ok' => 1]);
}
$a = $_GET['a'] ?? ''; if (($_GET['a'] ?? '') == 'th') {
  if (usersOn() && empty($_SESSION['a']) && !me()) { http_response_code(401); exit; } // থাম্বনেইল সার্ভারের মাধ্যমে আনে (শুধু TeraBox-এর হোস্ট)
  $u = $_GET['u'] ?? '';
  if (!preg_match('~^https://([a-z0-9-]+\.)*(terabox\.com|terabox\.app|1024terabox\.com|1024tera\.com|teraboxcdn\.com)/~i', $u)) { http_response_code(400); exit; }
  header('Content-Type: image/jpeg'); header('Cache-Control: public, max-age=86400'); echo http($u); exit;
}
if ($a == 'seg') { // HLS-এর টুকরো (segment) বা ভেতরের প্লেলিস্ট
  if (usersOn() && empty($_SESSION['a']) && !me()) { http_response_code(401); exit; }
  $u = $_GET['u'] ?? ''; if (!tbhost($u)) { http_response_code(400); exit; }
  dbclose(); session_write_close();
  [$cd, $bd, $ct, $fu] = fetchtb($u);
  if ($cd >= 400 || $cd == 0 || $bd === '' || (stripos($ct, 'json') !== false && ltrim($bd)[0] === '{')) { http_response_code(502); exit; }
  if (strpos(ltrim($bd), '#EXTM3U') === 0) { header('Content-Type: application/vnd.apple.mpegurl'); header('Cache-Control: no-store'); echo m3rw($bd, $fu); exit; }
  header('Content-Type: video/mp2t'); header('Cache-Control: private, max-age=3600'); header('Content-Length: ' . strlen($bd)); echo $bd; exit;
}
$U = null; // লগইন করা ইউজার (অ্যাডমিন হলে সীমা নেই)
if (usersOn() && empty($_SESSION['a'])) {
  // ভিডিওর বারে টান দিলে প্রতিবার নতুন অনুরোধ আসে; প্রতিবার ডাটাবেজে (ধীর রিমোট MySQL) না গিয়ে ইউজারের তথ্য ৯০ সেকেন্ড সেশনে রাখি
  if ($a == 'go' && !empty($_SESSION['mec']) && !empty($_SESSION['uid']) && $_SESSION['mec'][2] == $_SESSION['uid'] && time() - $_SESSION['mec'][0] < 90) $U = $_SESSION['mec'][1];
  else { $U = me(); if ($U) $_SESSION['mec'] = [time(), $U, $_SESSION['uid']]; }
  if (!$U) out(['err' => !empty($GLOBALS['dberr']) ? 'ডাটাবেজে সংযোগ হচ্ছে না, অ্যাডমিনকে জানান' : 'আগে লগইন করুন', 'login' => 1]); }
$c = code($_GET['url'] ?? '');
if (!$c) out(['err' => 'লিংকটা ঠিক নেই। TeraBox-এর পুরো লিংক দিন']);
$GLOBALS['ref'] = B . '/sharing/link?surl=' . substr($c, 1);
if (!get('cookie')) out(['err' => 'অ্যাডমিন প্যানেলে এখনও কুকি দেওয়া হয়নি']);
if ($a == 'tok') {
  $t = tok($c, true);
  if (!$t) out(['err' => 'লিংকটা কাজ করছে না: মুছে গেছে, মেয়াদ শেষ, অথবা অ্যাডমিনের কুকি পুরোনো']);
  if ($U) { // লিংক ঠিক থাকলে তবেই সীমা থেকে ১টা কাটে
    $e = charge($U, $c);
    if ($e) out(['err' => $e, 'q' => quota($U)]);
    $_SESSION['okc'][$c] = 1;
  }
  out(['ok' => 1, 'q' => $U ? quota($U) : null]);
}
if ($U && empty($_SESSION['okc'][$c])) out(['err' => 'আগে লিংকটা আবার "খুলুন" বাটনে চাপুন']);
$t = tok($c) ?: out(['err' => 'টোকেন বানানো যায়নি। লিংক বা কুকি দেখুন']);
if ($a == 'hls') { // দ্রুত স্ট্রিম: TeraBox-এর কম রেজোলিউশনের HLS প্লেলিস্ট
  $ty = $_GET['q'] ?? ''; if (!preg_match('/^M3U8_AUTO_(240|360|480|720|1080)$/', $ty)) $ty = 'M3U8_AUTO_480';
  $qq = ['sign' => $_GET['sign'] ?? '', 'timestamp' => $_GET['ts'] ?? '', 'shareid' => $_GET['sid'] ?? '', 'uk' => $_GET['uk'] ?? '', 'fid' => preg_replace('/\D/', '', $_GET['id'] ?? ''), 'type' => $ty, 'channel' => 'dubox'];
  dbclose(); session_write_close(); $why = '';
  foreach (['https://www.terabox.com', B] as $H) {
    [$cd, $bd, $ct, $fu] = fetchtb($H . '/share/streaming?' . q($t, $qq));
    if (strpos(ltrim($bd), '#EXTM3U') === 0) { header('Content-Type: application/vnd.apple.mpegurl'); header('Cache-Control: no-store'); echo m3rw($bd, $fu); exit; }
    $why = 'HTTP ' . $cd . ' ' . substr(preg_replace('/\s+/', ' ', strip_tags($bd)), 0, 100);
  }
  http_response_code(502); header('Content-Type: text/plain; charset=utf-8'); echo $why; exit;
}
if ($a == 'list') {
  $r = info($c, $t);
  if (($r['errno'] ?? 1) != 0) { $t = tok($c, true); $r = $t ? info($c, $t) : []; }
  if (($r['errno'] ?? 1) != 0) out(['err' => 'লিংকে ফাইল পাওয়া যায়নি (errno ' . ($r['errno'] ?? '?') . ')। লিংক মুছে গেছে বা মেয়াদ শেষ, অথবা কুকি পুরোনো হতে পারে']);
  $L = $r['list'] ?? [];
  if (!empty($_GET['dir'])) {
    $L = null; $dbg = ''; $tr = []; $t0 = time(); $GLOBALS['xhr'] = 1;
    $emptyok = false; $full = get('cookie') ?: '';
    $nd = preg_match('/(?:^|;\s*)ndus=([^;]+)/', $full, $mm) ? 'ndus=' . $mm[1] : '';
    $cks = array_values(array_unique(array_filter([$nd, $full, ckhdr()])));
    foreach ($cks as $ci => $ck) foreach ([0, 1] as $pf) { // ১ম চেষ্টা: প্রথম দুই প্রজেক্টের কাজ-করা পদ্ধতি (শুধু ndus, পুরো কুকি, জমানো কুকিসহ)
      [$L1, $st1] = dirlist($c, $_GET['dir'], $ck, $pf);
      $tr[] = 'v' . $ci . $pf . ':' . $st1;
      if ($L1) { $L = $L1; break 2; }
      if ($st1 === 'ok') { $emptyok = true; break 2; }
    }
    $sg = ['sign' => $r['sign'] ?? '', 'timestamp' => $r['timestamp'] ?? '', 'shareid' => $r['shareid'] ?? '', 'uk' => $r['uk'] ?? ''];
    $base = ['dir' => $_GET['dir'], 'root' => 0, 'page' => 1, 'num' => 1000, 'by' => 'name', 'order' => 'asc', 'site_referer' => ''];
    $sets = [['shorturl' => substr($c, 1)] + $sg, ['shorturl' => $c] + $sg, $sg, ['shorturl' => substr($c, 1), 'root' => 1] + $sg];
    for ($rd = 0; $rd < 2 && $L === null; $rd++) {
      if ($rd) $t = tok($c, true) ?: $t; // "need verify" এলে নতুন টোকেন নিয়ে আবার
      foreach (['https://dm.terabox.app', 'https://www.terabox.com', 'https://www.1024terabox.com'] as $H) {
        foreach ($sets as $ai => $p) {
          if (time() - $t0 > 45) break 3;
          usleep(120000); $raw = http($H . '/share/list?' . q($t, $p + $base));
          $d = json_decode($raw, true, 512, JSON_BIGINT_AS_STRING) ?: [];
          if (($d['errno'] ?? 1) == 0 && !empty($d['list'])) { $L = $d['list']; break 3; }
          $tr[] = ($H == 'https://dm.terabox.app' ? 'dm' : ($H == 'https://www.terabox.com' ? 'ww' : 'tb')) . $ai . ':' . ($d ? ($d['errno'] ?? '?') : 'x');
          $dbg = $d ? 'raw ' . substr($raw, 0, 160) . ' | errno ' . ($d['errno'] ?? ($d['error_code'] ?? '?')) . ' ' . ($d['errmsg'] ?? ($d['error_msg'] ?? '')) : substr(preg_replace('/\\s+/', ' ', strip_tags($raw)), 0, 110);
        }
      }
    }
    if ($L === null) { // আরেক পথ: shorturlinfo-তেই dir দিয়ে চেষ্টা
      foreach ([substr($c, 1), $c] as $sc) {
        $d = jget(B . '/api/shorturlinfo?' . q($t, ['shorturl' => $sc, 'root' => 0, 'dir' => $_GET['dir']]));
        $tr[] = 'si:' . ($d ? ($d['errno'] ?? '?') : 'x') . '/' . (isset($d['list']) ? count($d['list']) : 'nolist');
        $L2 = $d['list'] ?? ($d['data']['list'] ?? []);
        if (($d['errno'] ?? 1) == 0 && !empty($L2)) { $L = $L2; break; }
      }
    }
    if ($L === null) { // শেষ চেষ্টা: ওয়েব পেজ থেকে তালিকা
      $GLOBALS['xhr'] = 0;
      foreach (['https://dm.terabox.app', 'https://www.terabox.com'] as $H) {
        $pg = http($H . '/wap/share/filelist?surl=' . substr($c, 1) . '&dir=' . rawurlencode($_GET['dir']));
        $ar = jarr($pg, 'file_list') ?: jarr($pg, 'list') ?: jarr(stripslashes($pg), 'file_list') ?: jarr(stripslashes($pg), 'list');
        $tr[] = 'wap:' . ($ar ? count($ar) : 'x');
        if ($ar) { $L = array_map(fn($x) => $x + ['server_filename' => $x['name'] ?? '', 'isdir' => $x['isdir'] ?? 0, 'path' => $x['path'] ?? ''], $ar); break; }
      }
    }
    if ($L === null && $emptyok) $L = [];
    if ($L === null) out(['err' => 'ফোল্ডারের ভেতরের ফাইল আনা যায়নি। TeraBox-এর উত্তর: ' . ($dbg ?: '(ফাঁকা)') . ' [' . implode(' ', $tr) . ']']);
  } else { $h = get('hist') ?: []; array_unshift($h, [date('Y-m-d H:i'), substr($_GET['url'], 0, 200)]); put('hist', array_slice($h, 0, 10)); }
  out(['meta' => ['shareid' => (string)($r['shareid'] ?? ''), 'uk' => (string)($r['uk'] ?? ''), 'sign' => $r['sign'] ?? '', 'timestamp' => (string)($r['timestamp'] ?? '')],
    'files' => array_map(fn($f) => ['id' => (string)$f['fs_id'], 'name' => $f['server_filename'], 'dir' => $f['isdir'] == '1', 'size' => (int)($f['size'] ?? 0),
      'cat' => (int)($f['category'] ?? 0), 'path' => $f['path'], 'th' => $f['thumbs']['url3'] ?? ($f['thumbs']['url2'] ?? '')], $L)]);
}
if ($a == 'go') {
  $u = ui(); if (isset($_GET['dl']) ? !$u['dl'] : !$u['play']) die('এই সুবিধা এখন বন্ধ আছে');
  $id = preg_replace('/\D/', '', $_GET['id']); $k = $_SESSION['dl'][$id] ?? null;
  $gd = function ($t) use ($id, &$lr) { // TeraBox থেকে ডাউনলোড লিংক (dlink) আনে
    $lr = jget(B . '/share/download?' . q($t, ['sign' => $_GET['sign'], 'timestamp' => $_GET['ts'], 'shareid' => $_GET['sid'], 'uk' => $_GET['uk'],
      'product' => 'share', 'nozip' => 0, 'fid_list' => '[' . $id . ']']));
    return $lr['list'][0]['dlink'] ?? ($lr['dlink'] ?? '');
  };
  if (!$k || time() - $k[1] > 1200) {
    $d = $gd($t);
    if (!$d) { header('Content-Type: text/plain; charset=utf-8'); die('ডাউনলোড লিংক পাওয়া যায়নি (errno ' . ($lr['errno'] ?? '?') . ')। অ্যাডমিন প্যানেলে নতুন কুকি দিন।'); }
    $k = $_SESSION['dl'][$id] = [$d, time()];
  }
  dbclose(); session_write_close();
  $nm = isset($_GET['dl']) ? ($_GET['n'] ?? 'file') : null;
  $e = proxy($k[0], $nm);
  if ($e !== true) { // পুরোনো/নষ্ট লিংক হতে পারে: নতুন টোকেন ও নতুন ডাউনলোড লিংক নিয়ে আবার
    $t2 = tok($c, true) ?: $t; $d2 = $gd($t2);
    if ($d2) $e = proxy($d2, $nm);
  }
  if ($e !== true) { http_response_code(502); header('Content-Type: text/plain; charset=utf-8'); die('ফাইল আনা যায়নি। TeraBox-এর উত্তর: ' . $e . "\nঅ্যাডমিন প্যানেলে ব্রাউজার থেকে নতুন পুরো কুকি দিন, তারপর আবার চেষ্টা করুন।"); }
}
