<?php

namespace App\Controllers;

use App\Models\AssetModel;
use App\Models\HistoryModel;
use App\Models\KategoriModel;
use App\Models\LokasiModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Throwable;

class Inventory extends BaseController
{
    public function index(): string
    {
        $query    = trim($this->str($this->request->getGet('q')));
        $category = trim($this->str($this->request->getGet('category')));
        $location = trim($this->str($this->request->getGet('location')));
        $status   = trim($this->str($this->request->getGet('status')));
        $sort     = $this->str($this->request->getGet('sort'));
        $page     = min(1_000_000, max(1, (int) $this->str($this->request->getGet('page'))));

        if (! in_array($sort, AssetModel::SORT_CHOICES, true)) {
            $sort = '-created_at';
        }

        $limit  = 10;
        $assets = model(AssetModel::class)->filter($query, $category, $location, $status);
        $total  = $assets->countAllResults(false);

        $data = [
            'title'           => 'Inventory Aset',
            'subtitle'        => 'Kelola database seluruh aset IT.',
            'assets'          => $assets->withNames()->sortBy($sort)->findAll($limit, ($page - 1) * $limit),
            'total_rows'      => $total,
            'current_page'    => $page,
            'total_pages'     => max(1, ceil($total / $limit)),
            'query'           => $query,
            'category_filter' => $category,
            'location_filter' => $location,
            'status_filter'   => $status,
            'sort_current'    => $sort,
            'kategori_list'   => model(KategoriModel::class)->getAll(),
            'lokasi_list'     => model(LokasiModel::class)->getAll(),
            'status_choices'  => AssetModel::STATUS_CHOICES,
        ];

        if ($this->request->hasHeader('HX-Request') && $this->request->getHeaderLine('HX-Target') === 'asset-table-body') {
            return view('inventory/table', $data + ['partial' => true]);
        }

        return $this->render('inventory/index', $data);
    }

    public function create()
    {
        if ($this->request->is('post')) {
            $input = $this->assetInput();

            if (empty($input['name']) || empty($input['serial_number'])) {
                return redirect()->to('tambah')->with('error', 'Nama aset dan Serial Number wajib diisi!');
            }

            $assetId = model(AssetModel::class)->insert($input);

            $desc = 'Aset baru didaftarkan ke sistem.';
            if (! empty($input['current_user'])) {
                $dept = ! empty($input['current_dept']) ? " ({$input['current_dept']})" : '';
                $desc .= " Ditugaskan ke '{$input['current_user']}'{$dept}.";
            }
            if (! empty($input['prev_user'])) {
                $dept = ! empty($input['prev_dept']) ? " ({$input['prev_dept']})" : '';
                $desc .= " Catatan riwayat lama: Pernah digunakan oleh '{$input['prev_user']}'{$dept}.";
            }

            model(HistoryModel::class)->log($assetId, $desc);

            return redirect()->to('inventory')->with('success', 'Mantap! Aset berhasil ditambahkan.');
        }

        return $this->render('inventory/create', [
            'title'    => 'Tambah Aset',
            'subtitle' => 'Pendaftaran data aset baru',
        ] + $this->formChoices());
    }

    public function edit(string $id)
    {
        $asset = $this->findAsset($id);

        if ($this->request->is('post')) {
            $input = $this->assetInput();

            if (empty($input['name']) || empty($input['serial_number'])) {
                return redirect()->to('edit/' . $asset->id)->with('error', 'Nama aset dan Serial Number wajib diisi!');
            }

            // Automatic Handover Shift
            $oldUser = trim($asset->current_user ?? '');

            if ($oldUser !== '' && $oldUser !== $input['current_user']
                && (empty($input['prev_user']) || $input['prev_user'] === trim($asset->prev_user ?? ''))) {
                $input['prev_user'] = $oldUser;
                $input['prev_dept'] = trim($asset->current_dept ?? '');
            }

            $changes = $this->determineChanges($asset, $input);

            model(AssetModel::class)->update($asset->id, $input);

            if ($changes !== []) {
                model(HistoryModel::class)->log($asset->id, implode('; ', $changes) . '.');
            }

            return redirect()->to('inventory')->with('success', 'Data aset berhasil diperbarui.');
        }

        return $this->render('inventory/edit', [
            'title'    => 'Edit Data Aset',
            'subtitle' => 'Perbarui detail data aset',
            'asset'    => $asset,
        ] + $this->formChoices());
    }

