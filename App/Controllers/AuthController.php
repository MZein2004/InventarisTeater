<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Entities\Peminjam;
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
            'infoMessage'    => isset($_GET['auth_required']) ? 'Silakan masuk atau daftar akun terlebih dahulu untuk mengajukan peminjaman.' : '',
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

        $user = (new Peminjam())->login($email, $password);
        if (!$user) {
            $percobaan = (int)($_SESSION['login_attempts'] ?? 0) + 1;
            $_SESSION['login_attempts'] = $percobaan;

            if ($percobaan >= 5) {
                $_SESSION['login_lock_until'] = $sekarang + 180;
                $pesan = 'Terlalu banyak percobaan login gagal (5x). Akun dikunci sementara selama 3 menit.';
            } else {
                $sisa  = 5 - $percobaan;
                $pesan = "Email atau password salah. Sisa percobaan: {$sisa} kali.";
            }

            $this->render('auth/login', [
                'errorMessage' => $pesan,
                'redirect'     => $redirect,
            ]);
            return;
        }

        // Login berhasil: reset penghitung, perbarui ID sesi (anti Session Fixation) & rotasi token CSRF
        unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);
        session_regenerate_id(true);
        $_SESSION['csrf_token']  = bin2hex(random_bytes(32));
        $_SESSION['id_pengguna'] = $user['id_pengguna'];
        $_SESSION['nama']        = $user['nama'];
        $_SESSION['role']        = $user['role'];

        if ($redirect === 'keranjang' && $user['role'] !== 'admin') {
            $this->redirect('page=keranjang');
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
        $peminjam = new Peminjam();

        if ($err = $peminjam->validate($_POST, true)) {
            $this->redirect('page=register&error=' . urlencode(implode(' ', $err)));
        }
        if (($_POST['password'] ?? '') !== ($_POST['konfirmasi_password'] ?? '')) {
            $this->redirect('page=register&error=' . urlencode('Konfirmasi password tidak cocok.'));
        }
        if (trim((string)($_POST['no_id'] ?? '')) === '') {
            $this->redirect('page=register&error=' . urlencode('NIM / NIK / Nomor Identitas wajib diisi.'));
        }
        if ($peminjam->findByEmail((string)$_POST['email'])) {
            $this->redirect('page=register&error=' . urlencode('Email sudah terdaftar. Silakan gunakan email lain.'));
        }

        $peminjam->registrasi($_POST);
        $this->redirect('page=login&registered=1');
    }

    /* ================= ALUR RESET PASSWORD ================= */

    /** Langkah 1: Halaman meminta input email akun */
    public function showLupaPassword(): void
    {
        if (isset($_SESSION['id_pengguna'])) {
            $this->redirect('page=dashboard');
        }

        $this->render('auth/lupa_password', [
            'errorMessage' => $_GET['error'] ?? '',
        ]);
    }

    /** Langkah 2: Mencocokkan email & menghapus password lama akun */
    public function cekEmailReset(): void
    {
        $this->requirePost();
        $email    = trim((string)($_POST['email'] ?? ''));
        $pengguna = new Pengguna();

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirect('page=lupa-password&error=' . urlencode('Masukkan alamat email yang valid.'));
        }

        $user = $pengguna->findByEmail($email);
        if (!$user) {
            $this->redirect('page=lupa-password&error=' . urlencode('Email tidak ditemukan atau belum terdaftar.'));
        }

        // Hapus password lama di database dan simpan target akun di sesi
        $pengguna->hapusPasswordLama((string)$user['id_pengguna']);
        $_SESSION['reset_user_id'] = $user['id_pengguna'];
        $_SESSION['reset_email']   = $user['email'];

        $this->redirect('page=reset-password');
    }

    /** Langkah 3: Halaman mengisi password baru */
    public function showResetPassword(): void
    {
        if (empty($_SESSION['reset_user_id'])) {
            $this->redirect('page=lupa-password&error=' . urlencode('Silakan masukkan email akun terlebih dahulu.'));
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

        if ($idPengguna === '') {
            $this->redirect('page=lupa-password');
        }

        $passwordBaru = (string)($_POST['password_baru'] ?? '');
        $konfirmasi   = (string)($_POST['konfirmasi_password'] ?? '');

        if (strlen($passwordBaru) < 6) {
            $this->redirect('page=reset-password&error=' . urlencode('Password baru minimal 6 karakter.'));
        }
        if ($passwordBaru !== $konfirmasi) {
            $this->redirect('page=reset-password&error=' . urlencode('Konfirmasi password baru tidak cocok.'));
        }

        (new Pengguna())->simpanPasswordBaru($idPengguna, $passwordBaru);

        unset($_SESSION['reset_user_id'], $_SESSION['reset_email']);
        $this->redirect('page=login&reset=1');
    }

    public function logout(): void
    {
        (new Pengguna())->logout();
        $this->redirect('page=login');
    }
}
