<?php
/**
 * Two-process MySQL smoke test for the two-stage gate flow.
 * Run only against the dedicated testing database:
 * php tests/manual/gate_scan_concurrency.php
 */

declare(strict_types=1);

use App\Models\AccessLog;
use App\Models\Booking;
use App\Models\GateIdentityVerification;
use App\Models\Identity;
use App\Models\PetugasGerbang;
use App\Models\QrTicket;
use App\Models\TariffReference;
use App\Models\User;
use App\Services\GateAccessService;
use App\Services\GateIdentityVerificationService;
use App\Services\QrTicketService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

config()->set('database.default', 'mysql');
config()->set('database.connections.mysql.database', 'gor_reservation_testing');
config()->set('identity.hash_key', 'synthetic-concurrency-test-key');
DB::purge('mysql');
if (DB::connection('mysql')->getDatabaseName() !== 'gor_reservation_testing') {
    throw new RuntimeException('Testing database required.');
}

const NIK = '3576010101900001';

if (($argv[1] ?? '') === '--worker') {
    [, , $mode, $sharedFile, $barrier, $userId, $workerId] = $argv;
    $user = User::findOrFail($userId);
    $token = $user->tokens()->where('name', 'gate-access')->firstOrFail();
    file_put_contents($barrier.'.'.$workerId.'.ready', 'ready');
    $deadline = microtime(true) + 15;
    while (!is_file($barrier)) {
        if (microtime(true) > $deadline) {
            throw new RuntimeException('Worker timeout.');
        }
        usleep(10000);
    }
    $input = trim(file_get_contents($sharedFile));
    $result = $mode === 'scan'
        ? app(GateAccessService::class)->scan($input, $user, $token->id)
        : app(GateIdentityVerificationService::class)->verify($input, $user, $token->id, 'KTP_EL', NIK, true, true);
    echo json_encode(array_intersect_key($result, array_flip(['status', 'access_granted', 'reason', 'verification_id'])), JSON_THROW_ON_ERROR), PHP_EOL;
    exit(0);
}

