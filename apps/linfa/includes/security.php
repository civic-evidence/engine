<?php
/**
 * ============================================================
 * LINFA — Security helpers
 * - CSRF token generation/validation
 * - Rate limiting (file-based, no Redis needed)
 * - Security headers
 * ============================================================
 */

// Session hardening - set secure cookie params before session_start()
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => true,       // HTTPS only
        'httponly' => true,       // No JavaScript access
        'samesite' => 'Strict',   // CSRF protection
    ]);
    session_start();
}

// ───────────────────────────────────────────────────────────────
// Security Headers
// ───────────────────────────────────────────────────────────────
/** Nonce of this response for the inline scripts allowed by the Content-Security-Policy. */
function linfa_csp_nonce(): string
{
    static $nonce = null;
    if ($nonce === null) {
        $nonce = base64_encode(random_bytes(18));
    }
    return $nonce;
}

function linfa_security_headers()
{
    // Previene click-jacking
    header('X-Frame-Options: SAMEORIGIN');
    // Previene MIME sniffing
    header('X-Content-Type-Options: nosniff');
    // XSS Protection (legacy browsers)
    header('X-XSS-Protection: 1; mode=block');
    // Referrer policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Permissions policy
    header('Permissions-Policy: geolocation=(self), camera=(self)');
    // HSTS - enforce HTTPS for 1 year
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    // CSP - Content Security Policy
    $hostOf = static function (string $url): string {
        $h = parse_url(str_replace(['{s}', '{z}', '{x}', '{y}', '{r}'], ['a', '0', '0', '0', ''], $url), PHP_URL_HOST) ?: '';
        return preg_replace('/^[a-z]\./', '*.', $h);
    };
    $tileHost = defined('MAP_TILE_URL') ? $hostOf(MAP_TILE_URL) : '';
    $geoHosts = trim((defined('GEOCODER_URL') ? $hostOf(GEOCODER_URL) : '') . ' ' . (defined('GEOCODER_FALLBACK_URL') ? $hostOf(GEOCODER_FALLBACK_URL) : ''));
    $csp  = "default-src 'self'; ";
    // Inline scripts run only with the nonce of this response; event attributes are refused
    $csp .= "script-src 'self' 'nonce-" . linfa_csp_nonce() . "'; ";
    $csp .= "style-src 'self' 'unsafe-inline'; ";
    $csp .= "img-src 'self' data: blob: $tileHost; ";
    $csp .= "font-src 'self'; ";
    $csp .= "connect-src 'self' $geoHosts; ";
    $csp .= "worker-src 'self' blob:; ";
    $csp .= "frame-ancestors 'self'";
    header("Content-Security-Policy: $csp");
}

// ───────────────────────────────────────────────────────────────
// Admin CSRF Token (separate from public forms to avoid conflicts)
// ───────────────────────────────────────────────────────────────
function linfa_csrf_token_admin()
{
    if (empty($_SESSION['csrf_admin_token'])) {
        $_SESSION['csrf_admin_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_admin_token'];
}

function linfa_csrf_field_admin()
{
    return '<input type="hidden" name="csrf_admin_token" value="' . htmlspecialchars(linfa_csrf_token_admin()) . '">';
}

function linfa_csrf_verify_admin()
{
    $token = $_POST['csrf_admin_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_admin_token'] ?? '', $token)) {
        return false;
    }
    // Rigenera dopo verifica
    $_SESSION['csrf_admin_token'] = bin2hex(random_bytes(32));
    return true;
}

// ───────────────────────────────────────────────────────────────
// Session Management
// ───────────────────────────────────────────────────────────────
function linfa_session_login()
{
    // Rigenerare ID sessione dopo login per prevenire session fixation
    session_regenerate_id(true);
}

// ───────────────────────────────────────────────────────────────
// Rate Limiting (file-based, per IP)
// ───────────────────────────────────────────────────────────────
function linfa_rate_limit($action = 'default', $maxAttempts = 10, $windowSeconds = 300, $record = true)
{
    // $record = false only reads the counter: used to count failed attempts
    // alone (the caller records the failure with a second call).
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $dir = sys_get_temp_dir() . '/linfa_ratelimit';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    linfa_tmp_cleanup($dir, 86400);

    $handle = @fopen($dir . '/' . md5($action . '_' . $ip) . '.json', 'c+');
    if (!$handle) {
        return true; // counters not available: the service is not blocked
    }
    flock($handle, LOCK_EX);
    $data = json_decode((string) stream_get_contents($handle), true);
    if (!is_array($data) || !isset($data['attempts']) || !is_array($data['attempts'])) {
        $data = ['attempts' => [], 'blocked_until' => 0];
    }

    $now = time();
    $allowed = true;
    if (($data['blocked_until'] ?? 0) > $now) {
        $allowed = false;
    } else {
        $data['attempts'] = array_values(array_filter($data['attempts'], function ($t) use ($now, $windowSeconds) {
            return ($now - $t) < $windowSeconds;
        }));
        if (count($data['attempts']) >= $maxAttempts) {
            $data['blocked_until'] = $now + $windowSeconds;
            $allowed = false;
        } elseif ($record) {
            $data['attempts'][] = $now;
        }
    }

    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode($data));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    return $allowed;
}

/** Now and then removes the files of a temporary folder older than $maxAge seconds. */
function linfa_tmp_cleanup(string $dir, int $maxAge): void
{
    if (random_int(1, 50) !== 1) {
        return;
    }
    $limit = time() - $maxAge;
    foreach (glob($dir . '/*') ?: [] as $file) {
        if (is_file($file) && filemtime($file) < $limit) {
            @unlink($file);
        }
    }
}

// ───────────────────────────────────────────────────────────────
// Settings helper (legge dalla tabella linfa_settings)
// ───────────────────────────────────────────────────────────────
function linfa_get_setting($pdo, $key, $default = null)
{
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM linfa_settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        $cache[$key] = ($val !== false) ? $val : $default;
    } catch (Exception $e) {
        $cache[$key] = $default;
    }
    return $cache[$key];
}

function linfa_set_setting($pdo, $key, $value)
{
    try {
        $stmt = $pdo->prepare("INSERT INTO linfa_settings (setting_key, setting_value) VALUES (?, ?)
                               ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute([$key, $value]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}
