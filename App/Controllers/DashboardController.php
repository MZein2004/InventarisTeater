<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Entities\BarangInventaris;
use App\Entities\Denda;
use App\Entities\TransaksiPenyewaan;
use App\Middleware\AuthMiddleware;

class DashboardController extends BaseController
{
    public function index(): void
    {
        AuthMiddleware::check();
        $trx = new TransaksiPenyewaan();

        if (($_SESSION['role'] ?? '') === 'admin') {
            $inv = new BarangInventaris();
            $ops = $trx->getRingkasanOperasional();

            $this->render('dashboard/admin', [
                'stats'            => $inv->getStatistikDashboard(),
                'opsSummary'       => $ops,
                'actionQueue'      => $trx->getPerluTindakan(6),
                'recentRentals'    => $trx->getTerbaru(6),
                'monthlyTrend'     => $trx->getTrenBulanan(6),
                'categoryStats'    => $inv->getDistribusiKategori(),
                'activeRentals'    => array_slice($trx->getPenyewaanAktif(), 0, 5),
                'inventoryAlerts'  => $inv->getStokKritisAtauPerbaikan(5),
                'fineSummary'      => (new Denda())->getRingkasan(),
                'pendingCount'     => $ops['menunggu_persetujuan'] + $ops['menunggu_bayar'],
                'pendingCount' => (int)($ops['menunggu_persetujuan'] ?? 0) + (int)($ops['menunggu_bayar'] ?? 0),
            ]);
            return;
        }

        $this->render('dashboard/penyewa', [
            'userStats' => $trx->getStatistikPenyewa((string)$_SESSION['id_pengguna']),
        ]);
    }
}
