<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');

function cfg(): array {
    static $c = null;
    if ($c === null) { $c = require __DIR__ . '/../config.php'; }
    return $c;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $d = cfg()['db'];
        $pdo = new PDO(
            "mysql:host={$d['host']};port={$d['port']};dbname={$d['name']};charset=utf8mb4",
            $d['user'], $d['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}

class ApiError extends Exception {
    public int $status;
    public string $kode;
    public array $extra;
    public function __construct(int $status, string $pesan, string $kode = 'ERROR', array $extra = []) {
        parent::__construct($pesan);
        $this->status = $status;
        $this->kode = $kode;
        $this->extra = $extra;
    }
}

function respond(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function input(): array {
    static $b = null;
    if ($b === null) {
        $raw = file_get_contents('php://input');
        $b = ($raw === '' || $raw === false) ? [] : json_decode($raw, true);
        if (!is_array($b)) { throw new ApiError(400, 'Body harus berupa JSON yang valid.', 'BODY_TIDAK_VALID'); }
    }
    return $b;
}

function to_int($v): ?int {
    if (is_int($v)) return $v;
    if (is_float($v) && floor($v) == $v && abs($v) < 1e12) return (int) $v;
    if (is_string($v) && preg_match('/^-?\d{1,12}$/', $v)) return (int) $v;
    return null;
}

function str_field(array $b, string $k, int $max, bool $wajib = true): ?string {
    $v = $b[$k] ?? null;
    if ($v === null || (is_string($v) && trim($v) === '')) {
        if ($wajib) throw new ApiError(422, "Field '$k' wajib diisi.", 'VALIDASI');
        return null;
    }
    if (!is_string($v)) throw new ApiError(422, "Field '$k' harus berupa teks.", 'VALIDASI');
    $v = trim($v);
    if (mb_strlen($v) > $max) throw new ApiError(422, "Field '$k' maksimal $max karakter.", 'VALIDASI');
    return $v;
}

function int_field(array $b, string $k, int $min = 0): int {
    $v = to_int($b[$k] ?? null);
    if ($v === null || $v < $min) throw new ApiError(422, "Field '$k' harus berupa bilangan bulat minimal $min.", 'VALIDASI');
    return $v;
}

function qs(string $k): string {
    $v = $_GET[$k] ?? '';
    return is_string($v) ? trim($v) : '';
}

function like(string $s): string {
    return '%' . addcslashes($s, '%_\\') . '%';
}

function auth(): array {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($h === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) { if (strtolower($k) === 'authorization') $h = $v; }
    }
    if (!preg_match('/^Bearer\s+([a-f0-9]{64})$/i', $h, $m)) {
        throw new ApiError(401, 'Perlu login. Kirim header Authorization: Bearer <token>.', 'BELUM_LOGIN');
    }
    $st = db()->prepare('SELECT p.id, p.username, p.nama, p.peran FROM token t JOIN pengguna p ON p.id = t.pengguna_id
                         WHERE t.token_hash = ? AND t.kadaluarsa > NOW()');
    $st->execute([hash('sha256', strtolower($m[1]))]);
    $u = $st->fetch();
    if (!$u) throw new ApiError(401, 'Token tidak valid atau sudah kedaluwarsa. Silakan login lagi.', 'TOKEN_TIDAK_VALID');
    $u['id'] = (int) $u['id'];
    return $u;
}

// ---------- Auth ----------
function h_login(?array $u): void {
    $b = input();
    $user = str_field($b, 'username', 50);
    $pass = (string) ($b['password'] ?? '');
    if ($pass === '') throw new ApiError(422, "Field 'password' wajib diisi.", 'VALIDASI');
    $st = db()->prepare('SELECT * FROM pengguna WHERE username = ?');
    $st->execute([$user]);
    $r = $st->fetch();
    if (!$r || !password_verify($pass, $r['password_hash'])) {
        throw new ApiError(401, 'Nama pengguna atau kata sandi salah.', 'LOGIN_GAGAL');
    }
    $tok = bin2hex(random_bytes(32));
    $jam = (int) cfg()['token_ttl_jam'];
    db()->prepare("INSERT INTO token(token_hash, pengguna_id, kadaluarsa) VALUES(?, ?, DATE_ADD(NOW(), INTERVAL $jam HOUR))")
        ->execute([hash('sha256', $tok), $r['id']]);
    db()->exec('DELETE FROM token WHERE kadaluarsa < NOW()');
    respond(['sukses' => true, 'token' => $tok,
        'pengguna' => ['id' => (int) $r['id'], 'username' => $r['username'], 'nama' => $r['nama'], 'peran' => $r['peran']]]);
}

function h_logout(?array $u): void {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/^Bearer\s+([a-f0-9]{64})$/i', $h, $m)) {
        db()->prepare('DELETE FROM token WHERE token_hash = ?')->execute([hash('sha256', strtolower($m[1]))]);
    }
    respond(['sukses' => true, 'pesan' => 'Berhasil keluar.']);
}

function h_me(?array $u): void {
    respond(['sukses' => true, 'pengguna' => $u]);
}
