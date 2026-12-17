<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Entities\Penyewa;
use App\Entities\Pengguna;

class AuthController extends BaseController
{
    public function index(): void
    {
        $this->showLogin();
    }

    public function showLogin(): void
    {
        if (isset($_SESSION['id_pengguna'])) {
            $this->redirect('page=dashboard');
        }

        if (($_GET['redirect'] ?? '') === 'keranjang') {
            $_SESSION['redirect_after_login'] = 'page=keranjang';
        }

        $successMsg = '';
        if (isset($_GET['registered'])) {
            $successMsg = 'Registrasi berhasil! Silakan masuk untuk melanjutkan.';
        } elseif (isset($_GET['reset'])) {
            $successMsg = 'Password berhasil diperbarui! Silakan login dengan password baru Anda.';
        }

        $this->render('auth/login', [
            'errorMessage'   => isset($_GET['error']) ? 'Email atau password salah.' : '',
            'successMessage' => $successMsg,
            'infoMessage'    => isset($_GET['auth_required']) ? 'Silakan masuk atau daftar akun terlebih dahulu untuk mengajukan penyewaan.' : '',
        ]);
    }

    public function login(): void
    {
        $this->requirePost();

        $sekarang    = time();
        $terkunciSmp = (int)($_SESSION['login_lock_until'] ?? 0);
        if ($sekarang < $terkunciSmp) {
            $sisaDetik = $terkunciSmp - $sekarang;
            $this->render('auth/login', [
                'errorMessage' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$sisaDetik} detik.",
                'redirect'     => trim((string)($_POST['redirect'] ?? '')),
            ]);
            return;
        }

        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $redirect = trim((string)($_POST['redirect'] ?? ''));

        $rateLimiter = new \App\Middleware\LoginRateLimiter(maxAttempts: 5, decaySeconds: 900);

        if ($rateLimiter->isBlocked($email)) {
            $menit = (int)ceil($rateLimiter->getRemainingSeconds($email) / 60);
            $this->render('auth/login', [
                'errorMessage' => "Terlalu banyak percobaan login gagal. Coba lagi dalam {$menit} menit.",
                'redirect'     => $redirect,
            ]);
            return;
        }

        $user = (new Penyewa())->login($email, $password);
        if (!$user) {
            $rateLimiter->hit($email);
            $this->render('auth/login', [
                'errorMessage' => 'Email atau password salah.',
                'redirect'     => $redirect,
            ]);
            return;
        }

        $rateLimiter->clear($email);
        \App\Middleware\SecurityMiddleware::regenerateSessionOnLogin();

        // Login berhasil: reset penghitung, perbarui ID sesi (anti Session Fixation) & rotasi token CSRF
        $redirectSession = trim((string)($_SESSION['redirect_after_login'] ?? ''));
        unset($_SESSION['redirect_after_login']);

        $tujuanRedirect = $redirect !== '' ? $redirect : $redirectSession;
        $allowedRedirects = [
            'page=keranjang',
            'page=penyewaan-saya',
            'page=katalog',
        ];

        if ($tujuanRedirect !== '' && in_array($tujuanRedirect, $allowedRedirects, true) && $user['role'] !== 'admin') {
            $this->redirect($tujuanRedirect);
        }

        $this->redirect('page=dashboard');
    }

    public function showRegister(): void
    {
        if (isset($_SESSION['id_pengguna'])) {
            $this->redirect('page=dashboard');
        }

        $this->render('auth/register', [
            'errorMessage' => $_GET['error'] ?? '',
        ]);
    }

    public function register(): void
    {
        $this->requirePost();
        $penyewa = new Penyewa();

        if ($err = $penyewa->validate($_POST, true)) {
            $this->redirect('page=register&error=' . urlencode(implode(' ', $err)));
        }
        if (($_POST['password'] ?? '') !== ($_POST['konfirmasi_password'] ?? '')) {
            $this->redirect('page=register&error=' . urlencode('Konfirmasi password tidak cocok.'));
        }

        $email = trim((string)($_POST['email'] ?? ''));
        $noId  = trim((string)($_POST['no_id'] ?? ''));
        if ($noId === '') {
            $this->redirect('page=register&error=' . urlencode('NIM / NIK / Nomor Identitas wajib diisi.'));
        }
        if ($penyewa->findByEmail($email)) {
            $this->redirect('page=register&error=' . urlencode('Email sudah terdaftar. Silakan gunakan email lain.'));
        }
        if ($penyewa->findById($noId)) { // sesuaikan jika nama method di Pengguna.php berbeda
            $this->redirect('page=register&error=' . urlencode('Nomor identitas (NIM / NIK) sudah terdaftar.'));
        }

        $penyewa->registrasi($_POST);
        $this->redirect('page=login&registered=1');
    }

