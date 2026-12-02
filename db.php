<?php
// db.php — configuration, security headers, PDO connection, helpers and navbar

// ---------- DB CONFIG ----------
// Credentials live in config.php, which is not committed to Git.
// Copy config.example.php to config.php and edit it.
// If config.php is missing, the environment variables KK_DB_HOST, KK_DB_NAME,
// KK_DB_USER and KK_DB_PASS are used instead.
$kkConfig = is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];
define('DB_HOST', $kkConfig['host'] ?? (getenv('KK_DB_HOST') ?: 'localhost'));
define('DB_NAME', $kkConfig['name'] ?? (getenv('KK_DB_NAME') ?: 'kiwi_kloset'));
define('DB_USER', $kkConfig['user'] ?? (getenv('KK_DB_USER') ?: 'root'));
define('DB_PASS', $kkConfig['pass'] ?? (getenv('KK_DB_PASS') ?: ''));

// ---------- SECURITY HEADERS ----------
function send_security_headers() {
  if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer-when-downgrade');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline';");
  }
}
send_security_headers();

// ---------- PDO CONNECTION ----------
function db() {
  static $pdo = null;
  if ($pdo === null) {
    try {
      $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
          PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
          PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
          PDO::ATTR_EMULATE_PREPARES   => false,
        ]
      );
    } catch (Throwable $e) {
      // Log the detail for the developer; show visitors a generic message.
      error_log('Kiwi Kloset DB connection failed: ' . $e->getMessage());
      http_response_code(500);
      echo '<h1>Database connection failed</h1>';
      echo '<p>Check the settings in <code>config.php</code> and that MySQL is running.</p>';
      exit;
    }
  }
  return $pdo;
}

// ---------- HELPERS ----------
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function in_get_int($key, $min = 1) {
  if (!isset($_GET[$key]) || !is_string($_GET[$key])) return null;
  $v = trim($_GET[$key]);
  if (!ctype_digit($v)) return null;
  $i = (int)$v;
  return $i >= $min ? $i : null;
}

function in_get_string($key, $maxLength = 100) {
  if (!isset($_GET[$key]) || !is_string($_GET[$key])) return '';
  return substr(trim($_GET[$key]), 0, $maxLength);
}

function in_enum($key, $allowed, $default = null) {
  $v = $_GET[$key] ?? $default;
  return in_array($v, $allowed, true) ? $v : $default;
}

// ---------- CSRF PROTECTION (used by the Add form) ----------
// Call csrf_token() before any output is sent, because it starts the session.
function csrf_token() {
  if (session_status() !== PHP_SESSION_ACTIVE) session_start();
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}

function csrf_valid($token) {
  if (session_status() !== PHP_SESSION_ACTIVE) session_start();
  return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

// ---------- NAVBAR ----------
function nav($active = '') {
  $items = [
    'Home'    => 'index.php',
    'Rentals' => 'rentals.php',
    'Add'     => 'add.php',
    'Stats'   => 'stats.php'
  ];
  echo '<header class="topbar">';
  echo '<div class="brand"><span class="kiwi">🥝</span> Kiwi Kloset <small>Staff</small></div>';
  echo '<nav class="tabs"><ul>';
  foreach ($items as $label => $href) {
    $is = (strtolower($active) === strtolower($label)) ? ' class="active"' : '';
    echo '<li' . $is . '><a href="' . h($href) . '">' . h($label) . '</a></li>';
  }
  echo '</ul></nav></header>';
}
