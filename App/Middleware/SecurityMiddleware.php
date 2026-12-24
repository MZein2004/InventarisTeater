<?php

declare(strict_types=1);

namespace App\Middleware;

class SecurityMiddleware
{
    private const CSRF_SESSION_KEY = 'csrf_token';

    public static function boot(): void
    {
        self::sendSecurityHeaders();
        self::initSecureSession();
        self::ensureCsrfToken();
        self::verifyPostRequest();
        self::startCsrfFormInjector();
    }

    private static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    }

    private static function initSecureSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE || headers_sent()) {
            return;
        }

        $forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        $isHttps        = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443)
            || ($forwardedProto === 'https');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function regenerateSessionOnLogin(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION[self::CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
        }
    }

    public static function getCsrfToken(): string
    {
        self::ensureCsrfToken();
        return (string)$_SESSION[self::CSRF_SESSION_KEY];
    }

    public static function validateRequestCsrf(): bool
    {
        $submittedToken = self::extractSubmittedCsrfToken();
        $sessionToken   = (string)($_SESSION[self::CSRF_SESSION_KEY] ?? '');

        return is_string($submittedToken)
            && $sessionToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }

    private static function extractSubmittedCsrfToken(): mixed
    {
        $submittedToken = $_POST[self::CSRF_SESSION_KEY] ?? null;
        if ($submittedToken === null || $submittedToken === '') {
            $submittedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        }
        return $submittedToken;
    }

    private static function ensureCsrfToken(): void
    {
        if (empty($_SESSION[self::CSRF_SESSION_KEY])) {
            $_SESSION[self::CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
        }
    }

    private static function verifyPostRequest(): void
    {
        if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
            return;
        }

        $contentType   = (string)($_SERVER['CONTENT_TYPE'] ?? '');
        $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        if (
            $contentLength > 0
            && empty($_POST)
            && empty($_FILES)
            && preg_match('#^\s*(application/x-www-form-urlencoded|multipart/form-data)\b#i', $contentType) === 1
        ) {
            http_response_code(413);
            exit('Ukuran data yang dikirim melebihi batas maksimal server (post_max_size).');
        }

        if (!self::validateRequestCsrf()) {
            http_response_code(403);
            exit('Akses ditolak: Token keamanan (CSRF) tidak valid atau sesi telah kedaluwarsa. Silakan muat ulang halaman.');
        }
    }

    private static function startCsrfFormInjector(): void
    {
        ob_start(static function (string $buffer): string {
            if ($buffer === '' || stripos($buffer, '<form') === false) {
                return $buffer;
            }

            foreach (headers_list() as $header) {
                if (stripos($header, 'Content-Type:') === 0 && stripos($header, 'text/html') === false) {
                    return $buffer;
                }
            }

            $token       = htmlspecialchars(self::getCsrfToken(), ENT_QUOTES, 'UTF-8');
            $hiddenInput = '<input type="hidden" name="csrf_token" value="' . $token . '">';

            $pattern = '/<(script|style|textarea)\b[^>]*>[\s\S]*?<\/\1>|<!--[\s\S]*?-->|(<form\b[^>]*\smethod\s*=\s*(?:"post"|\'post\'|post(?=[\s>\/]))[^>]*>)([\s\S]*?<\/form>)/i';

            $result = preg_replace_callback(
                $pattern,
                static function (array $m) use ($hiddenInput): string {
                    if (!isset($m[2], $m[3]) || $m[2] === '') {
                        return $m[0];
                    }
                    if (preg_match('/<input\b[^>]*\sname\s*=\s*(?:"csrf_token"|\'csrf_token\'|csrf_token(?=[\s>\/]))/i', $m[3]) === 1) {
                        return $m[0];
                    }
                    return $m[2] . "\n" . $hiddenInput . $m[3];
                },
                $buffer
            );

            if ($result === null) {
                error_log('[SecurityMiddleware] CSRF injector regex gagal: ' . preg_last_error_msg());
                return $buffer;
            }

            return $result;
        });
    }
}
