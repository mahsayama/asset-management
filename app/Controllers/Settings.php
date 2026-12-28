<?php

namespace App\Controllers;

use App\Models\KategoriModel;
use App\Models\LokasiModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class Settings extends BaseController
{
    public function index()
    {
        if ($this->request->is('post') && in_array($this->request->getPost('type'), ['lokasi', 'kategori'], true)) {
            return $this->storeMasterData();
        }

        return $this->render('settings/index', [
            'title'     => 'System Settings',
            'subtitle'  => 'Pengaturan hak akses admin & master data aset.',
            'users'     => model(UserModel::class)->getAll(),
            'kategoris' => model(KategoriModel::class)->getAll(),
            'lokasis'   => model(LokasiModel::class)->getAll(),
        ]);
    }

    public function storeMasterData(): ResponseInterface
    {
        $type = trim($this->str($this->request->getPost('type')));
        $nama = trim($this->str($this->request->getPost('nama')));

        if (empty($nama)) {
            return $this->jsonError('Nama ' . ($type === 'lokasi' ? 'gedung/lokasi' : 'kategori') . ' wajib diisi!');
        }

        if ($type === 'lokasi') {
            model(LokasiModel::class)->firstOrCreate($nama);
            $message = "Gedung / Lokasi '{$nama}' berhasil ditambahkan.";
        } elseif ($type === 'kategori') {
            model(KategoriModel::class)->firstOrCreate($nama);
            $message = "Kategori Aset '{$nama}' berhasil ditambahkan.";
        } else {
            return $this->jsonError('Tipe master data tidak valid.');
        }

        return $this->success($message, fn () => ['html' => $this->masterList($type), 'type' => $type]);
    }

    public function destroyMasterData(string $type, string $id): ResponseInterface
    {
        model($type === 'lokasi' ? LokasiModel::class : KategoriModel::class)->where('id', (int) $id)->delete();

        if (! $this->isAsync()) {
            return redirect()->to('settings')->with('success', 'Master data berhasil dihapus.');
        }

        return $this->success(
            'Master data ' . ucfirst($type) . ' berhasil dihapus.',
            fn () => ['html' => $this->masterList($type), 'type' => $type],
        );
    }

    public function storeUser(): ResponseInterface
    {
        $name     = trim($this->str($this->request->getPost('name')));
        $email    = trim($this->str($this->request->getPost('email')));
        $password = $this->str($this->request->getPost('password'));

        if (empty($name) || empty($email) || empty($password)) {
            return $this->jsonError('Semua kolom wajib diisi!');
        }

        if ($password !== $this->request->getPost('password_confirmation')) {
            return $this->jsonError('Konfirmasi password tidak cocok!');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->jsonError('Format email tidak valid!');
        }

        if (strlen($password) < 6) {
            return $this->jsonError('Password minimal 6 karakter!');
        }

        $users = model(UserModel::class);

        if ($users->getByEmail($email)) {
            return $this->jsonError('Email sudah terdaftar!');
        }

        $users->insert([
            'name'     => $name,
            'email'    => $email,
            'password' => password_hash($password, PASSWORD_BCRYPT),
        ]);

        return $this->success('Akun Administrator baru berhasil ditambahkan.', fn () => ['html' => $this->userTable()]);
    }

    public function updatePassword(): ResponseInterface
    {
        $oldPassword = $this->str($this->request->getPost('old_password'));
        $newPassword = $this->str($this->request->getPost('new_password'));

        if (empty($oldPassword) || empty($newPassword)) {
            return $this->jsonError('Password lama & baru wajib diisi!');
        }

        if ($newPassword !== $this->request->getPost('new_password_confirmation')) {
            return $this->jsonError('Konfirmasi password baru tidak cocok!');
        }

        if (strlen($newPassword) < 6) {
            return $this->jsonError('Password baru minimal 6 karakter!');
        }

        $users = model(UserModel::class);
        $user  = $users->find(session('user_id'));

        if (! $user || ! password_verify($oldPassword, $user->password)) {
            return $this->jsonError('Password lama yang dimasukkan salah.');
        }

        $users->update($user->id, ['password' => password_hash($newPassword, PASSWORD_BCRYPT)]);

        return $this->success('Password Anda berhasil diperbarui.');
    }

    public function destroyUser(string $id): ResponseInterface
    {
        if ((int) $id === (int) session('user_id')) {
            return $this->jsonError('Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.', 400);
        }

        model(UserModel::class)->where('id', (int) $id)->delete();

        return $this->success('Akun Administrator telah dihapus.', fn () => ['html' => $this->userTable()]);
    }

    private function masterList(string $type): string
    {
        return $type === 'lokasi'
            ? view('settings/lokasi_list_partial', ['lokasis' => model(LokasiModel::class)->getAll()])
            : view('settings/kategori_list_partial', ['kategoris' => model(KategoriModel::class)->getAll()]);
    }

    private function userTable(): string
    {
        return view('settings/user_table_partial', ['users' => model(UserModel::class)->getAll()]);
    }

    private function success(string $message, ?callable $extra = null): ResponseInterface
    {
        if ($this->isAsync()) {
            return $this->response->setJSON(['success' => true, 'message' => $message] + ($extra ? $extra() : []));
        }

        return redirect()->to('settings')->with('success', $message);
    }

    private function jsonError(string $message, int $statusCode = 422): ResponseInterface
    {
        if ($this->isAsync()) {
            return $this->response->setStatusCode($statusCode)->setJSON(['success' => false, 'message' => $message]);
        }

        return redirect()->to('settings')->with('error', $message);
    }
}
