<?php

namespace App\Services\HallImport;

use App\Models\DailyResult;
use App\Models\Machine;
use App\Services\HallImport\Exceptions\HallImportEnvelopeException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * 基幹システム(ホールコンピュータ, C#)が出力する日次計数データJSONを取り込む。
 *
 * スキーマの詳細は docs/basic-system-interface.md を参照。
 * `php artisan hall:import` コマンドと /results 画面の取込シミュレーションの
 * 両方から同じロジックを共有するための窓口。
 *
 * リモートDBへのラウンドトリップを避けるため、行ごとに個別クエリを投げず、
 * 対象machine_no/既存daily_resultsをまとめて取得し、書き込みも一括upsertで行う。
 */
final class HallImportService
{
    /**
     * @param array<string, mixed> $payload
     *
     * @throws HallImportEnvelopeException JSON全体の必須項目・型が不正な場合
     */
    public function importFromArray(array $payload): HallImportResult
    {
        $this->validateEnvelope($payload);

        $businessDate = $payload['business_date'];
        $rows = $payload['machines'];

        $machineNumbers = collect($rows)
            ->filter(fn (mixed $row) => is_array($row) && isset($row['machine_no']) && is_int($row['machine_no']))
            ->pluck('machine_no')
            ->unique();

        $machinesByNumber = Machine::query()
            ->whereIn('number', $machineNumbers)
            ->get(['id', 'number'])
            ->keyBy('number');

        $existingByMachineId = DailyResult::query()
            ->where('business_date', $businessDate)
            ->whereIn('machine_id', $machinesByNumber->pluck('id'))
            ->get(['machine_id', 'out_balls', 'safe_balls', 'sales_balls'])
            ->keyBy('machine_id');

        $importedCount = 0;
        $skippedCount = 0;
        $errors = [];
        $upsertRows = [];
        $now = now();

        foreach ($rows as $index => $row) {
            $outcome = $this->evaluateRow($row, $index, $machinesByNumber, $existingByMachineId);

            match ($outcome['outcome']) {
                'error' => $errors[] = $outcome['error'],
                'skipped' => $skippedCount++,
                'imported' => $upsertRows[$outcome['machine_id']] = [
                    'business_date' => $businessDate,
                    'machine_id' => $outcome['machine_id'],
                    'out_balls' => $outcome['out_balls'],
                    'safe_balls' => $outcome['safe_balls'],
                    'sales_balls' => $outcome['sales_balls'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            };
        }

        // 同一ファイル内で同じmachine_noが重複した場合は最後の値を採用する（$upsertRowsをmachine_idでキー化済み）
        $upsertRows = array_values($upsertRows);
        $importedCount = count($upsertRows);

        if ($upsertRows !== []) {
            DB::table('daily_results')->upsert(
                $upsertRows,
                ['business_date', 'machine_id'],
                ['out_balls', 'safe_balls', 'sales_balls', 'updated_at'],
            );
        }

        return new HallImportResult(
            importedCount: $importedCount,
            skippedCount: $skippedCount,
            errorCount: count($errors),
            errors: $errors,
        );
    }

    /** @param array<string, mixed> $payload */
    private function validateEnvelope(array $payload): void
    {
        $validator = Validator::make($payload, [
            'export_version' => ['required', 'string'],
            'store_code' => ['required', 'string'],
            'business_date' => ['required', 'date_format:Y-m-d'],
            'exported_at' => ['required', 'date'],
            'machines' => ['required', 'array'],
        ]);

        if ($validator->fails()) {
            throw HallImportEnvelopeException::fromMessages($validator->errors()->all());
        }
    }

    /**
     * @param Collection<int, Machine> $machinesByNumber machine number => Machine
     * @param Collection<int, DailyResult> $existingByMachineId machine_id => 当日の既存DailyResult
     * @return array{outcome: 'imported', machine_id: int, out_balls: int, safe_balls: int, sales_balls: int}
     *       | array{outcome: 'skipped'}
     *       | array{outcome: 'error', error: array{label: string, reason: string}}
     */
    private function evaluateRow(mixed $row, int $index, Collection $machinesByNumber, Collection $existingByMachineId): array
    {
        $label = is_array($row) && isset($row['machine_no']) ? "machine_no={$row['machine_no']}" : "{$index}行目";

        if (! is_array($row)) {
            return ['outcome' => 'error', 'error' => ['label' => $label, 'reason' => '不正な形式の行です。']];
        }

        $validator = Validator::make($row, [
            'machine_no' => ['required', 'integer'],
            'out' => ['required', 'integer', 'min:0'],
            'safe' => ['required', 'integer', 'min:0'],
            'sales_balls' => ['required', 'integer', 'min:0'],
        ]);

        if ($validator->fails()) {
            return ['outcome' => 'error', 'error' => ['label' => $label, 'reason' => implode(' ', $validator->errors()->all())]];
        }

        $machine = $machinesByNumber->get($row['machine_no']);

        if ($machine === null) {
            return ['outcome' => 'error', 'error' => [
                'label' => $label,
                'reason' => '存在しない台番号です（台の入替等でマスタ未登録の可能性があります）。',
            ]];
        }

        $existing = $existingByMachineId->get($machine->id);
        $outBalls = (int) $row['out'];
        $safeBalls = (int) $row['safe'];
        $salesBalls = (int) $row['sales_balls'];

        if (
            $existing !== null
            && $existing->out_balls === $outBalls
            && $existing->safe_balls === $safeBalls
            && $existing->sales_balls === $salesBalls
        ) {
            return ['outcome' => 'skipped'];
        }

        return [
            'outcome' => 'imported',
            'machine_id' => $machine->id,
            'out_balls' => $outBalls,
            'safe_balls' => $safeBalls,
            'sales_balls' => $salesBalls,
        ];
    }
}
