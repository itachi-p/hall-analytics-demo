<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /** 島番号ごとの貸玉単価(円/玉)。島4は1円パチンコ想定。 */
    private const array BALL_UNIT_PRICE_BY_ISLAND = [
        1 => 4.0,
        2 => 4.0,
        3 => 4.0,
        4 => 1.0,
    ];

    /** 架空の機種名（実在の機種とは無関係）。 */
    private const array MODEL_NAMES = [
        'CR夢幻の華',
        'CR疾風伝説ダイナ',
        'CR蒼き炎の記憶',
        'CR黄金拳',
        'CR幻獣王ライガー',
        'CR雷神の咆哮',
        'CR紅蓮の絆',
        'CR百鬼夜行絵巻',
        'CR天翔ける龍神',
        'CR星屑のワルツ',
        'CR不知火伝説',
        'CR極楽鳥の詩',
        'CR銀河英雄記',
        'CR桜舞う刻',
        'CR白虎の誓い',
    ];

    /**
     * リモートDB(Neon)へのラウンドトリップを避けるため、Eloquent::create()の逐次実行ではなく
     * DB::table()->insert()によるバルクINSERT（チャンク単位）でシードする。
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User'] + User::factory()->raw()
        );

        $now = CarbonImmutable::now();

        $store = Store::create([
            'name' => 'パーラー武蔵 本店',
            'replay_fee_rate' => 0.05,
            'daily_replay_limit' => 2500,
        ]);

        $machineIdsByNumber = $this->seedMachines($now);
        $this->seedDailyResults($machineIdsByNumber, $now);
        $memberIds = $this->seedMembers($store, $now);
        $this->seedBallSavings($memberIds, $store, $now);
        $this->seedPointTransactions($memberIds, $now);
    }

    /** @return array<int, int> 台番号(number) => machines.id */
    private function seedMachines(CarbonImmutable $now): array
    {
        $rows = [];

        for ($island = 1; $island <= 4; $island++) {
            for ($position = 1; $position <= 15; $position++) {
                $rows[] = [
                    'number' => $island * 100 + $position,
                    'model_name' => self::MODEL_NAMES[array_rand(self::MODEL_NAMES)],
                    'island_number' => $island,
                    'ball_unit_price' => self::BALL_UNIT_PRICE_BY_ISLAND[$island],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('machines')->insert($rows);

        return DB::table('machines')->pluck('id', 'number')->all();
    }

    /** @param array<int, int> $machineIdsByNumber */
    private function seedDailyResults(array $machineIdsByNumber, CarbonImmutable $now): void
    {
        $today = $now->startOfDay();
        $rows = [];

        foreach ($machineIdsByNumber as $machineId) {
            for ($daysAgo = 13; $daysAgo >= 0; $daysAgo--) {
                $outBalls = random_int(20000, 60000);
                // 出玉率85〜115%になるようセーフ玉数を逆算
                $payoutRatePerMille = random_int(850, 1150);
                $safeBalls = intdiv($outBalls * $payoutRatePerMille, 1000);
                $salesBalls = random_int((int) ($outBalls * 0.3), (int) ($outBalls * 0.7));

                $rows[] = [
                    'business_date' => $today->subDays($daysAgo)->toDateString(),
                    'machine_id' => $machineId,
                    'out_balls' => $outBalls,
                    'safe_balls' => $safeBalls,
                    'sales_balls' => $salesBalls,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('daily_results')->insert($chunk);
        }
    }

    /** @return array<int, int> インデックス(0-based) => members.id */
    private function seedMembers(Store $store, CarbonImmutable $now): array
    {
        $rows = [];

        for ($i = 1; $i <= 30; $i++) {
            $rows[] = [
                'member_number' => sprintf('M%05d', $i),
                'name' => fake('ja_JP')->name(),
                'store_id' => $store->id,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('members')->insert($rows);

        return DB::table('members')->orderBy('id')->pluck('id')->all();
    }

    /** @param array<int, int> $memberIds */
    private function seedBallSavings(array $memberIds, Store $store, CarbonImmutable $now): void
    {
        $rows = [];

        foreach ($memberIds as $memberId) {
            $rows[] = [
                'member_id' => $memberId,
                'store_id' => $store->id,
                'balance' => random_int(0, 5000),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('ball_savings')->insert($rows);
    }

    /** @param array<int, int> $memberIds */
    private function seedPointTransactions(array $memberIds, CarbonImmutable $now): void
    {
        $reasons = [
            'earn' => ['来店ポイント', '来店スタンプ', 'キャンペーン付与'],
            'redeem' => ['景品交換', 'ドリンク交換'],
        ];

        $rows = [];

        foreach ($memberIds as $memberId) {
            $transactionCount = random_int(2, 5);

            // 発生日時を古い順に並べ、redeemはその時点までのearn累計（残高）を超えない範囲でのみ生成する
            $occurredAtList = collect(range(1, $transactionCount))
                ->map(fn () => $now->subDays(random_int(0, 30))->subMinutes(random_int(0, 1440)))
                ->sortBy(fn (CarbonImmutable $date) => $date->getTimestamp())
                ->values();

            $balance = 0;

            foreach ($occurredAtList as $occurredAt) {
                $type = ($balance > 0 && fake()->boolean(40)) ? 'redeem' : 'earn';

                if ($type === 'earn') {
                    $amount = random_int(10, 200);
                    $balance += $amount;
                } else {
                    $amount = random_int(1, min(500, $balance));
                    $balance -= $amount;
                }

                $rows[] = [
                    'member_id' => $memberId,
                    'type' => $type,
                    'amount' => $amount,
                    'reason' => fake()->randomElement($reasons[$type]),
                    'occurred_at' => $occurredAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('point_transactions')->insert($chunk);
        }
    }
}
