<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number')->unique(); // 台番号
            $table->string('model_name'); // 機種名
            $table->unsignedTinyInteger('island_number'); // 島番号
            $table->decimal('ball_unit_price', 5, 2)->default(4.0); // 貸玉単価(円/玉)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};
