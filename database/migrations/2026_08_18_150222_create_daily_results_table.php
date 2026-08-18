<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_results', function (Blueprint $table) {
            $table->id();
            $table->date('business_date'); // 営業日
            $table->foreignId('machine_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('out_balls'); // アウト
            $table->unsignedInteger('safe_balls'); // セーフ
            $table->unsignedInteger('sales_balls'); // 売上玉
            $table->timestamps();

            $table->unique(['business_date', 'machine_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_results');
    }
};
