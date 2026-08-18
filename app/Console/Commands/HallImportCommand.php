<?php

namespace App\Console\Commands;

use App\Services\HallImport\Exceptions\HallImportEnvelopeException;
use App\Services\HallImport\HallImportService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('hall:import {file : 基幹システム(ホールコンピュータ)が出力したJSONファイルのパス}')]
#[Description('基幹システム(ホールコンピュータ)が出力した日次計数データJSONを取り込む')]
class HallImportCommand extends Command
{
    public function handle(HallImportService $service): int
    {
        $path = $this->argument('file');

        if (! is_file($path)) {
            $this->error("ファイルが見つかりません: {$path}");

            return self::FAILURE;
        }

        $payload = json_decode((string) file_get_contents($path), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('JSONの解析に失敗しました: '.json_last_error_msg());

            return self::FAILURE;
        }

        try {
            $result = $service->importFromArray($payload);
        } catch (HallImportEnvelopeException $e) {
            $this->error("ファイルの形式が不正です: {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info("取込件数: {$result->importedCount}件");
        $this->info("スキップ件数: {$result->skippedCount}件");
        $this->info("エラー件数: {$result->errorCount}件");

        foreach ($result->errors as $error) {
            $this->warn("  - {$error['label']}: {$error['reason']}");
        }

        return self::SUCCESS;
    }
}
