<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Short-lived pairing codes for binding a Chrome extension install to a user.
 * Only the SHA-256 hash is stored; plaintext is shown once.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pairing_codes')) {
            return;
        }

        Schema::create('pairing_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('code_hash', 64)->unique();
            $table->string('label', 64)->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->unsignedBigInteger('consumed_by_token_id')->nullable();
            $table->string('consumed_ip', 45)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'consumed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pairing_codes');
    }
};
