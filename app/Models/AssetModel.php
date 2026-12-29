<?php

namespace App\Models;

use CodeIgniter\Model;

class AssetModel extends Model
{
    public const STATUS_CHOICES = [
        'TERSEDIA'    => 'Tersedia',
        'DIPAKAI'     => 'Sedang Dipakai',
        'RUSAK'       => 'Rusak',
        'MAINTENANCE' => 'Maintenance',
        'HILANG'      => 'Hilang',
        'TIDAK_LAYAK' => 'Tidak Layak Pakai',
    ];

    // Sort values the UI sends; anything else would reach ORDER BY unescaped.
    public const SORT_CHOICES = ['name', '-name', 'status', '-status', 'created_at', '-created_at'];

    protected $table         = 'assets';
    protected $returnType    = 'object';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'name', 'serial_number', 'barcode_id', 'kategori_id', 'lokasi_id', 'purchase_date', 'price', 'status', 'note',
        'current_user', 'current_dept', 'prev_user', 'prev_dept',
    ];

    public function withNames(): static
    {
        return $this->select('assets.*, kategori.nama as kategori_nama, lokasi.nama as lokasi_nama')
            ->join('kategori', 'kategori.id = assets.kategori_id', 'left')
            ->join('lokasi', 'lokasi.id = assets.lokasi_id', 'left');
    }

    public function filter(string $query, string $category, string $location, string $status): static
    {
        if ($query !== '') {
            // CI4 emits ESCAPE '!' but leaves the wildcards in the value alone.
            $query = strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']);

            $this->groupStart()
                ->like('assets.name', $query, insensitiveSearch: true)
                ->orLike('assets.serial_number', $query, insensitiveSearch: true)
                ->orLike('assets.barcode_id', $query, insensitiveSearch: true)
                ->orLike('assets.current_user', $query, insensitiveSearch: true)
                ->orLike('assets.current_dept', $query, insensitiveSearch: true)
                ->groupEnd();
        }

        if ($category !== '') {
            $this->where('assets.kategori_id', (int) $category);
        }

        if ($location !== '') {
            $this->where('assets.lokasi_id', (int) $location);
        }

        if ($status !== '') {
            $this->where('assets.status', $status);
        }

        return $this;
    }

    public function sortBy(string $sort): static
    {
        // Imports create many rows per second, so id keeps paging stable on equal values.
        return $this->orderBy('assets.' . ltrim($sort, '-'), str_starts_with($sort, '-') ? 'DESC' : 'ASC')
            ->orderBy('assets.id', 'ASC');
    }

    public function totalValuation(): float
    {
        return (float) $this->builder()->selectSum('price')->get()->getRow()->price;
    }
}
