<?php

// UAT lewat HTTP terhadap aplikasi yang sedang berjalan: web server, rewrite, session, database, import, export.
// Membuat data uji lalu menghapusnya lagi (riwayat aset uji tetap ada di asset_histories).
//
//   php tests/uat.php http://127.0.0.1 admin@mahsa.com 'password'

require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

if ($argc !== 4) {
    exit("Pakai: php tests/uat.php <base-url> <email> <password>\n");
}

[, $base, $email, $password] = $argv;
$base   = rtrim($base, '/');
$id     = 'UAT' . bin2hex(random_bytes(4));
$failed = 0;
$token  = '';

$curl = curl_init();
curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 30]);

function call(string $method, string $path, array $post = [], bool $ajax = false): array
{
    global $curl, $base, $token;

    $post += ['csrf_test_name' => $token];

    curl_setopt_array($curl, [
        CURLOPT_URL           => $base . $path,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_POSTFIELDS    => $method === 'POST' ? $post : null,
        CURLOPT_HTTPHEADER    => $ajax ? ['X-Requested-With: XMLHttpRequest', 'Accept: application/json'] : ['Accept: text/html'],
    ]);
    if ($method === 'GET') {
        curl_setopt($curl, CURLOPT_HTTPGET, true);
    }

    $body = (string) curl_exec($curl);
    if (preg_match('/name="csrf_test_name" value="(\w+)"/', $body, $match)) {
        $token = $match[1];
    }

    return [curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $body, (string) curl_getinfo($curl, CURLINFO_REDIRECT_URL)];
}

function check(string $name, bool $ok): void
{
    global $failed;

    $failed += $ok ? 0 : 1;
    echo $ok ? 'OK    ' : 'GAGAL ', $name, "\n";
}

function assetIds(string $query): array
{
    preg_match_all('/asset-checkbox" value="(\d+)"/', call('GET', '/inventory?q=' . urlencode($query))[1], $match);

    return $match[1];
}

// --- Akses ---
[$code, , $to] = call('GET', '/inventory');
check('halaman terkunci sebelum login', in_array($code, [302, 303, 307], true) && str_ends_with($to, '/login'));
foreach (['/.env', '/composer.json', '/app/Config/Database.php', '/init_db.sql'] as $path) {
    check("$path tidak bisa diakses", in_array(call('GET', $path)[0], [400, 403, 404], true));
}
call('GET', '/login');
check('login tanpa token CSRF ditolak', ! str_ends_with(call('POST', '/login', ['csrf_test_name' => '', 'email' => $email, 'password' => $password])[2], '/dashboard')
    && call('GET', '/dashboard')[0] !== 200);
call('GET', '/login');
check('login salah ditolak', str_contains(call('POST', '/login', ['email' => $email, 'password' => $password . 'x'])[1], 'Email atau Password salah!'));
check('login benar, email tanpa beda huruf besar', str_ends_with(call('POST', '/login', ['email' => strtoupper($email), 'password' => $password])[2], '/dashboard'));
foreach (['/dashboard', '/inventory', '/tambah', '/reports', '/settings'] as $path) {
    check("GET $path", call('GET', $path)[0] === 200);
}

$html = '';
foreach (['/tambah', '/inventory', '/reports'] as $path) {
    $html .= call('GET', $path)[1];
}
preg_match_all('~<(?:script|link)[^>]+(?:src|href)="([^"]+)"~', $html, $match);
$broken = array_filter(array_unique($match[1]), static fn (string $url): bool => ! preg_match('~/((?:vendor|fonts)/.+)$~', $url, $file)
    || call('GET', '/' . $file[1])[1] !== file_get_contents(__DIR__ . '/../public/' . $file[1]));
check('library frontend dari server sendiri', $match[1] !== [] && $broken === []);

// --- Master data ---
$master = [];
foreach (['kategori', 'lokasi'] as $type) {
    $json = json_decode(call('POST', '/settings/master', ['type' => $type, 'nama' => "$id $type"], true)[1]);
    preg_match('~settings/delete/' . $type . '/(\d+)"[^>]*data-name="' . $id . '~', $json->html ?? '', $match);
    $master[$type] = $match[1] ?? '0';
    check("tambah $type", $master[$type] !== '0');
}

