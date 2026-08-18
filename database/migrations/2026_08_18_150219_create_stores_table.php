<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // 再プレイ手数料率: 例 0.05 = 5%控除
            $table->decimal('replay_fee_rate', 5, 4)->default(0.0);
            // 1日あたりの再プレイ上限（玉数）
            $table->unsignedInteger('daily_replay_limit')->default(2500);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
