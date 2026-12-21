<?php
declare(strict_types=1);

/**
 * Member 1 automated checks: F2, B1 (boundary), S1 (authorization), S2 (CSRF + session fixation),
 * plus extra checks X-a to X-g (SQL injection, stored XSS, throttling, clean errors).
 *
 * 1) Start the site:   php -S localhost:8000 -t public public/index.php
 * 2) Run this file:    php tests/run_m1_tests.php http://localhost:8000
 *
 * It creates throw-away users (emails starting "t.") and deletes them at the end.
 * The output is a table you can paste into the testing report; still take your own screenshots as evidence.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$pdo  = Database::pdo();
$results = [];
$pass = 0; $fail = 0;

function client(): array { return ['jar' => tempnam(sys_get_temp_dir(), 'kbjar')]; }

function http(array $c, string $method, string $url, array $post = [], array $headers = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $c['jar'], CURLOPT_COOKIEFILE => $c['jar'], CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    if ($method === 'POST') { curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $raw = curl_exec($ch);
    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    unset($ch);
    $head = substr((string) $raw, 0, $size);
    $body = substr((string) $raw, $size);
    preg_match('/^Location:\s*(.+)$/mi', $head, $m);
    return ['status' => $status, 'location' => trim($m[1] ?? ''), 'head' => $head, 'body' => $body];
}

function token(array $c, string $base, string $path = '/login'): string
{
    $r = http($c, 'GET', $base . $path);
    preg_match('/name="csrf-token" content="([a-f0-9]+)"/', $r['body'], $m);
    return $m[1] ?? '';
}

function sessionId(array $c): string
{
    foreach (file($c['jar'], FILE_IGNORE_NEW_LINES) as $l) {
        if (str_contains($l, 'KBSESSID')) { $p = preg_split('/\s+/', $l); return end($p); }
    }
    return '';
}

function check(string $id, string $category, string $what, bool $ok, string $actual): void
{
    global $results, $pass, $fail;
    $results[] = [$id, $category, $what, $ok ? 'PASS' : 'FAIL', $actual];
    $ok ? $pass++ : $fail++;
}

function valid(array $o = []): array
{
    static $n = 0; $n++;
    return $o + [
        'full_name' => "Siti Aminah binti Ali", 'email' => 't.' . time() . $n . '@example.com', 'contact_no' => '0128765432',
        'address' => 'Lot 12, Jalan Muara Tuang, Kota Samarahan', 'postcode' => '94300', 'city' => 'Kota Samarahan',
        'state' => 'Sarawak', 'password' => 'Kraf@Sarawak2026', 'password_confirm' => 'Kraf@Sarawak2026',
    ];
}

function register(array $c, string $base, array $data, ?string $tok = null): array
{
    $tok ??= token($c, $base, '/register');
    return http($c, 'POST', $base . '/register', $data + ['csrf_token' => $tok]);
}

function countUsers(PDO $pdo, string $email): int
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?'); $st->execute([strtolower($email)]);
    return (int) $st->fetchColumn();
}

// ---------------------------------------------------------------- F2 Registration, login, profile, logout
$c = client(); $u = valid();
$r = register($c, $base, $u);
check('F2-a', 'Functional', 'Valid registration redirects to /dashboard', $r['status'] === 302 && $r['location'] === '/dashboard', "HTTP {$r['status']} -> {$r['location']}");

$st = $pdo->prepare('SELECT password_hash FROM users WHERE email = ?'); $st->execute([$u['email']]);
$hash = (string) $st->fetchColumn();
check('F2-b', 'Functional', 'Password stored as a bcrypt hash, never plain text', str_starts_with($hash, '$2y$') && $hash !== $u['password'] && password_verify($u['password'], $hash), 'stored value starts with ' . substr($hash, 0, 7) . ', length ' . strlen($hash));

$r = http($c, 'GET', $base . '/dashboard');
check('F2-c', 'Functional', 'Dashboard opens after registration and shows the member name', $r['status'] === 200 && str_contains($r['body'], 'Siti Aminah'), "HTTP {$r['status']}");

$tok = token($c, $base, '/profile');
$r = http($c, 'POST', $base . '/profile', ['csrf_token' => $tok, 'full_name' => 'Aminah binti Ali', 'contact_no' => '+60 12-876 5432', 'address' => 'No 5, Jalan Samarahan, Kota Samarahan', 'postcode' => '94300', 'city' => 'Kota Samarahan', 'state' => 'Sarawak']);
$st = $pdo->prepare('SELECT full_name, contact_no FROM users WHERE email = ?'); $st->execute([$u['email']]); $row = $st->fetch();
check('F2-d', 'Functional', 'Profile edit is saved; mobile "+60 12-876 5432" is stored as 0128765432', $r['status'] === 302 && $row['full_name'] === 'Aminah binti Ali' && $row['contact_no'] === '0128765432', 'DB row: ' . json_encode($row));

$tok = token($c, $base, '/profile');
$r = http($c, 'POST', $base . '/logout', ['csrf_token' => $tok]);
$r2 = http($c, 'GET', $base . '/dashboard');
check('F2-e', 'Functional', 'Logout ends the session; /dashboard now redirects to login', $r['status'] === 302 && $r2['status'] === 302 && $r2['location'] === '/login', "logout HTTP {$r['status']}, then /dashboard HTTP {$r2['status']} -> {$r2['location']}");

$c2 = client(); $tok = token($c2, $base);
$r = http($c2, 'POST', $base . '/login', ['csrf_token' => $tok, 'email' => strtoupper($u['email']), 'password' => $u['password']]);
check('F2-f', 'Functional', 'Login works (email is case-insensitive)', $r['status'] === 302 && $r['location'] === '/dashboard', "HTTP {$r['status']} -> {$r['location']}");

// ---------------------------------------------------------------- V1 Boundary / invalid input
$bad = [
    'B1-a' => ['Password of 9 characters', ['password' => 'Kraf@Sar1', 'password_confirm' => 'Kraf@Sar1']],
    'B1-b' => ['Password without a special character', ['password' => 'KrafSarawak2026', 'password_confirm' => 'KrafSarawak2026']],
    'B1-c' => ['Password confirmation does not match', ['password_confirm' => 'Kraf@Sarawak2027']],
    'B1-d' => ['Invalid mobile number 0212345', ['contact_no' => '0212345']],
    'B1-p' => ['Mobile number with one digit too many 012-876 54321', ['contact_no' => '012-876 54321']],
    'B1-q' => ['Mobile number in the non-mobile 015 range', ['contact_no' => '0151234567']],
    'B1-e' => ['Name with symbols and digits "Siti$123"', ['full_name' => 'Siti$123']],
    'B1-f' => ['Name of 2 characters', ['full_name' => 'Al']],
    'B1-g' => ['Invalid email format', ['email' => 'aminah@@example']],
    'B1-h' => ['Email longer than 100 characters', ['email' => str_repeat('a', 95) . '@example.com']],
    'B1-i' => ['Postcode with 4 digits', ['postcode' => '9430']],
    'B1-j' => ['State not in the list', ['state' => 'Narnia']],
    'B1-k' => ['Address of 9 characters', ['address' => 'Lot 1, Jl']],
];
foreach ($bad as $id => [$label, $override]) {
    $c = client(); $d = valid($override);
    $r = register($c, $base, $d);
    check($id, 'Boundary', "Rejected: $label", $r['status'] === 422 && countUsers($pdo, $d['email']) === 0, "HTTP {$r['status']}, rows created: " . countUsers($pdo, $d['email']));
}
$c = client(); $d = valid(['password' => str_repeat('Ab1!', 16), 'password_confirm' => str_repeat('Ab1!', 16)]);
$r = register($c, $base, $d);
check('B1-l', 'Boundary', 'Accepted: password of exactly 64 characters', $r['status'] === 302, "HTTP {$r['status']}");
$c = client(); $d = valid(['password' => 'Kraf@Sar1a', 'password_confirm' => 'Kraf@Sar1a']);   // exactly 10 characters
$r = register($c, $base, $d);
check('B1-m', 'Boundary', 'Accepted: password of exactly 10 characters', $r['status'] === 302, "HTTP {$r['status']}");
$c = client(); $r = register($c, $base, valid(['address' => 'Lot 1, Jln']));
check('B1-o', 'Boundary', 'Accepted: address of exactly 10 characters', $r['status'] === 302, "HTTP {$r['status']}");
$c = client(); $d = valid(['contact_no' => '011-2345 6789']);
$r = register($c, $base, $d);
$st = $pdo->prepare('SELECT contact_no FROM users WHERE email = ?'); $st->execute([$d['email']]); $saved = (string) $st->fetchColumn();
check('B1-r', 'Boundary', 'Accepted: 11-digit 011 mobile "011-2345 6789", stored as 01123456789', $r['status'] === 302 && $saved === '01123456789', "HTTP {$r['status']}, stored '$saved'");

$e = 't.dup' . time() . '@example.com';
$c = client(); register($c, $base, valid(['email' => $e]));
$c = client(); $r = register($c, $base, valid(['email' => strtoupper($e)]));
$st = $pdo->prepare('SELECT email FROM users WHERE email = ?'); $st->execute([$e]);
check('B1-n', 'Boundary', 'Duplicate email in other letter case is rejected; email stored in lowercase', $r['status'] === 422 && $st->fetchColumn() === $e && countUsers($pdo, $e) === 1, "HTTP {$r['status']}, rows: " . countUsers($pdo, $e));

// ---------------------------------------------------------------- S1 Broken authorization
$guest = client(); $tg = token($guest, $base);
$paths = ['/admin', '/admin/products', '/admin/orders', '/admin/audit-logs'];
$adminPosts = ['/admin/products', '/admin/orders/status'];   // real admin mutation endpoints (Member 5 / Member 7)
$okGuest = true; $notes = [];
foreach ($paths as $p) {
    $r = http($guest, 'GET', $base . $p);
    $good = $r['status'] === 302 && $r['location'] === '/login' && !str_contains($r['body'], 'placeholder');
    $okGuest = $okGuest && $good; $notes[] = "$p {$r['status']}";
}
foreach ($adminPosts as $p) {
    $r = http($guest, 'POST', $base . $p, ['csrf_token' => $tg]);
    $okGuest = $okGuest && $r['status'] === 302 && $r['location'] === '/login'; $notes[] = "POST $p {$r['status']}";
}
check('S1-a', 'Authorization', 'Guest requests to admin URLs are redirected to login (GET and POST)', $okGuest, implode(', ', $notes));

$m = client(); $tm = token($m, $base);
http($m, 'POST', $base . '/login', ['csrf_token' => $tm, 'email' => 'member@krafborneo.test', 'password' => 'Kraf@Sarawak2026']);
$ok = true; $notes = [];
foreach ($paths as $p) { $r = http($m, 'GET', $base . $p); $ok = $ok && $r['status'] === 403; $notes[] = "$p {$r['status']}"; }
$tm = token($m, $base, '/dashboard');
foreach ($adminPosts as $p) { $r = http($m, 'POST', $base . $p, ['csrf_token' => $tm]); $ok = $ok && $r['status'] === 403; $notes[] = "POST $p {$r['status']}"; }
check('S1-b', 'Authorization', 'Logged-in member is refused (HTTP 403) on admin URLs (GET and POST)', $ok, implode(', ', $notes));

$a = client(); $ta = token($a, $base);
$r = http($a, 'POST', $base . '/login', ['csrf_token' => $ta, 'email' => 'admin@krafborneo.test', 'password' => 'Kraf@Admin2026']);
$r2 = http($a, 'GET', $base . '/admin/products');
check('S1-c', 'Authorization', 'Administrator can open the admin URLs', $r['location'] === '/admin' && $r2['status'] === 200, "login -> {$r['location']}, /admin/products HTTP {$r2['status']}");

$r = http($m, 'GET', $base . '/admin/products', [], ['Accept: application/json']);
check('S1-d', 'Authorization', 'fetch()-style request by a member gets JSON 403, no page content', $r['status'] === 403 && str_contains($r['body'], '"ok":false'), "HTTP {$r['status']} {$r['body']}");

// ---------------------------------------------------------------- S2 CSRF + session fixation
$c = client(); $d = valid();
$r = http($c, 'POST', $base . '/register', $d);
check('S2-a', 'Security', 'POST without CSRF token is rejected (403) and creates no user', $r['status'] === 403 && countUsers($pdo, $d['email']) === 0, "HTTP {$r['status']}");
$c = client(); token($c, $base); $d = valid();
$r = http($c, 'POST', $base . '/register', $d + ['csrf_token' => str_repeat('a', 64)]);
check('S2-b', 'Security', 'POST with a forged CSRF token is rejected (403)', $r['status'] === 403 && countUsers($pdo, $d['email']) === 0, "HTTP {$r['status']}");
$c = client(); $tok1 = token($c, $base); $c2 = client(); $tok2 = token($c2, $base);
$r = http($c, 'POST', $base . '/register', valid() + ['csrf_token' => $tok2]);
check('S2-c', 'Security', "A token from another visitor's session is rejected (403)", $r['status'] === 403, "HTTP {$r['status']}");

$f = client(); token($f, $base); $before = sessionId($f); $tf = token($f, $base);
http($f, 'POST', $base . '/login', ['csrf_token' => $tf, 'email' => 'member@krafborneo.test', 'password' => 'Kraf@Sarawak2026']);
$after = sessionId($f);
check('S2-d', 'Security', 'Session ID changes at login (session fixation defence)', $before !== '' && $after !== '' && $before !== $after, 'before ' . substr($before, 0, 8) . '..., after ' . substr($after, 0, 8) . '...');

// attacker plants a known session id, victim logs in with it
$f = client(); $fixed = 'attackerknownsessionid1234567890ab';
file_put_contents($f['jar'], "# Netscape HTTP Cookie File\n" . parse_url($base, PHP_URL_HOST) . "\tFALSE\t/\tFALSE\t0\tKBSESSID\t$fixed\n");
$tf = token($f, $base);
http($f, 'POST', $base . '/login', ['csrf_token' => $tf, 'email' => 'member@krafborneo.test', 'password' => 'Kraf@Sarawak2026']);
$new = sessionId($f);
$atk = client();
file_put_contents($atk['jar'], "# Netscape HTTP Cookie File\n" . parse_url($base, PHP_URL_HOST) . "\tFALSE\t/\tFALSE\t0\tKBSESSID\t$fixed\n");
$r = http($atk, 'GET', $base . '/dashboard');
check('S2-e', 'Security', 'A session ID chosen by an attacker never becomes a logged-in session', $new !== $fixed && $r['status'] === 302, "victim cookie now {$new}, attacker /dashboard HTTP {$r['status']}");

$head = http(client(), 'GET', $base . '/login')['head'];
check('S2-f', 'Security', 'Session cookie is HttpOnly + SameSite and security headers are sent', str_contains($head, 'HttpOnly') && stripos($head, 'SameSite=Lax') !== false && stripos($head, 'X-Frame-Options: DENY') !== false && stripos($head, 'Content-Security-Policy') !== false, 'Set-Cookie flags and headers present');

// ---------------------------------------------------------------- SQL injection + XSS + throttling + errors
$c = client(); $tok = token($c, $base);
$r = http($c, 'POST', $base . '/login', ['csrf_token' => $tok, 'email' => "' OR 1=1-- ", 'password' => "' OR '1'='1"]);
check('X-a', 'Security', "SQL injection ' OR 1=1-- in the login form does not log in", $r['status'] === 401 && !str_contains($r['location'], 'dashboard'), "HTTP {$r['status']}");
$r = http($c, 'POST', $base . '/login', ['csrf_token' => $tok, 'email' => "member@krafborneo.test' --", 'password' => 'x']);
check('X-b', 'Security', 'SQL comment appended to a real email does not log in', $r['status'] === 401, "HTTP {$r['status']}");

$c = client(); $u = valid(); register($c, $base, $u);
$tok = token($c, $base, '/profile'); $xss = '<script>alert(1)</script> Lot 5';
http($c, 'POST', $base . '/profile', ['csrf_token' => $tok, 'full_name' => 'Aminah binti Ali', 'contact_no' => '0128765432', 'address' => $xss, 'postcode' => '94300', 'city' => 'Kota Samarahan', 'state' => 'Sarawak']);
$page = http($c, 'GET', $base . '/profile')['body'] . http($c, 'GET', $base . '/dashboard')['body'];
check('X-c', 'Security', 'Stored <script> text in the address is shown as plain text (escaped)', !str_contains($page, '<script>alert(1)') && str_contains($page, '&lt;script&gt;alert(1)&lt;/script&gt;'), 'raw tag absent, escaped text present');

$c = client(); $tok = token($c, $base);
$r = http($c, 'POST', $base . '/register', valid(['full_name' => '<script>alert(1)</script>']) + ['csrf_token' => token($c, $base, '/register')]);
check('X-d', 'Security', 'A name containing HTML tags is rejected by the server', $r['status'] === 422, "HTTP {$r['status']}");

$c = client(); $victim = 'member@krafborneo.test'; $codes = [];
for ($i = 1; $i <= 6; $i++) { $tok = token($c, $base); $r = http($c, 'POST', $base . '/login', ['csrf_token' => $tok, 'email' => $victim, 'password' => 'wrong' . $i]); $codes[] = $r['status']; }
$tok = token($c, $base); $r = http($c, 'POST', $base . '/login', ['csrf_token' => $tok, 'email' => $victim, 'password' => 'Kraf@Sarawak2026']);
check('X-e', 'Security', 'After 5 wrong passwords the account is locked out for 15 minutes, even with the right password', $codes === [401, 401, 401, 401, 401, 429] && $r['status'] === 429, 'statuses ' . implode(',', $codes) . ", then correct password HTTP {$r['status']}");
$pdo->exec("DELETE FROM login_attempts WHERE email = 'member@krafborneo.test'");

$c = client();
$r = http($c, 'GET', $base . '/does-not-exist');
check('X-f', 'Failure', 'Unknown address shows a clean 404 page without paths or stack traces', $r['status'] === 404 && !preg_match('#/home/|\.php|Stack trace|Fatal error|PDOException#i', $r['body']), "HTTP {$r['status']}");
$r = http($c, 'GET', $base . '/register', [], ['Accept: application/json']);
$r = http($c, 'POST', $base . '/login', ['x' => 1]);
check('X-g', 'Failure', 'Bad POST (no token) gives a clean 403 message, no technical detail', $r['status'] === 403 && !preg_match('#/home/|Stack trace|Fatal error|PDOException#i', $r['body']), "HTTP {$r['status']}");

// ---------------------------------------------------------------- cleanup + report
$pdo->exec("DELETE FROM users WHERE email LIKE 't.%@example.com'");

$w = [7, 15, 74, 5];
printf("%-7s %-15s %-74s %-5s\n", 'ID', 'Category', 'Check', 'Result');
echo str_repeat('-', 108), "\n";
foreach ($results as [$id, $cat, $what, $res, $actual]) {
    printf("%-7s %-15s %-74s %-5s\n", $id, $cat, mb_strimwidth($what, 0, 74, '...'), $res);
    if ($res === 'FAIL') echo "        actual: $actual\n";
}
echo str_repeat('-', 108), "\n";
echo "Passed: $pass   Failed: $fail\n";
file_put_contents(__DIR__ . '/last_results.json', json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
exit($fail > 0 ? 1 : 0);
