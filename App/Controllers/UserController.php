<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Entities\Admin;
use App\Entities\Pengguna;
use App\Middleware\AuthMiddleware;

class UserController extends BaseController
{
    public function index(): void
    {
        AuthMiddleware::check(true);
        $this->render('user/index', [
            'users' => (new Admin())->getAllPengguna(),
        ]);
    }

    public function create(): void
    {
        AuthMiddleware::check(true);
        $this->render('user/form', ['user' => null]);
    }

    public function store(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $admin = new Admin();
        if ($err = $admin->validate($_POST, true)) {
            $this->redirect('page=pengguna&error=' . urlencode(implode(' ', $err)));
        }

        $dup = $admin->isDuplicateEmailOrNoId(
            (string)($_POST['email'] ?? ''),
            (string)($_POST['no_id'] ?? '')
        );
        if ($dup !== null) {
            $this->redirect('page=pengguna&error=' . urlencode($dup));
        }

        $ok = $admin->simpanPengguna($_POST);
        $this->redirect($ok
            ? 'page=pengguna&success=added'
            : 'page=pengguna&error=' . urlencode('Gagal menambahkan akun pengguna baru.'));
    }

    public function edit(): void
    {
        AuthMiddleware::check(true);
        $user = (new Admin())->findById(trim($_GET['id'] ?? ''));
        if (!$user) {
            $this->redirect('page=pengguna&error=' . urlencode('Pengguna tidak ditemukan.'));
        }
        $this->render('user/form', ['user' => $user]);
    }

    public function update(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $admin = new Admin();
        $id    = trim((string)($_POST['id_pengguna'] ?? ''));
        if ($id === '') {
            $this->redirect('page=pengguna&error=' . urlencode('ID pengguna tidak valid.'));
        }

        if ($err = $admin->validate($_POST, false)) {
            $this->redirect('page=pengguna&error=' . urlencode(implode(' ', $err)));
        }

        $dup = $admin->isDuplicateEmailOrNoId(
            (string)($_POST['email'] ?? ''),
            (string)($_POST['no_id'] ?? ''),
            $id
        );
        if ($dup !== null) {
            $this->redirect('page=pengguna&error=' . urlencode($dup));
        }

        $passwordBaru = (string)($_POST['password'] ?? '');
        if ($passwordBaru !== '' && strlen($passwordBaru) < 6) {
            $this->redirect('page=pengguna&error=' . urlencode('Password baru minimal 6 karakter.'));
        }

        $ok = $admin->updatePengguna($id, $_POST);
        $this->redirect($ok
            ? 'page=pengguna&success=updated'
            : 'page=pengguna&error=' . urlencode('Gagal memperbarui data pengguna.'));
    }

    public function delete(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $id = trim((string)($_POST['id_pengguna'] ?? ''));
        if ($id === '') {
            $this->redirect('page=pengguna&error=' . urlencode('ID pengguna tidak valid.'));
        }
        if ($id === (string)($_SESSION['id_pengguna'] ?? '')) {
            $this->redirect('page=pengguna&error=' . urlencode('Akun yang sedang digunakan tidak dapat dihapus.'));
        }

        try {
            (new Admin())->hapusPengguna($id);
            $this->redirect('page=pengguna&success=deleted');
        } catch (\RuntimeException $e) {
            $this->redirect('page=pengguna&error=' . urlencode($e->getMessage()));
        } catch (\Throwable $e) {
            error_log('[UserController::delete] ' . $e->getMessage());
            $this->redirect('page=pengguna&error=' . urlencode('Gagal menghapus pengguna. Silakan coba lagi.'));
        }
    }

    public function profil(): void
    {
        AuthMiddleware::check();
        $this->render('profil/index', ['profil' => (new Pengguna())->findById((string)$_SESSION['id_pengguna'])]);
    }

    public function updateProfil(): void
    {
        AuthMiddleware::check();
        $this->requirePost();

        $pengguna = new Pengguna();
        if ($err = $pengguna->validate($_POST, false)) {
            $this->redirect('page=profil&error=' . urlencode(implode(' ', $err)));
        }

        $alamat = trim((string)($_POST['alamat'] ?? ''));
        if ($alamat !== '' && mb_strlen($alamat) < 10) {
            $this->redirect('page=profil&error=' . urlencode('Alamat pengiriman minimal 10 karakter, atau kosongkan jika belum ingin diisi.'));
        }

        $ok = $pengguna->updateProfil((string)$_SESSION['id_pengguna'], $_POST);
        if (!$ok) {
            $this->redirect('page=profil&error=' . urlencode('Email sudah digunakan akun lain atau gagal memperbarui profil.'));
        }

        $_SESSION['nama']    = trim((string)$_POST['nama']);
        $_SESSION['email']   = strtolower(trim((string)$_POST['email']));
        $_SESSION['telepon'] = trim((string)($_POST['no_telp'] ?? ''));
        $_SESSION['alamat']  = $alamat;
        $this->redirect('page=profil&success=1');
    }
}
