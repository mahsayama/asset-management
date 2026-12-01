<?php

namespace App\Models;

use CodeIgniter\Model;

class HistoryModel extends Model
{
    protected $table         = 'asset_histories';
    protected $returnType    = 'object';
    protected $allowedFields = ['asset_id', 'changed_by_id', 'event_date', 'description'];

    public function getByAsset(int $assetId): array
    {
        return $this->select('asset_histories.*, users.name as user_name, users.email as user_email')
            ->join('users', 'users.id = asset_histories.changed_by_id', 'left')
            ->where('asset_histories.asset_id', $assetId)
            ->orderBy('asset_histories.event_date', 'DESC')
            ->orderBy('asset_histories.id', 'DESC')
            ->findAll();
    }

    public function log(int $assetId, string $description): void
    {
        $this->insert([
            'asset_id'      => $assetId,
            'changed_by_id' => session('user_id'),
            'event_date'    => date('Y-m-d H:i:s'),
            'description'   => $description,
        ]);
    }
}
