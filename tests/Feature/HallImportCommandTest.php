<?php

namespace Tests\Feature;

use App\Models\Machine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** php artisan hall:import が、行レベルで不正なデータを受け取っても異常終了しないことを確認する。 */
final class HallImportCommandTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function 未知のmachine_noを含むjsonを取り込んでも異常終了せずエラー件数を返す(): void
    {
        // Arrange: マスタに存在するのは台番号101のみ。JSONには未登録の台番号999999を含める
        Machine::create([
            'number' => 101,
            'model_name' => 'テスト機',
            'island_number' => 1,
            'ball_unit_price' => 4.0,
        ]);

        $path = tempnam(sys_get_temp_dir(), 'hallcom_test_').'.json';
        file_put_contents($path, json_encode([
            'export_version' => '1.0',
            'store_code' => 'S001',
            'business_date' => '2026-08-18',
            'exported_at' => '2026-08-19T02:15:00+09:00',
            'machines' => [
                ['machine_no' => 999999, 'out' => 10000, 'safe' => 9000, 'sales_balls' => 5000],
            ],
        ]));

        // Act
        $exitCode = Artisan::call('hall:import', ['file' => $path]);
        $output = Artisan::output();
        unlink($path);

        // Assert: コマンドは正常終了(exit code 0)しつつ、エラー件数1件を報告する
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('取込件数: 0件', $output);
        $this->assertStringContainsString('エラー件数: 1件', $output);
    }
}
