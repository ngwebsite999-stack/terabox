<?php
date_default_timezone_set('Asia/Dhaka');
// সেশন নিজের ফোল্ডারে ৭ দিন থাকবে, যাতে বড় মুভি দেখার মাঝে লগইন হারিয়ে না যায়
$sd = __DIR__ . '/sess'; if (!is_dir($sd)) { @mkdir($sd, 0700); @file_put_contents($sd . '/.htaccess', "Require all denied\n"); }
if (is_dir($sd) && is_writable($sd)) session_save_path($sd);
ini_set('session.gc_maxlifetime', '604800');
session_set_cookie_params(['lifetime' => 604800, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
const B = 'https://dm.terabox.app'; const SF = __DIR__ . '/store.php';
function out($a) { header('Content-Type: application/json'); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
set_exception_handler(fn($e) => out(['err' => 'সার্ভার সমস্যা: ' . $e->getMessage()]));
function load() { if (!is_file(SF)) return []; $s = file_get_contents(SF); return json_decode(substr($s, strpos($s, "\n") + 1), true) ?: []; }
function get($k) { return load()[$k] ?? null; }
function put($k, $v) { $d = load(); $d[$k] = $v; return @file_put_contents(SF, "<?php exit;?>\n" . json_encode($d, JSON_UNESCAPED_UNICODE), LOCK_EX) !== false; }
function ckhdr() { // অ্যাডমিনের কুকির সঙ্গে TeraBox-এর দেওয়া বাকি কুকি জুড়ে দেয়
  $base = get('cookie') ?? ''; $have = [];
  foreach (explode(';', $base) as $p) { $n = trim(explode('=', $p, 2)[0]); if ($n !== '') $have[$n] = 1; }
  foreach (get('jar') ?: [] as $n => $v) if (!isset($have[$n])) $base .= '; ' . $n . '=' . $v;
  return $base;
}
function absu($l, $b) { // রিডাইরেক্টের লিংককে পুরো URL বানায়
  if (preg_match('~^https?://~i', $l)) return $l;
  $p = parse_url($b); $o = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
  if (substr($l, 0, 2) === '//') return $p['scheme'] . ':' . $l;
  return $l[0] === '/' ? $o . $l : $o . '/' . $l;
}
function http($u) {
  $GLOBALS['jar'] = $GLOBALS['jar'] ?? []; $r = '';
  for ($i = 0; $i < 6; $i++) { // রিডাইরেক্ট নিজে ফলো করি, যাতে প্রতিটি ধাপেই কুকি যায়
    $loc = '';
    $c = curl_init($u);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_FOLLOWLOCATION => 0, CURLOPT_TIMEOUT => 25, CURLOPT_SSL_VERIFYPEER => 0, CURLOPT_ENCODING => '',
      CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$loc) { if (preg_match('/^set-cookie:\s*([^=;\s]+)=([^;]*)/i', $h, $m)) $GLOBALS['jar'][$m[1]] = $m[2]; if (preg_match('/^location:\s*(\S+)/i', $h, $m)) $loc = $m[1]; return strlen($h); },
      CURLOPT_HTTPHEADER => array_merge(!empty($GLOBALS['xhr']) ? ['X-Requested-With: XMLHttpRequest', 'Accept: application/json, text/plain, */*', 'Accept-Language: en-US,en;q=0.9'] : [], ['Cookie: ' . ckhdr(), 'User-Agent: Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36', 'Referer: ' . ($GLOBALS['ref'] ?? B . '/')])]);
    $r = curl_exec($c); $st = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
    if ($st >= 300 && $st < 400 && $loc) { $u = absu($loc, $u); continue; }
    break;
  }
  return (string)$r;
}
function jget($u) { return json_decode(http($u), true, 512, JSON_BIGINT_AS_STRING) ?: []; }
function code($u) {
  if (preg_match('/surl=([\w-]+)/', $u, $m)) return '1' . $m[1];
  if (preg_match('~/s/([\w-]+)~', $u, $m)) return $m[1];
  return '';
}
function tok($c, $f = false) { // লিংক চেক + JS_TOKEN ও DP_LOGID নিজে বানায়
  $k = get('tk');
  if (!$f && $k && time() - $k['t'] < 600) return $k;
  $h = http(B . '/sharing/link?surl=' . substr($c, 1));
  if (!empty($GLOBALS['jar'])) put('jar', array_merge(get('jar') ?: [], $GLOBALS['jar']));
  if (!preg_match('/fn%28%22([0-9A-Fa-f]+)%22%29/', $h, $m) && !preg_match('/jsToken["\']?\\s*[:=]\\s*["\']([0-9A-Fa-f]{30,})["\']/', $h, $m)) return $k ?: null; // পেজে না পেলে আগের টোকেন
  preg_match('/dp-logid=(\d+)/', $h, $l);
  $k = ['js' => $m[1], 'lg' => $l[1] ?? (mt_rand(100000000, 999999999) . mt_rand(100000000, 999999999)), 't' => time()];
  put('tk', $k); return $k;
}
function q($t, $a) { return http_build_query($a + ['app_id' => '250528', 'web' => 1, 'channel' => 'dubox', 'clienttype' => 0, 'jsToken' => $t['js'], 'dp-logid' => $t['lg']], '', '&', PHP_QUERY_RFC3986); }
function info($c, $t) { return jget(B . '/api/shorturlinfo?' . q($t, ['shorturl' => $c, 'root' => 1])); }
function dlfetch($u, $name, $mode) { // ফাইল স্ট্রিম করে। সফল হলে true, না হলে ভুলের লেখা (কিছু পাঠানো হয় না)
  $range = $_SERVER['HTTP_RANGE'] ?? '';
  // সামনে-পেছনে (seek) করলে প্রতিবার নতুন অনুরোধ আসে। রিডাইরেক্টের শেষ ঠিকানা ১০ মিনিট মনে রাখি, যাতে প্রতিবার রিডাইরেক্টের ঘোরাফেরা না লাগে
  $orig = $u; $rc = sys_get_temp_dir() . '/tbr_' . md5($orig); $fromc = 0;
  if (is_file($rc) && time() - filemtime($rc) < 600) { $cu = trim((string)@file_get_contents($rc)); if (preg_match('~^https?://~', $cu)) { $u = $cu; $fromc = 1; } }
  for ($hop = 0; $hop < 7; $hop++) {
    $h = ['User-Agent: Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36', 'Accept: */*'];
    if ($mode & 1) $h[] = 'Cookie: ' . ckhdr();
    if ($mode & 2) $h[] = 'Referer: ' . B . '/';
    if ($range) $h[] = 'Range: ' . $range;
    $hd = []; $body = ''; $sent = 0; $bad = 0; $st = 0; $loc = '';
    $c = curl_init($u);
    curl_setopt_array($c, [CURLOPT_HTTPHEADER => $h, CURLOPT_FOLLOWLOCATION => 0, CURLOPT_SSL_VERIFYPEER => 0, CURLOPT_TIMEOUT => 0, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_BUFFERSIZE => 524288, CURLOPT_TCP_KEEPALIVE => 1, CURLOPT_TCP_NODELAY => 1, // বড় বাফার = কম ঘোরাফেরা = দ্রুত স্ট্রিম
      
      CURLOPT_NOPROGRESS => false, CURLOPT_PROGRESSFUNCTION => function () { return connection_aborted() ? 1 : 0; }, // ব্রাউজার পুরোনো অনুরোধ বাতিল করলে সাথে সাথে TeraBox থেকে আনা থামাই, নইলে নতুন অনুরোধ আটকে থাকে
      CURLOPT_HEADERFUNCTION => function ($c, $l) use (&$hd, &$st, &$loc) {
        if (preg_match('~^HTTP/\S+ (\d+)~', $l, $m)) { $st = (int)$m[1]; $hd = []; }
        elseif (preg_match('/^location:\s*(\S+)/i', $l, $m)) $loc = $m[1];
        elseif (preg_match('/^(content-type|content-length|content-range|accept-ranges):/i', $l)) $hd[] = trim($l);
        return strlen($l);
      },
      CURLOPT_WRITEFUNCTION => function ($c, $d) use (&$hd, &$st, &$body, &$sent, &$bad, $name) {
        if ($st >= 300 && $st < 400) return strlen($d); // রিডাইরেক্টের বডি দরকার নেই
        if (!$sent && !$bad) { // প্রথম টুকরো দেখে বুঝি এটা আসল ফাইল, নাকি TeraBox-এর ভুলের JSON/HTML
          $ct = ''; foreach ($hd as $x) if (stripos($x, 'content-type:') === 0) $ct = $x;
          if ($st >= 400 || preg_match('~json|html~i', $ct) || preg_match('/^\s*\{\s*"(errno|errmsg|error_code|error)"/', $d)) $bad = 1;
        }
        if ($bad) { if (strlen($body) < 4000) $body .= $d; return strlen($d); }
        if (!$sent) {
          $sent = 1; http_response_code($st ?: 200); $hasct = 0;
          foreach ($hd as $x) { header($x); if (stripos($x, 'content-type:') === 0) $hasct = 1; }
          header('Cache-Control: no-store, max-age=0'); header('X-Accel-Buffering: no'); // ব্রাউজারে/সার্ভারে জমে থাকবে না, বাফারও হবে না
          if (!$hasct) header('Content-Type: application/octet-stream');
          if ($name !== null) { $n = str_replace(['"', '\\', "\r", "\n"], '', $name); header('Content-Disposition: attachment; filename="' . preg_replace('/[^\x20-\x7E]/', '_', $n) . '"; filename*=UTF-8\'\'' . rawurlencode($n)); }
        }
        if (connection_aborted()) return 0;
        echo $d; flush(); return strlen($d);
      }]);
    curl_exec($c); curl_close($c);
    if (!$sent && $st >= 300 && $st < 400 && $loc) { $u = absu($loc, $u); continue; }
    if ($sent) { if ($u !== $orig) @file_put_contents($rc, $u); return true; }
    if ($fromc) { @unlink($rc); $u = $orig; $fromc = 0; $hop = -1; continue; } // জমানো ঠিকানা পুরোনো হয়ে গেলে আসল লিংক থেকে আবার
    return 'HTTP ' . $st . ' ' . trim(preg_replace('/\s+/', ' ', strip_tags($body)));
  }
  return 'রিডাইরেক্টের লুপ';
}
function proxy($u, $name) { // TeraBox-এর ফাইল সার্ভারের কুকি দিয়ে এনে ইউজারকে পাঠায় (Range সাপোর্টসহ)। সফল হলে true
  set_time_limit(0); ignore_user_abort(false);
  while (ob_get_level()) ob_end_clean();
  $e = '';
  foreach ([3, 1, 2, 0] as $m) { $e = dlfetch($u, $name, $m); if ($e === true) return true; } // কুকি+রেফারার, শুধু কুকি, শুধু রেফারার, কিছুই না
  return $e;
}
function ui() { return (get('ui') ?: []) + ['ac' => '#2563eb', 'bg' => '#0e1013', 'card' => '#171a1f', 'tx' => '#eceff3', 'fc' => '#f5b942', 'fi' => '#8ab4ff', 'play' => 1, 'dl' => 1, 'title' => 'Terabox Link']; }
function uicss() { $u = ui(); return '<style>:root{--ac:' . $u['ac'] . ';--bg:' . $u['bg'] . ';--card:' . $u['card'] . ';--tx:' . $u['tx'] . ';--fc:' . $u['fc'] . ';--fi:' . $u['fi'] . '}</style>'; }
function jarr($s, $k) { // পেজের ভেতর থেকে "key":[...] অ্যারে বের করে
  $p = strpos($s, '"' . $k . '":['); if ($p === false) return null;
  $i = $p + strlen($k) + 3; $d = 0; $q = 0; $n = strlen($s);
  for ($j = $i; $j < $n; $j++) { $ch = $s[$j];
    if ($q) { if ($ch === '\\') $j++; elseif ($ch === '"') $q = 0; continue; }
    if ($ch === '"') $q = 1; elseif ($ch === '[') $d++; elseif ($ch === ']' && --$d === 0) return json_decode(substr($s, $i, $j - $i + 1), true, 512, JSON_BIGINT_AS_STRING);
  }
  return null;
}

