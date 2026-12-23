<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PetugasGerbang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PetugasGerbangController extends Controller
{
    public function index()
    {
        $petugas = PetugasGerbang::with('user')
            ->orderBy('nama')
            ->get()
            ->map(fn ($p) => $this->formatPetugas($p))
            ->all();

        return view('admin.petugas-gerbang.index', [
            'petugas' => $petugas,
            'totalPetugas' => count($petugas),
            'petugasAktif' => collect($petugas)
                ->where('aktif', true)->count(),
            'petugasNonaktif' => collect($petugas)
                ->where('aktif', false)->count(),
        ]);
    }

    public function show(PetugasGerbang $petugas)
    {
        $item = $this->formatPetugas($petugas->load('user'));

        return view('admin.petugas-gerbang.detail', [
            'item' => $item,
            'petugas' => $item,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'max:255',
                Rule::unique('petugas_gerbang', 'username'),
            ],
            'email' => ['required', 'email', 'max:255'],
            'no_hp' => ['required', 'string', 'max:30'],
        ]);

        $data['email'] = Str::lower(trim($data['email']));

        $petugas = DB::transaction(function () use ($data) {
            $userId = $this->resolveUserId($data['email']);

            return PetugasGerbang::create([
                'user_id' => $userId,
                'nama' => $data['nama'],
                'username' => $data['username'],
                'no_hp' => $data['no_hp'],
                'aktif' => true,
            ]);
        });

        return response()->json([
            'message' => 'Petugas berhasil ditambahkan.',
            'data' => $this->formatPetugas(
                $petugas->load('user')
            ),
        ], 201);
    }

    public function update(
        Request $request,
        PetugasGerbang $petugas
    ): JsonResponse {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'max:255',
                Rule::unique('petugas_gerbang', 'username')
                    ->ignore($petugas->id),
            ],
            'email' => ['required', 'email', 'max:255'],
            'no_hp' => ['required', 'string', 'max:30'],
        ]);

        $data['email'] = Str::lower(trim($data['email']));

        DB::transaction(function () use ($petugas, $data) {
            $oldUserId = $petugas->user_id;
            $newUserId = $this->resolveUserId(
                $data['email'],
                $petugas->id
            );

            $petugas->update([
                'user_id' => $newUserId,
                'nama' => $data['nama'],
                'username' => $data['username'],
                'no_hp' => $data['no_hp'],
            ]);

            if ($oldUserId && $oldUserId !== $newUserId) {
                $this->revokeGateTokens($oldUserId);
            }
        });

        return response()->json([
            'message' => 'Data petugas berhasil diperbarui.',
            'data' => $this->formatPetugas(
                $petugas->fresh()->load('user')
            ),
        ]);
    }

    public function toggleStatus(
        PetugasGerbang $petugas
    ): JsonResponse {
        DB::transaction(function () use ($petugas) {
            $petugas->update([
                'aktif' => !$petugas->aktif,
            ]);

            if (!$petugas->aktif && $petugas->user_id) {
                $this->revokeGateTokens($petugas->user_id);
            }
        });

        return response()->json([
            'message' => $petugas->aktif
                ? 'Akses petugas diaktifkan.'
                : 'Akses petugas dinonaktifkan.',
            'data' => $this->formatPetugas(
                $petugas->load('user')
            ),
        ]);
    }

    private function resolveUserId(
        string $email,
        ?string $exceptPetugasId = null
    ): string {
        $userId = DB::table('users')
            ->where('no_hp_email', $email)
            ->value('id');

        if (!$userId) {
            $userId = (string) Str::uuid();

            DB::table('users')->insert([
                'id' => $userId,
                'no_hp_email' => $email,
                'status_otp' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $linked = PetugasGerbang::query()
            ->where('user_id', $userId)
            ->when(
                $exceptPetugasId,
                fn ($q) => $q->where(
                    'id', '!=', $exceptPetugasId
                )
            )
            ->exists();

        if ($linked) {
            throw ValidationException::withMessages([
                'email' => 'Email sudah digunakan petugas lain.',
            ]);
        }

        return $userId;
    }

    private function revokeGateTokens(string $userId): void
    {
        DB::table('personal_access_tokens')
            ->where('tokenable_type', 'App\\Models\\User')
            ->where('tokenable_id', $userId)
            ->where('name', 'gate-access')
            ->delete();
    }

    private function formatPetugas(
        PetugasGerbang $petugas
    ): array {
        return [
            'id' => $petugas->id,
            'nama' => $petugas->nama,
            'username' => $petugas->username,
            'email' => $petugas->user?->no_hp_email ?? '',
            'no_hp' => $petugas->no_hp ?? '',
            'aktif' => (bool) $petugas->aktif,
        ];
    }
}
