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
        $data = $this->readRecord($identifier);
        $now  = time();

        if ($data === null || $now > (int)$data['expires_at']) {
            $data = [
                'attempts'   => 1,
                'expires_at' => $now + $this->decaySeconds,
            ];
        } else {
            $data['attempts'] = (int)$data['attempts'] + 1;
        }

        file_put_contents($this->getFilePath($identifier), json_encode($data), LOCK_EX);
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
        $decoded = json_decode((string)file_get_contents($file), true);
        return is_array($decoded) ? $decoded : null;
    }
}