// ---------- পপআপ (Join Community) ----------
const POPT = ['telegram' => 'টেলিগ্রাম', 'youtube' => 'ইউটিউব', 'facebook' => 'ফেসবুক', 'instagram' => 'ইনস্টাগ্রাম', 'whatsapp' => 'হোয়াটসঅ্যাপ', 'website' => 'ওয়েবসাইট'];
function popcfg() {
  $d = ['on' => 1, 'title' => 'Join Community', 'desc' => "আমাদের কমিউনিটিতে জয়েন করুন। কোনো সমস্যায় পড়লে এখানে সহজেই সাহায্য পাবেন।", 'items' => []];
  $s = get('pop'); return (is_array($s) ? $s : []) + $d;
}
function popurl($u) { // শুধু http/https লিংক চলবে। @username দিলে টেলিগ্রাম লিংক বানায়
  $u = trim($u);
  if (preg_match('/^@([A-Za-z0-9_]{3,})$/', $u, $m)) return 'https://t.me/' . $m[1];
  if ($u !== '' && !preg_match('~^[a-z][a-z0-9+.-]*:~i', $u)) $u = 'https://' . ltrim($u, '/');
  return preg_match('~^https?://[^\s<>"\']+$~i', $u) ? $u : '';
}
function popicon($t, $s = 22) {
  $P = ['telegram' => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
    'youtube' => '<path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/>',
    'facebook' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
    'instagram' => '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>',
    'whatsapp' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
    'website' => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>'];
  return '<svg viewBox="0 0 24 24" width="' . $s . '" height="' . $s . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . ($P[$t] ?? $P['website']) . '</svg>';
}
function prow($x) { // অ্যাডমিন প্যানেলের একটা বাটন/চ্যানেলের সারি
  $x += ['t' => 'telegram', 'n' => '', 'd' => '', 'u' => ''];
  $o = ''; foreach (POPT as $k => $v) $o .= '<option value="' . $k . '"' . ($x['t'] === $k ? ' selected' : '') . '>' . $v . '</option>';
  $h = fn($s) => htmlspecialchars($s, ENT_QUOTES);
  echo '<div class=pi><div class=ph><b class=pn>বাটন</b><button type=button class="ghost rm" onclick="rmp(this)">✕ মুছুন</button></div>'
    . '<select name="pi_t[]">' . $o . '</select>'
    . '<input name="pi_n[]" placeholder="বাটনের নাম (যেমন: আমাদের টেলিগ্রাম চ্যানেল)" value="' . $h($x['n']) . '">'
    . '<input name="pi_d[]" placeholder="ছোট ডেসক্রিপশন (ঐচ্ছিক)" value="' . $h($x['d']) . '">'
    . '<input name="pi_u[]" placeholder="লিংক (https://t.me/... বা @username)" value="' . $h($x['u']) . '"></div>';
}

// ---------- ডাটাবেজ, ইউজার ও লিংকের সীমা ----------
function hs($s) { return htmlspecialchars((string)$s, ENT_QUOTES); }
function db() { // MySQL (InfinityFree-র ফ্রি ডাটাবেজ)। না থাকলে null
  if (!empty($GLOBALS['pdo'])) return $GLOBALS['pdo'];
  $c = get('db'); if (!is_array($c) || empty($c['n'])) return null;
  return $GLOBALS['pdo'] = new PDO('mysql:host=' . ($c['h'] ?? 'localhost') . ';dbname=' . $c['n'] . ';charset=utf8mb4', $c['u'] ?? '', $c['p'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 8]);
}
function dbclose() { $GLOBALS['pdo'] = null; } // লম্বা ভিডিও স্ট্রিমের আগে সংযোগ ছেড়ে দিই
function dbinit() { // টেবিল না থাকলে বানায়
  $d = db(); if (!$d) throw new Exception('ডাটাবেজের তথ্য দেওয়া হয়নি');
  $d->exec("CREATE TABLE IF NOT EXISTS tb_users (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(40) NOT NULL UNIQUE, pw VARCHAR(255) NOT NULL,
    lim INT UNSIGNED NULL, per VARCHAR(8) NOT NULL DEFAULT 'total', active TINYINT(1) NOT NULL DEFAULT 1, created INT UNSIGNED NOT NULL, last_login INT UNSIGNED NULL) DEFAULT CHARSET=utf8mb4");
  $d->exec("CREATE TABLE IF NOT EXISTS tb_usage (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, uid INT UNSIGNED NOT NULL, code VARCHAR(64) NOT NULL, ts INT UNSIGNED NOT NULL,
    KEY u_ts (uid, ts), KEY u_code (uid, code)) DEFAULT CHARSET=utf8mb4");
  $d->exec("CREATE TABLE IF NOT EXISTS tb_fail (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, un VARCHAR(60) NOT NULL, ts INT UNSIGNED NOT NULL, KEY k_ip (ip), KEY k_un (un)) DEFAULT CHARSET=utf8mb4");
}
function usersOn() { $x = get('usr'); $d = get('db'); return !empty($x['on']) && is_array($d) && !empty($d['n']); }
function me() { // লগইন করা ইউজার (চালু অ্যাকাউন্ট), না থাকলে false
  if (empty($_SESSION['uid'])) return false;
  try { $st = db()->prepare('SELECT * FROM tb_users WHERE id=? AND active=1'); $st->execute([$_SESSION['uid']]); return $st->fetch() ?: false; }
  catch (Throwable $e) { $GLOBALS['dberr'] = $e->getMessage(); return false; }
}
function pstart($per) { return $per === 'day' ? strtotime('today') : ($per === 'month' ? strtotime(date('Y-m-01')) : 0); }
function quota($u) { // কয়টা আলাদা লিংক খুলেছে, সীমা কত, বাকি কত
  $st = db()->prepare('SELECT COUNT(DISTINCT code) FROM tb_usage WHERE uid=? AND ts>=?'); $st->execute([$u['id'], pstart($u['per'])]);
  $used = (int)$st->fetchColumn(); $lim = $u['lim'] === null ? null : (int)$u['lim'];
  return ['used' => $used, 'lim' => $lim, 'left' => $lim === null ? null : max(0, $lim - $used), 'per' => $u['per']];
}
function charge($u, $c) { // নতুন লিংক হলে ১টা গোনে; একই সময়কালে একই লিংক আবার খুললে গোনে না। সীমা শেষ হলে ভুলের লেখা ফেরত দেয়
  $d = db(); $st = $d->prepare('SELECT 1 FROM tb_usage WHERE uid=? AND code=? AND ts>=? LIMIT 1'); $st->execute([$u['id'], $c, pstart($u['per'])]);
  if ($st->fetchColumn()) return null;
  $q = quota($u);
  if ($q['lim'] !== null && $q['used'] >= $q['lim']) return 'আপনার লিংকের সীমা শেষ (' . $q['used'] . '/' . $q['lim'] . ')। অ্যাডমিনের সাথে যোগাযোগ করুন';
  $d->prepare('INSERT INTO tb_usage (uid, code, ts) VALUES (?,?,?)')->execute([$u['id'], $c, time()]);
  return null;
}

// ---------- লোগো ----------
function logo_url() { $f = get('logo'); return ($f && is_file(__DIR__ . '/uploads/' . basename($f))) ? 'uploads/' . basename($f) : ''; }
function logo_save($f) { // [ফাইলের নাম, ভুলের লেখা]
  if (($f['error'] ?? 4) !== UPLOAD_ERR_OK) return [null, 'ছবি আপলোড হয়নি (কোড ' . ($f['error'] ?? '?') . ')। ছবি বেশি বড় হতে পারে'];
  if ($f['size'] > 3 * 1024 * 1024) return [null, 'ছবি ৩ MB এর বেশি, ছোট ছবি দিন'];
  $i = @getimagesize($f['tmp_name']);
  $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'][$i[2] ?? 0] ?? null;
  if (!$ext) return [null, 'শুধু JPG, PNG, GIF বা WEBP ছবি চলবে'];
  $dir = __DIR__ . '/uploads';
  if (!is_dir($dir)) @mkdir($dir, 0755);
  if (!is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "<FilesMatch \"\\.(php|phtml|phar|cgi|pl)$\">\n  Require all denied\n</FilesMatch>\n");
  if (!is_dir($dir) || !is_writable($dir)) return [null, 'uploads ফোল্ডারে লেখা যাচ্ছে না। ফোল্ডারটা বানিয়ে পারমিশন 755 দিন'];
  $done = false; $name = 'logo-' . time() . '.png';
  if (function_exists('imagecreatefromstring') && function_exists('imagepng')) { // GD থাকলে ৪০০px এ ছোট করি, যাতে পেজ দ্রুত খোলে
    try {
      $im = @imagecreatefromstring(file_get_contents($f['tmp_name']));
      if ($im) {
        $w = imagesx($im); $h = imagesy($im); $m = 400;
        if ($w > $m || $h > $m) {
          $s = $m / max($w, $h); $nw = max(1, (int)round($w * $s)); $nh = max(1, (int)round($h * $s));
          $n = imagecreatetruecolor($nw, $nh); imagealphablending($n, false); imagesavealpha($n, true);
          imagefill($n, 0, 0, imagecolorallocatealpha($n, 0, 0, 0, 127)); imagecopyresampled($n, $im, 0, 0, 0, 0, $nw, $nh, $w, $h); $im = $n;
        } else imagesavealpha($im, true);
        $done = imagepng($im, $dir . '/' . $name, 6);
      }
    } catch (Throwable $e) { $done = false; }
  }
  if (!$done) { $name = 'logo-' . time() . '.' . $ext; $done = move_uploaded_file($f['tmp_name'], $dir . '/' . $name); }
  return $done ? [$name, ''] : [null, 'ছবি সেভ করা যায়নি'];
}

// ---------- দ্রুত স্ট্রিম (HLS): TeraBox-এর ছোট ছোট ভিডিও-টুকরো সার্ভারের মাধ্যমে আনে ----------
function tbhost($u) { return (bool)preg_match('~^https://([a-z0-9-]+\.)*(terabox\.com|terabox\.app|1024terabox\.com|1024tera\.com|teraboxcdn\.com|freeterabox\.com|4funbox\.com|4funbox\.co|mirrobox\.com|nephobox\.com|momerybox\.com|teraboxapp\.com|terafileshare\.com)/~i', $u); }
function fetchtb($u) { // কুকিসহ আনে। রিডাইরেক্টে শুধু TeraBox-এর হোস্টেই যায়। [কোড, বডি, টাইপ, শেষ URL]
  for ($hop = 0; $hop < 4; $hop++) {
    if (!tbhost($u)) return [0, '', '', $u];
    $loc = '';
    $c = curl_init($u);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_FOLLOWLOCATION => 0, CURLOPT_TIMEOUT => 40, CURLOPT_CONNECTTIMEOUT => 12, CURLOPT_SSL_VERIFYPEER => 0, CURLOPT_ENCODING => '',
      CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$loc) { if (preg_match('/^location:\s*(\S+)/i', $h, $m)) $loc = $m[1]; return strlen($h); },
      CURLOPT_HTTPHEADER => ['Cookie: ' . ckhdr(), 'User-Agent: Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36', 'Referer: ' . B . '/', 'Accept: */*']]);
    $b = curl_exec($c); $cd = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); $ct = (string)curl_getinfo($c, CURLINFO_CONTENT_TYPE); curl_close($c);
    if ($cd >= 300 && $cd < 400 && $loc) { $u = absu($loc, $u); continue; }
    return [$cd, (string)$b, $ct, $u];
  }
  return [0, '', '', $u];
}
function m3rw($m, $base) { // প্লেলিস্টের প্রতিটা লিংক আমাদের সার্ভারের seg দিয়ে ঘুরিয়ে দেয়
  $o = [];
  foreach (preg_split('/\r?\n/', $m) as $l) {
    $t = trim($l);
    if ($t === '') { $o[] = $l; continue; }
    if ($t[0] === '#') { $o[] = preg_replace_callback('/URI="([^"]+)"/', fn($x) => 'URI="api.php?a=seg&u=' . rawurlencode(absu($x[1], $base)) . '"', $l); continue; }
    $o[] = 'api.php?a=seg&u=' . rawurlencode(absu($t, $base));
  }
  return implode("\n", $o);
}
