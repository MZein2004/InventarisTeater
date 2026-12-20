<?php

declare(strict_types=1);

namespace App\Middleware;

class LoginRateLimiter
{
    private int $maxAttempts;
    private int $decaySeconds;
    private string $storageDir;

    public function __construct(int $maxAttempts = 5, int $decaySeconds = 900)
    {
        $this->maxAttempts  = $maxAttempts;
        $this->decaySeconds = $decaySeconds;
        $this->storageDir   = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . 'teater_rate_limit';

        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0750, true);
        }
    }

    public function isBlocked(string $identifier): bool
    {
        $data = $this->readRecord($identifier);
        if ($data === null) {
            return false;
        }
        if (time() > (int)$data['expires_at']) {
            $this->clear($identifier);
            return false;
        }
        return (int)$data['attempts'] >= $this->maxAttempts;
    }

    public function getRemainingSeconds(string $identifier): int
    {
        $data = $this->readRecord($identifier);
        if ($data === null) {
            return 0;
        }
        return max(0, (int)$data['expires_at'] - time());
    }

    public function hit(string $identifier): void
    {
        $file = $this->getFilePath($identifier);
        $fp   = @fopen($file, 'c+');
        if ($fp === false) {
            return;
        }

        try {
            if (!flock($fp, LOCK_EX)) {
                return;
            }

            $raw  = stream_get_contents($fp);
            $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            $now  = time();

            if (!is_array($data) || !isset($data['expires_at'], $data['attempts']) || $now > (int)$data['expires_at']) {
                $data = [
                    'attempts'   => 1,
                    'expires_at' => $now + $this->decaySeconds,
                ];
            } else {
                $data['attempts'] = (int)$data['attempts'] + 1;
            }

            $encoded = json_encode($data);
            if ($encoded === false) {
                return;
            }

            rewind($fp);
            ftruncate($fp, 0);
            fwrite($fp, $encoded);
            fflush($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }
    }

    public function clear(string $identifier): void
    {
        $file = $this->getFilePath($identifier);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private function getFilePath(string $identifier): string
    {
        $ip  = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $key = hash('sha256', strtolower(trim($identifier)) . '|' . $ip);
        return $this->storageDir . DIRECTORY_SEPARATOR . $key . '.json';
    }

    private function readRecord(string $identifier): ?array
    {
        $file = $this->getFilePath($identifier);
        if (!is_file($file)) {
            return null;
        }

        $fp = @fopen($file, 'rb');
        if ($fp === false) {
            return null;
        }

        try {
            if (!flock($fp, LOCK_SH)) {
                return null;
            }
            $raw = stream_get_contents($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }

        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        return is_array($decoded) && isset($decoded['expires_at'], $decoded['attempts'])
            ? $decoded
            : null;
    }
}