function requireInvariant(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function race(string $mode, string $input, array $users, string $dir, string $root): array
{
    $file = "$dir/$mode-input";
    $barrier = "$dir/$mode-barrier";
    file_put_contents($file, $input);
    $procs = [];
    try {
        foreach ($users as $i => $id) {
            $cmd = [PHP_BINARY, __FILE__, '--worker', $mode, $file, $barrier, $id, (string) $i];
            $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
            requireInvariant(is_resource($proc), 'Worker failed to start.');
            fclose($pipes[0]);
            $procs[$i] = ['proc' => $proc, 'pipes' => $pipes];
        }
        $deadline = microtime(true) + 15;
        while (!is_file($barrier.'.0.ready') || !is_file($barrier.'.1.ready')) {
            requireInvariant(microtime(true) <= $deadline, 'Workers did not become ready.');
            usleep(10000);
        }
        file_put_contents($barrier, 'GO');

        $results = [];
        foreach ($procs as $i => $entry) {
            $stdout = stream_get_contents($entry['pipes'][1]);
            $stderr = stream_get_contents($entry['pipes'][2]);
            fclose($entry['pipes'][1]);
            fclose($entry['pipes'][2]);
            $exit = proc_close($entry['proc']);
            unset($procs[$i]);
            requireInvariant($exit === 0, 'Worker failure: '.$stderr);
            $results[$i] = json_decode(trim($stdout), true, 512, JSON_THROW_ON_ERROR);
        }
        return $results;
    } finally {
        foreach ($procs as $entry) {
            foreach ([1, 2] as $fd) {
                if (is_resource($entry['pipes'][$fd])) fclose($entry['pipes'][$fd]);
            }
            if (is_resource($entry['proc'])) {
                proc_terminate($entry['proc']);
                proc_close($entry['proc']);
            }
        }
    }
}

$ids = ['users' => [], 'officers' => [], 'identity' => null, 'slot' => null, 'tariff' => null, 'booking' => null, 'qr' => null];
$dir = sys_get_temp_dir().'/sigoray_gate_'.bin2hex(random_bytes(8));
requireInvariant(mkdir($dir, 0700), 'Temporary directory unavailable.');
$exit = 0;
try {
    $visitor = User::factory()->create();
    $ids['users'][] = $visitor->id;
    // Worker uses a fixed synthetic NIK and test-only secret.
    $identity = Identity::create([
        'user_id' => $visitor->id, 'nik_enc' => NIK,
        'nik_hash' => hash_hmac('sha256', NIK, config('identity.hash_key')),
        'tanggal_lahir_enc' => '1990-01-01', 'status_warga_kota' => false,
        'sumber_validasi' => 'local', 'divalidasi_at' => now(),
    ]);
    $ids['identity'] = $identity->id;
    $ids['slot'] = (string) Str::uuid();
    DB::table('regular_slots')->insert([
        'id' => $ids['slot'], 'tanggal' => now()->addDays(7)->toDateString(),
        'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00', 'kapasitas' => 100, 'kuota_terpakai' => 0,
    ]);
    $tariff = TariffReference::create([
        'jenis_pengunjung' => 'LUAR_KOTA', 'nominal' => 50000,
        'berlaku_mulai' => now()->subDay()->toDateString(), 'aktif' => true,
    ]);
    $ids['tariff'] = $tariff->id;
    $booking = Booking::create([
        'user_id' => $visitor->id, 'identity_id' => $identity->id, 'jenis_booking' => 'REGULER',
        'regular_slot_id' => $ids['slot'], 'event_schedule_id' => null, 'tariff_id' => $tariff->id,
        'retribusi_diperlukan' => true, 'status_booking' => 'CONFIRMED',
    ]);
    $ids['booking'] = $booking->id;
    $qr = app(QrTicketService::class)->generate($booking);
    $ids['qr'] = $qr->id;
    $actors = [];
    for ($i = 0; $i < 2; $i++) {
        $user = User::factory()->create();
        $ids['users'][] = $user->id;
        $officer = PetugasGerbang::create([
            'user_id' => $user->id, 'nama' => 'Petugas concurrency test',
            'username' => 'gate_'.Str::random(12), 'aktif' => true,
        ]);
        $ids['officers'][] = $officer->id;
        $user->createToken('gate-access', ['gate:scan'], now()->addHours(8));
        $actors[] = $user->id;
    }

    $scans = race('scan', $qr->payload_signed, $actors, $dir, $root);
    $pending = array_keys(array_filter($scans, fn ($r) => $r['status'] === 'PENDING'));
    requireInvariant(count($pending) === 1, 'Exactly one pending session required.');
    requireInvariant(!in_array(true, array_column($scans, 'access_granted'), true), 'Scan must never grant access.');
    requireInvariant($qr->fresh()->status_qr === 'AKTIF', 'Scan consumed the QR.');
    requireInvariant(AccessLog::where('qr_ticket_id', $qr->id)->where('hasil_validasi', 'BERHASIL')->count() === 0,
        'Unexpected success log during scan.');
    $winner = $pending[0];
    $id = $scans[$winner]['verification_id'];
    $final = race('verify', $id, [$actors[$winner], $actors[$winner]], $dir, $root);
    requireInvariant(count(array_filter($final, fn ($r) => $r['access_granted'])) === 1, 'Exactly one final success required.');
    requireInvariant($qr->fresh()->status_qr === 'SUDAH_DIPAKAI', 'QR not consumed.');
    requireInvariant(AccessLog::where('qr_ticket_id', $qr->id)->where('hasil_validasi', 'BERHASIL')->count() === 1,
        'Exactly one success log required.');
    echo "PASS: concurrent scans opened one session without granting access.\n";
    echo "PASS: concurrent final verification granted exactly one access.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL: '.$e->getMessage().PHP_EOL);
    $exit = 1;
} finally {
    // Clean up only the fixtures created by this test.
    try {
        if ($ids['qr']) {
            GateIdentityVerification::where('qr_ticket_id', $ids['qr'])->delete();
            AccessLog::where('qr_ticket_id', $ids['qr'])->delete();
            QrTicket::whereKey($ids['qr'])->delete();
        }
        foreach ($ids['officers'] as $id) PetugasGerbang::whereKey($id)->delete();
        if ($ids['booking']) Booking::whereKey($ids['booking'])->delete();
        if ($ids['tariff']) TariffReference::whereKey($ids['tariff'])->delete();
        if ($ids['identity']) Identity::whereKey($ids['identity'])->delete();
        if ($ids['slot']) DB::table('regular_slots')->where('id', $ids['slot'])->delete();
        foreach ($ids['users'] as $id) {
            $user = User::find($id);
            if ($user) {
                $user->tokens()->delete();
                $user->delete();
            }
        }
    } catch (Throwable $e) {
        fwrite(STDERR, 'Fixture cleanup failed: '.$e->getMessage().PHP_EOL);
        $exit = 1;
    }
    foreach (glob($dir.'/*') ?: [] as $file) unlink($file);
    rmdir($dir);
}
exit($exit);