/* ================= ALUR RESET PASSWORD ================= */

    /** Langkah 1: Halaman meminta input email & nomor identitas akun */
    public function showLupaPassword(): void
    {
        if (isset($_SESSION['id_pengguna'])) {
            $this->redirect('page=dashboard');
        }

        $this->render('auth/lupa_password', [
            'errorMessage' => $_GET['error'] ?? '',
        ]);
    }

    /** Langkah 2: Mencocokkan email + no_id dengan rate limiting dan sesi 10 menit */
    public function cekEmailReset(): void
    {
        $this->requirePost();

        $sekarang    = time();
        $terkunciSmp = (int)($_SESSION['reset_lock_until'] ?? 0);
        if ($sekarang < $terkunciSmp) {
            $sisaDetik = $terkunciSmp - $sekarang;
            $this->redirect('page=lupa-password&error=' . urlencode(
                "Terlalu banyak percobaan verifikasi gagal. Silakan coba lagi dalam {$sisaDetik} detik."
            ));
        }

        $email = trim((string)($_POST['email'] ?? ''));
        $noId  = trim((string)($_POST['no_id'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirect('page=lupa-password&error=' . urlencode('Masukkan alamat email yang valid.'));
        }
        if ($noId === '') {
            $this->redirect('page=lupa-password&error=' . urlencode('Nomor identitas (NIM / NIK) wajib diisi.'));
        }

        $pengguna = new Pengguna();
        // Pastikan email dan no_id cocok pada satu akun yang sama
        $user = $pengguna->findByEmailAndNoId($email, $noId);

        if (!$user) {
            $percobaan = (int)($_SESSION['reset_attempts'] ?? 0) + 1;
            $_SESSION['reset_attempts'] = $percobaan;

            if ($percobaan >= 5) {
                $_SESSION['reset_lock_until'] = $sekarang + 600; // Kunci 10 menit
                $pesan = 'Terlalu banyak percobaan gagal (5x). Fitur reset dikunci sementara selama 10 menit.';
            } else {
                $sisa  = 5 - $percobaan;
                $pesan = "Kombinasi email dan nomor identitas tidak cocok. Sisa percobaan: {$sisa} kali.";
            }

            $this->redirect('page=lupa-password&error=' . urlencode($pesan));
        }

        // Verifikasi berhasil: reset penghitung, rotasi ID sesi, dan beri batas waktu sesi 10 menit
        unset($_SESSION['reset_attempts'], $_SESSION['reset_lock_until']);
        session_regenerate_id(true);
        $_SESSION['csrf_token']       = bin2hex(random_bytes(32));
        $_SESSION['reset_user_id']    = $user['id_pengguna'];
        $_SESSION['reset_email']      = $user['email'];
        $_SESSION['reset_expires_at'] = $sekarang + 600;

        $this->redirect('page=reset-password');
    }

    /** Langkah 3: Halaman mengisi password baru */
    public function showResetPassword(): void
    {
        if (empty($_SESSION['reset_user_id']) || time() > (int)($_SESSION['reset_expires_at'] ?? 0)) {
            unset($_SESSION['reset_user_id'], $_SESSION['reset_email'], $_SESSION['reset_expires_at']);
            $this->redirect('page=lupa-password&error=' . urlencode(
                'Sesi reset password tidak valid atau sudah kedaluwarsa (batas 10 menit). Silakan ulangi verifikasi.'
            ));
        }

        $this->render('auth/reset_password', [
            'emailTarget'  => $_SESSION['reset_email'] ?? '',
            'errorMessage' => $_GET['error'] ?? '',
        ]);
    }

    /** Langkah 4: Menyimpan password baru dan kembali ke halaman login */
    public function prosesResetPassword(): void
    {
        $this->requirePost();
        $idPengguna = (string)($_SESSION['reset_user_id'] ?? '');

        if ($idPengguna === '' || time() > (int)($_SESSION['reset_expires_at'] ?? 0)) {
            unset($_SESSION['reset_user_id'], $_SESSION['reset_email'], $_SESSION['reset_expires_at']);
            $this->redirect('page=lupa-password&error=' . urlencode(
                'Sesi reset password telah berakhir. Silakan verifikasi ulang.'
            ));
        }

        $passwordBaru = (string)($_POST['password_baru'] ?? '');
        $konfirmasi   = (string)($_POST['konfirmasi_password'] ?? '');

        if (strlen($passwordBaru) < 6) {
            $this->redirect('page=reset-password&error=' . urlencode('Password baru minimal 6 karakter.'));
        }
        if ($passwordBaru !== $konfirmasi) {
            $this->redirect('page=reset-password&error=' . urlencode('Konfirmasi password baru tidak cocok.'));
        }

        // Ganti baris lama menjadi 4 baris ini:
        $berhasil = (new Pengguna())->simpanPasswordBaru($idPengguna, $passwordBaru);
        if (!$berhasil) {
            $this->redirect('page=reset-password&error=' . urlencode('Gagal memperbarui password. Silakan coba lagi.'));
        }

        unset($_SESSION['reset_user_id'], $_SESSION['reset_email'], $_SESSION['reset_expires_at']);
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $this->redirect('page=login&reset=1');
    }

    public function logout(): void
    {
        (new Pengguna())->logout();
        $this->redirect('page=login');
    }
}
