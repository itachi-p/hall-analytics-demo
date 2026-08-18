<?php

namespace App\Services\HallImport;

use App\Models\Machine;

/**
 * 実案件では基幹システム(C#)が出力するJSONを、デモ用にWeb側で模擬生成する。
 *
 * 実運用ではこのクラスは存在せず、基幹システムが吐き出したファイルを
 * `php artisan hall:import {file}` で取り込むだけになる。
 */
final class FakeHallComExportGenerator
{
    /** 台の入替等でマスタ未登録になっているケースを再現するためのダミー台番号。 */
    private const int UNKNOWN_MACHINE_NO = 9999;

    /** @return array<string, mixed> */
    public function generateForToday(): array
    {
        $businessDate = now()->toDateString();

        $machineRows = Machine::query()
            ->pluck('number')
            ->map(function (int $number) {
                $outBalls = random_int(20000, 60000);
                // 出玉率85〜115%になるようセーフ玉数を逆算（seederと同じ考え方）
                $payoutRatePerMille = random_int(850, 1150);
                $safeBalls = intdiv($outBalls * $payoutRatePerMille, 1000);
                $salesBalls = random_int((int) ($outBalls * 0.3), (int) ($outBalls * 0.7));

                return [
                    'machine_no' => $number,
                    'out' => $outBalls,
                    'safe' => $safeBalls,
                    'sales_balls' => $salesBalls,
                ];
            })
            ->values()
            ->all();

        // 台の入替等で機種マスタに存在しないmachine_noが送られてくるケースを常に1件混入させ、
        // hall:importのエラー継続処理をシミュレーションのたびに確認できるようにする。
        $machineRows[] = [
            'machine_no' => self::UNKNOWN_MACHINE_NO,
            'out' => 30000,
            'safe' => 30500,
            'sales_balls' => 15000,
        ];

        return [
            'export_version' => '1.0',
            'store_code' => 'S001',
            'business_date' => $businessDate,
            'exported_at' => now()->toIso8601String(),
            'machines' => $machineRows,
        ];
    }
}
