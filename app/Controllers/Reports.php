<?php

namespace App\Controllers;

use App\Models\AssetModel;
use App\Models\KategoriModel;
use App\Models\LokasiModel;
use App\Models\MasterModel;

class Reports extends BaseController
{
    public function index(): string
    {
        return $this->render('reports/index', [
            'title'           => 'Laporan Aset',
            'subtitle'        => 'Rekapitulasi & analisa data aset IT',
            'category_stats'  => $this->stats(model(KategoriModel::class), 'kategori_id', 'Tanpa Kategori'),
            'location_stats'  => $this->stats(model(LokasiModel::class), 'lokasi_id', 'Tanpa Lokasi'),
            'total_assets'    => model(AssetModel::class)->countAllResults(),
            'total_valuation' => model(AssetModel::class)->totalValuation(),
        ]);
    }

    public function exportCsv()
    {
        $assets = model(AssetModel::class)->withNames()->sortBy('-created_at')->findAll(10000);

        $output = fopen('php://temp', 'w+');
        $put    = static fn (array $row) => fputcsv($output, $row, escape: '');

        $put(['Nama Aset', 'Serial Number', 'Barcode ID', 'Kategori', 'Lokasi', 'User Saat Ini', 'Departemen', 'Status', 'Harga']);

        foreach ($assets as $asset) {
            $put([
                $asset->name,
                $asset->serial_number,
                $asset->barcode_id ?: '-',
                $asset->kategori_nama ?: '-',
                $asset->lokasi_nama ?: '-',
                $asset->current_user ?: '-',
                $asset->current_dept ?: '-',
                $asset->status,
                $asset->price ?: 0,
            ]);
        }

        return $this->response->download('laporan_aset_' . date('Y-m-d') . '.csv', stream_get_contents($output, -1, 0), true);
    }

    private function stats(MasterModel $master, string $column, string $emptyLabel): array
    {
        $assets = model(AssetModel::class);
        $stats  = [];

        foreach ($master->getAll() as $row) {
            $stats[] = ['nama' => $row->nama, 'count' => $assets->where($column, $row->id)->countAllResults()];
        }
        $stats[] = ['nama' => $emptyLabel, 'count' => $assets->where($column, null)->countAllResults()];

        return array_values(array_filter($stats, static fn ($stat) => $stat['count'] > 0));
    }
}
