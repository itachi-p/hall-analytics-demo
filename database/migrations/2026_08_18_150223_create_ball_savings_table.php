<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 貯玉は店舗スコープ: 貯めた店舗でしか引き出せないため member_id + store_id で残高を保持する
        Schema::create('ball_savings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('balance')->default(0); // 残高(玉数)
            $table->timestamps();

            $table->unique(['member_id', 'store_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ball_savings');
    }
};
