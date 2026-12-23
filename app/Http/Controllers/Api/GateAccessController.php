<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GateAccessService;
use App\Services\GateIdentityVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

class GateAccessController extends Controller
{
    public function scan(Request $request, GateAccessService $gate): JsonResponse
    {
        $actor = $this->actor($request);
        if (!$actor) {
            return $this->denied();
        }
        $data = $request->validate(['qr_payload' => ['required', 'string', 'max:4096']]);

        return $this->response($gate->scan($data['qr_payload'], ...$actor));
    }

    public function verifyIdentity(Request $request, GateIdentityVerificationService $service): JsonResponse
    {
        $actor = $this->actor($request);
        if (!$actor) {
            return $this->denied();
        }
        $data = $request->validate([
            'verification_id' => ['required', 'uuid'],
            'document_type' => ['required', 'string', Rule::in(GateIdentityVerificationService::DOCUMENT_TYPES)],
            'nik' => ['required', 'string', 'regex:/\A[0-9]{16}\z/'],
            'document_checked' => ['required', 'boolean'],
            'category_checked' => ['required', 'boolean'],
        ]);

        return $this->response($service->verify(
            $data['verification_id'], $actor[0], $actor[1],
            $data['document_type'], $data['nik'],
            $data['document_checked'] === true, $data['category_checked'] === true,
        ));
    }

    public function reject(Request $request, GateIdentityVerificationService $service): JsonResponse
    {
        $actor = $this->actor($request);
        if (!$actor) {
            return $this->denied();
        }
        $data = $request->validate([
            'verification_id' => ['required', 'uuid'],
            'reason' => ['required', 'string', Rule::in(GateIdentityVerificationService::REJECT_REASONS)],
        ]);

        return $this->response($service->reject($data['verification_id'], $actor[0], $actor[1], $data['reason']));
    }

    private function actor(Request $request): ?array
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        if (!$user instanceof User || !$request->bearerToken() || !$token instanceof PersonalAccessToken
            || $token->name !== 'gate-access' || !$token->can('gate:scan') || !$user->petugasGerbang?->aktif) {
            return null;
        }
        return [$user, (int) $token->getKey()];
    }

    private function denied(): JsonResponse
    {
        return response()->json([
            'status' => 'DENIED', 'success' => false, 'access_granted' => false,
            'hasil' => 'GAGAL', 'reason' => 'FORBIDDEN',
            'message' => 'Hak akses petugas tidak tersedia.',
        ], 403);
    }

    private function response(array $result): JsonResponse
    {
        $http = $result['http_status'];
        unset($result['http_status']);
        return response()->json($result, $http)->header('Cache-Control', 'no-store');
    }
}
