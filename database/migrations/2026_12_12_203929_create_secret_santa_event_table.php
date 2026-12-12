<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secret_santa_event', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('revision')->default(0);
            $table->timestamp('drawn_at')->nullable();
        });

        DB::table('secret_santa_event')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('secret_santa_event');
    }
};
