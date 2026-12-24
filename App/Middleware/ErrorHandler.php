<?php

declare(strict_types=1);

namespace App\Middleware;

use Throwable;

class ErrorHandler
{
    public static function register(bool $isProduction = true, string $logFile = ''): void
    {
        if ($logFile === '') {
            $logFile = dirname(__DIR__, 2)
                . DIRECTORY_SEPARATOR . 'storage'
                . DIRECTORY_SEPARATOR . 'logs'
                . DIRECTORY_SEPARATOR . 'app_error.log';
        }

        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }

        ini_set('log_errors', '1');
        ini_set('error_log', $logFile);
        ini_set('display_errors', $isProduction ? '0' : '1');
        error_reporting(E_ALL);

        set_exception_handler(static function (Throwable $e) use ($isProduction, $logFile): void {
            $message = sprintf(
                "[%s] %s: %s in %s:%d\nStack trace:\n%s\n\n",
                date('Y-m-d H:i:s'),
                $e::class,
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
                $e->getTraceAsString()
            );

            if (@error_log($message, 3, $logFile) === false) {
                error_log($message);
            }

            if (!headers_sent()) {
                http_response_code(500);
            }

            if ($isProduction) {
                echo 'Terjadi kesalahan internal pada sistem. Silakan coba beberapa saat lagi atau hubungi administrator.';
            } else {
                echo '<pre>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</pre>';
            }
            exit;
        });
    }
}
