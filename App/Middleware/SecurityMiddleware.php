<?php

declare(strict_types=1);

namespace App\Middleware;

class SecurityMiddleware
{
    private const CSRF_SESSION_KEY = 'csrf_token';

    /**
     * Inisialisasi seluruh proteksi dasar di entry point (index.php)
     */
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
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);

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

    private static function ensureCsrfToken(): void
    {
        if (empty($_SESSION[self::CSRF_SESSION_KEY])) {
            $_SESSION[self::CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
        }
    }

    private static function verifyPostRequest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }

        $submittedToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $sessionToken   = (string)($_SESSION[self::CSRF_SESSION_KEY] ?? '');

        if (!is_string($submittedToken) || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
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

            $result = preg_replace_callback(
                '/(<form\b[^>]*\bmethod=["\']?post["\']?[^>]*>)([\s\S]*?<\/form>)/i',
                static function (array $m) use ($hiddenInput): string {
                    if (preg_match('/<input\b[^>]*\bname=["\']csrf_token["\']/i', $m[2]) === 1) {
                        return $m[0];
                    }
                    return $m[1] . "\n" . $hiddenInput . $m[2];
                },
                $buffer
            );

            return is_string($result) ? $result : $buffer;
        });
    }
}
