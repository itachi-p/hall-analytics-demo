<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ポイントは法人スコープ: 系列店舗横断で利用できるため store_id を持たない
        Schema::create('point_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['earn', 'redeem']); // 種別
            $table->unsignedInteger('amount'); // 数量
            $table->string('reason'); // 事由
            $table->dateTime('occurred_at'); // 発生日時
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_transactions');
    }
};