// --- Aset ---
$asset = [
    'name' => "$id <b>O'Reilly</b> é", 'serial_number' => "$id-SN", 'kategori_id' => $master['kategori'], 'lokasi_id' => $master['lokasi'],
    'purchase_date' => '2026-01-15', 'price' => '15000000', 'status' => 'DIPAKAI', 'current_user' => 'Budi', 'current_dept' => 'IT', 'note' => 'uat',
];
check('tambah aset', str_ends_with(call('POST', '/tambah', $asset)[2], '/inventory'));
check('flash message tampil', str_contains(call('GET', '/inventory')[1], 'Mantap! Aset berhasil ditambahkan.'));
$ids = assetIds($id);
check('pencarian menemukan aset', count($ids) === 1);
check('pencarian tidak membedakan huruf besar kecil', assetIds(strtolower($id)) === $ids && assetIds(strtoupper($id)) === $ids);
check('wildcard % dicari apa adanya', assetIds($id . '%') === []);
$assetId = $ids[0] ?? '0';
check('edit aset', str_ends_with(call('POST', "/edit/$assetId", ['current_user' => 'Siti', 'price' => '16000000'] + $asset)[2], '/inventory'));
$detail = call('GET', "/asset/$assetId/detail")[1];
check('riwayat serah terima', str_contains(html_entity_decode($detail, ENT_QUOTES), "Pengalihan aset dari 'Budi' (IT) ke 'Siti' (IT)"));
check('harga tersimpan', str_contains($detail, 'Rp 16.000.000'));
check('tanggal tersimpan', str_contains($detail, '15 January 2026'));
check('HTML di-escape', ! str_contains($detail, "<b>O'Reilly"));
check('aset tak dikenal 404', call('GET', '/asset/999999999/detail')[0] === 404);

// --- Import dan export ---
$file = tempnam(sys_get_temp_dir(), 'uat');
file_put_contents($file, call('GET', '/inventory/import/template')[1]);
check('template Excel valid', IOFactory::load($file)->getActiveSheet()->getCell('A1')->getValue() === 'Nama Aset');
$sheet = new Spreadsheet();
$sheet->getActiveSheet()->fromArray([
    ['Nama Aset', 'Serial Number'],
    ["$id impor A", "$id-A", '', "$id kategori", "$id lokasi", 'Andi', 'GA', 'Rusak', 2500000],
    ["$id impor B", "$id-B", '', '', '', '', '', 'Tidak Layak Pakai', ''],
    ["$id impor C", "$id-C", '', '', '', '', '', 'Maintenance', ''],
]);
(new Xlsx($sheet))->save($file);
call('POST', '/inventory/import', ['excel_file' => new CURLFile($file, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'uat.xlsx')]);
unlink($file);
check('import Excel', str_contains(call('GET', '/inventory')[1], 'Berhasil mengimpor 3 data aset'));
check('status hasil import', assetIds("$id impor") !== [] && str_contains(call('GET', "/inventory?q=$id&status=TIDAK_LAYAK")[1], "$id-B"));
check('status Maintenance', str_contains(call('GET', "/inventory?q=$id&status=MAINTENANCE")[1], "$id-C"));
$csv = call('GET', '/reports/export/csv')[1];
check('export CSV', str_starts_with($csv, '"Nama Aset"') && str_contains($csv, "$id-A"));
check('reports menghitung kategori', str_contains(call('GET', '/reports')[1], "$id kategori"));

// --- User ---
$user = ['name' => $id, 'email' => "$id@example.test", 'password' => 'Rahasia#1', 'password_confirmation' => 'Rahasia#1'];
check('konfirmasi password beda ditolak', call('POST', '/settings/user', ['password_confirmation' => 'x'] + $user, true)[0] === 422);
$json = json_decode(call('POST', '/settings/user', $user, true)[1]);
preg_match('~settings/user/(\d+)"[^>]*data-name="' . $id . '"~', $json->html ?? '', $match);
check('tambah user', isset($match[1]));
$admin = [$curl, $token];
$curl  = curl_init();
curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 30]);
call('GET', '/login');
check('user baru bisa login', str_ends_with(call('POST', '/login', $user)[2], '/dashboard'));
[$curl, $token] = $admin;
check('user ganda ditolak', call('POST', '/settings/user', ['email' => strtoupper($user['email'])] + $user, true)[0] === 422);
check('email tidak valid ditolak', call('POST', '/settings/user', ['name' => "$id x", 'email' => $id] + $user, true)[0] === 422);

// --- Bersih-bersih, sekaligus uji hapus ---
check('hapus user', isset($match[1]) && call('POST', "/settings/user/{$match[1]}", [], true)[0] === 200);
check('hapus lewat GET ditolak', call('GET', "/hapus/$assetId")[0] === 404);
check('hapus tanpa token CSRF ditolak', call('POST', "/hapus/$assetId", ['csrf_test_name' => ''], true)[0] === 403 && call('GET', "/asset/$assetId/detail")[0] === 200);
check('hapus satu aset', call('POST', "/hapus/$assetId", [], true)[0] === 200);
$bulk = [];
foreach (assetIds($id) as $i => $leftover) {
    $bulk["ids[$i]"] = $leftover;
}
check('hapus massal', str_contains(call('POST', '/inventory/bulk_delete', $bulk, true)[1], 'Berhasil menghapus 3 data aset'));
check('aset uji bersih', assetIds($id) === []);
foreach ($master as $type => $masterId) {
    check("hapus $type", call('POST', "/settings/delete/$type/$masterId", [], true)[0] === 200);
}
call('GET', '/logout');
check('terkunci setelah logout', call('GET', '/dashboard')[0] !== 200);

echo $failed === 0 ? "\nUAT LULUS\n" : "\nUAT GAGAL: $failed\n";
exit($failed === 0 ? 0 : 1);