    public function show(string $id): string
    {
        $asset = $this->findAsset($id);

        return $this->render('inventory/show', [
            'title'          => 'Detail Aset - ' . $asset->name,
            'subtitle'       => 'Informasi lengkap & riwayat aktivitas aset',
            'asset'          => $asset,
            'histories'      => model(HistoryModel::class)->getByAsset($asset->id),
            'status_display' => AssetModel::STATUS_CHOICES[$asset->status] ?? $asset->status,
        ]);
    }

    public function destroy(string $id): ResponseInterface
    {
        $assets = model(AssetModel::class);
        $asset  = $assets->find((int) $id);
        $name   = $asset->name ?? '';

        if ($asset) {
            $assets->delete($asset->id);
        }

        if ($this->isAsync()) {
            return $this->response->setJSON([
                'success' => true,
                'message' => $name ? "Aset '{$name}' telah berhasil dihapus." : 'Aset telah dihapus.',
            ]);
        }

        return redirect()->to('inventory')->with('error', "Aset '{$name}' telah dihapus.");
    }

    public function bulkDestroy(): ResponseInterface
    {
        $ids = $this->request->getPost('ids');

        $ids = is_array($ids) ? array_map(intval(...), array_filter($ids, ctype_digit(...))) : [];

        if ($ids === []) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak ada aset yang dipilih.']);
        }

        model(AssetModel::class)->whereIn('id', $ids)->delete();
        $count   = db_connect()->affectedRows();
        $message = "Berhasil menghapus {$count} data aset terpilih.";

        if ($this->isAsync()) {
            return $this->response->setJSON(['success' => true, 'message' => $message]);
        }

