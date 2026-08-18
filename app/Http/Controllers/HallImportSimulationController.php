<?php

namespace App\Http\Controllers;

use App\Services\HallImport\FakeHallComExportGenerator;
use App\Services\HallImport\HallImportService;
use Illuminate\Http\RedirectResponse;

/**
 * /results 画面の「基幹システムからデータ取込（シミュレーション）」ボタンの受け口。
 *
 * 実案件では基幹システム(C#)が出力したファイルを `php artisan hall:import` で
 * 取り込む想定であり、ここで行っているランダムデータ生成はデモ専用。
 * 取込処理そのもの（App\Services\HallImport\HallImportService）はコマンドと共通。
 */
final class HallImportSimulationController extends Controller
{
    public function store(FakeHallComExportGenerator $generator, HallImportService $service): RedirectResponse
    {
        $result = $service->importFromArray($generator->generateForToday());

        return redirect()
            ->route('results.index', ['date' => now()->toDateString()])
            ->with('hallImportResult', [
                'importedCount' => $result->importedCount,
                'skippedCount' => $result->skippedCount,
                'errorCount' => $result->errorCount,
                'errors' => $result->errors,
            ]);
    }
}
