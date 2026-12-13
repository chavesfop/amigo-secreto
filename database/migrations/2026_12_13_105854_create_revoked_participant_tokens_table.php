<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revoked_participant_tokens', function (Blueprint $table): void {
            $table->char('token_hash', 64)->primary();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revoked_participant_tokens');
    }
};