        return redirect()->to('inventory')->with('error', $message);
    }

    public function importExcel(): ResponseInterface
    {
        $response = redirect()->to('inventory');
        $file     = $this->request->getFile('excel_file');

        if ($file === null || $file->getClientName() === '') {
            return $response;
        }

        $assets = model(AssetModel::class);
        $db     = db_connect();

        try {
            if (! $file->isValid()) {
                throw new RuntimeException($file->getErrorString());
            }

            $sheet = IOFactory::load($file->getTempName(), 0, [IOFactory::READER_XLSX, IOFactory::READER_XLS, IOFactory::READER_CSV]);
            $count = 0;

            $db->transException(true)->transStart();

            foreach ($sheet->getActiveSheet()->toArray(null, true, true, true) as $rowIndex => $row) {
                if ($rowIndex === 1) {
                    continue;
                }

                $cell = static fn (string $column): string => trim((string) ($row[$column] ?? ''));

                if (empty($cell('A')) || empty($cell('B'))) {
                    continue;
                }

                $statusRaw = strtoupper($cell('H'));
                $status    = 'TERSEDIA';
                if (str_contains($statusRaw, 'PAKAI')) {
                    $status = 'DIPAKAI';
                }
                if (str_contains($statusRaw, 'RUSAK')) {
                    $status = 'RUSAK';
                }
                if (str_contains($statusRaw, 'MAINTENANCE')) {
                    $status = 'MAINTENANCE';
                }
                if (str_contains($statusRaw, 'HILANG')) {
                    $status = 'HILANG';
                }
                if (str_contains($statusRaw, 'TIDAK')) {
                    $status = 'TIDAK_LAYAK';
                }

                $assetId = $assets->insert([
                    'name'          => $cell('A'),
                    'serial_number' => $cell('B'),
                    'barcode_id'    => $cell('C'),
                    'kategori_id'   => empty($cell('D')) ? null : model(KategoriModel::class)->firstOrCreate($cell('D')),
                    'lokasi_id'     => empty($cell('E')) ? null : model(LokasiModel::class)->firstOrCreate($cell('E')),
                    'current_user'  => $cell('F'),
                    'current_dept'  => $cell('G'),
                    'status'        => $status,
                    'price'         => $this->digits($cell('I')),
                ]);

                model(HistoryModel::class)->log($assetId, 'Aset baru diimpor dari file Excel.');
                $count++;
            }

            $db->transComplete();

            return $response->with('success', 'Mantap! Berhasil mengimpor ' . $count . ' data aset.');
        } catch (Throwable $e) {
            // A half-imported file would be duplicated when the user uploads it again.
            $db->transRollback();

            return $response->with('error', 'Gagal impor data. Error: ' . $e->getMessage());
        }
    }

    public function downloadTemplate(): ResponseInterface
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            'Nama Aset', 'Serial Number', 'Barcode', 'Kategori', 'Lokasi', 'User Saat Ini', 'Departemen Saat Ini',
            'Status (' . implode('/', AssetModel::STATUS_CHOICES) . ')', 'Harga',
        ]);

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');

        return $this->response->download('template_import_aset.xlsx', ob_get_clean(), true);
    }

    private function findAsset(string $id): object
    {
        return model(AssetModel::class)->withNames()->find((int) $id)
            ?? throw PageNotFoundException::forPageNotFound();
    }

    private function formChoices(): array
    {
        return [
            'kategoriList'  => model(KategoriModel::class)->getAll(),
            'lokasiList'    => model(LokasiModel::class)->getAll(),
            'statusChoices' => AssetModel::STATUS_CHOICES,
        ];
    }

    private function assetInput(): array
    {
        $text = fn (string $field): string => trim($this->str($this->request->getPost($field)));

        return [
            'name'          => $text('name'),
            'serial_number' => $text('serial_number'),
            'barcode_id'    => $text('barcode_id'),
            'kategori_id'   => (int) $text('kategori_id') ?: null,
            'lokasi_id'     => (int) $text('lokasi_id') ?: null,
            'purchase_date' => $text('purchase_date') ?: null,
            'price'         => $this->digits($text('price')),
            'status'        => $text('status') ?: 'TERSEDIA',
            'note'          => $text('note'),
            'current_user'  => $text('current_user'),
            'current_dept'  => $text('current_dept'),
            'prev_user'     => $text('prev_user'),
            'prev_dept'     => $text('prev_dept'),
        ];
    }

    private function digits(string $value): ?string
    {
        return preg_replace('/\D/', '', $value) ?: null;
    }

    private function determineChanges(object $asset, array $input): array
    {
        $changes = [];

        $filled  = static fn (?string $value): string => trim($value ?? '') !== '' ? trim($value) : '-';
        $oldUser = $filled($asset->current_user);
        $oldDept = $filled($asset->current_dept);
        $newUser = $filled($input['current_user']);
        $newDept = $filled($input['current_dept']);

        if ($oldUser !== $newUser || $oldDept !== $newDept) {
            $oldDeptStr = $oldDept !== '-' ? " ({$oldDept})" : '';
            $newDeptStr = $newDept !== '-' ? " ({$newDept})" : '';

            if ($oldUser === '-' && $newUser !== '-') {
                $changes[] = "Penugasan aset pertama kali ke '{$newUser}'{$newDeptStr}";
            } elseif ($oldUser !== '-' && $newUser === '-') {
                $changes[] = "Aset dikembalikan oleh '{$oldUser}'{$oldDeptStr}";
            } elseif ($oldUser !== $newUser) {
                $changes[] = "Pengalihan aset dari '{$oldUser}'{$oldDeptStr} ke '{$newUser}'{$newDeptStr}";
            } elseif ($oldUser !== '-') {
                $changes[] = "Perubahan divisi '{$oldUser}' dari '{$oldDept}' menjadi '{$newDept}'";
            }
        }

        $fieldLabels = [
            'name'          => 'Nama Aset',
            'serial_number' => 'Nomor Seri',
            'barcode_id'    => 'ID Barcode',
            'kategori_id'   => 'Kategori',
            'lokasi_id'     => 'Lokasi',
            'purchase_date' => 'Tanggal Beli',
            'price'         => 'Harga',
            'status'        => 'Status',
            'note'          => 'Keterangan',
            'prev_user'     => 'User Lama',
            'prev_dept'     => 'Departemen Lama',
        ];

        foreach ($fieldLabels as $field => $label) {
            $old = $this->displayValue($field, $asset->{$field});
            $new = $this->displayValue($field, $input[$field]);

            if (trim((string) $asset->{$field}) === trim((string) $input[$field]) || $old === $new) {
                continue;
            }

            if ($old === '-') {
                $changes[] = "Mengisi {$label}: '{$new}'";
            } elseif ($new === '-') {
                $changes[] = "Menghapus {$label} (sebelumnya '{$old}')";
            } else {
                $changes[] = "Mengubah {$label} dari '{$old}' menjadi '{$new}'";
            }
        }

        return $changes;
    }

    private function displayValue(string $field, int|float|string|null $value): string
    {
        if ($value === null || trim((string) $value) === '') {
            return '-';
        }

        return match ($field) {
            'kategori_id'   => model(KategoriModel::class)->find((int) $value)->nama ?? '-',
            'lokasi_id'     => model(LokasiModel::class)->find((int) $value)->nama ?? '-',
            'status'        => AssetModel::STATUS_CHOICES[$value] ?? $value,
            'price'         => (float) $value ? 'Rp ' . number_format((float) $value, 0, ',', '.') : '-',
            'purchase_date' => date('d M Y', strtotime($value)),
            default         => trim((string) $value),
        };
    }
}
