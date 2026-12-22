<?php
declare(strict_types=1);

// Helper yang dikongsi oleh semua endpoint dalam api/.
// Setiap endpoint: require __DIR__ . '/common.php'; kemudian guna $conn dan $userId.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function json_out(mixed $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(string $message, int $status = 400): never
{
    json_out(['error' => $message], $status);
}

set_exception_handler(function (Throwable $e): void {
    error_log('[SUPRO api] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo json_encode(['error' => 'Server error. Please try again.']);
});

require __DIR__ . '/connection.php';   // memberi $conn

// ---- Sesi: hanya pelajar yang sudah log masuk ----
session_start();
$userId = (int) ($_SESSION['user_id'] ?? 0);
$role   = $_SESSION['role'] ?? '';
session_write_close();   // lepaskan kunci sesi supaya permintaan selari tidak menunggu

if ($userId <= 0) {
    fail('Not logged in.', 401);
}
if ($role !== 'student') {
    // user_id admin ialah id dari jadual `admins`, bukan `users`
    fail('This page is for student accounts only.', 403);
}

// ---- Data rujukan ----
const FACULTIES = [
    'Fakulti Sains Maklumat'            => ['SI260', 'SI261', 'SI262', 'SI263'],
    'Fakulti Filem, Teater dan Animasi' => ['FF232', 'FF235', 'FF238', 'FF240'],
];

// Peserta dianggap berdaftar jika status 'Berdaftar' atau NULL (sama seperti participant_api.php lama)
const ACTIVE_SQL = "(ps.status_penyertaan = 'Berdaftar' OR ps.status_penyertaan IS NULL)";

const CATEGORY_EN = ['Lelaki' => 'Male', 'Perempuan' => 'Female', 'Terbuka' => 'Open'];
function cat_en(string $k): string { return CATEGORY_EN[$k] ?? $k; }

// ---- Helper pertanyaan ----
function q(mysqli $c, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $st = $c->prepare($sql);
    if ($types !== '') {
        $st->bind_param($types, ...$params);
    }
    $st->execute();
    return $st;
}

function q_one(mysqli $c, string $sql, string $types = '', array $params = []): ?array
{
    $st  = q($c, $sql, $types, $params);
    $row = $st->get_result()->fetch_assoc();
    $st->close();
    return $row ?: null;
}

function q_all(mysqli $c, string $sql, string $types = '', array $params = []): array
{
    $st   = q($c, $sql, $types, $params);
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
    return $rows;
}

function read_json(): array
{
    // Mewajibkan application/json menghalang borang merentas-laman daripada menghantar permintaan ini
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
        fail('Unsupported content type.', 415);
    }
    $data = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($data)) {
        fail('Invalid request body.', 400);
    }
    return $data;
}

function allow_methods(string ...$methods): string
{
    $m = $_SERVER['REQUEST_METHOD'];
    if (!in_array($m, $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        fail('Method not allowed.', 405);
    }
    return $m;
}

// Lajur `semester` tiada dalam supro.sql asal; ia ditambah oleh migrations/001_add_semester.sql
function has_semester_column(mysqli $c): bool
{
    static $has = null;
    if ($has === null) {
        $has = q_one(
            $c,
            "SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'profile_acc_info' AND COLUMN_NAME = 'semester'"
        ) !== null;
    }
    return $has;
}
