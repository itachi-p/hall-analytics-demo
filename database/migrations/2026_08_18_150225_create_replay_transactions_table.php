<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 要件外だが、ReplayServiceの「当日の再プレイ累計」判定には過去の払出実績が必要なため、
        // 呼び出し側がこの履歴から当日累計を集計して ReplayService に渡す用の台帳テーブルを追加する。
        Schema::create('replay_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->date('business_date');
            $table->unsignedInteger('requested_balls'); // 要求玉数(貯玉残高からの控除額)
            $table->unsignedInteger('fee_balls'); // 手数料控除玉数
            $table->unsignedInteger('paid_out_balls'); // 実払出玉数
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replay_transactions');
    }
};
