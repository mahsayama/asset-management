<?php

namespace App\Controllers;

use App\Models\AssetModel;

class Dashboard extends BaseController
{
    public function index(): string
    {
        $assets = model(AssetModel::class);

        return $this->render('dashboard/index', [
            'title'             => 'Dashboard',
            'subtitle'          => 'Overview aset IT perusahaan',
            'total_assets'      => $assets->countAllResults(),
            'count_dipakai'     => $assets->where('status', 'DIPAKAI')->countAllResults(),
            'count_tersedia'    => $assets->where('status', 'TERSEDIA')->countAllResults(),
            'count_rusak'       => $assets->where('status', 'RUSAK')->countAllResults(),
            'count_tidak_layak' => $assets->where('status', 'TIDAK_LAYAK')->countAllResults(),
            'recent_assets'     => $assets->withNames()->sortBy('-created_at')->findAll(5),
        ]);
    }
}
