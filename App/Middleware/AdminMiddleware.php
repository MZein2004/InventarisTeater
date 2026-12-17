<?php
// app/Middleware/AdminMiddleware.php
declare(strict_types=1);

namespace App\Middleware;

class AdminMiddleware
{
    public function handle(): void
    {
        AuthMiddleware::check(true);
    }
}
