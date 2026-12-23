<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gate_identity_verifications', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('qr_ticket_id')
                ->constrained('qr_tickets')
                ->restrictOnDelete();

            $table->foreignUuid('identity_id')
                ->constrained('identities')
                ->restrictOnDelete();

            $table->foreignUuid('petugas_id')
                ->constrained('petugas_gerbang')
                ->restrictOnDelete();

            // Simpan ID token dari server. Tanpa FK karena token
            // harus dapat dihapus saat logout atau pencabutan akses.
            $table->unsignedBigInteger('auth_token_id');

            $table->foreignUuid('access_log_id')
                ->nullable()
                ->unique('uq_gate_verification_access_log')
                ->constrained('access_logs')
                ->restrictOnDelete();

            $table->string('status', 16)->default('PENDING');
            $table->string('document_type', 32)->nullable();
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->string('reason', 64)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(
                ['qr_ticket_id', 'status', 'expires_at'],
                'idx_gate_verification_qr_status_expiry'
            );

            $table->index(
                ['petugas_id', 'status'],
                'idx_gate_verification_officer_status'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gate_identity_verifications');
    }
};
