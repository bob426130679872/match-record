<?php

namespace Database\Seeders;

use App\Actions\Tournaments\SaveTournament;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * 測試帳號 test@example.com／password（/@tester），附兩個示範賽事。
     */
    public function run(SaveTournament $save): void
    {
        $user = User::factory()->create([
            'username' => 'tester',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'bio' => '右手橫拍兩面反膠／球齡 3 年',
        ]);

        $save->handle($user, [
            'title' => '115 年大專盃桌球錦標賽',
            'starts_on' => '2026-04-10',
            'ends_on' => '2026-04-12',
            'venue' => '新莊體育館',
            'entries' => [['key' => 1, 'name' => '大專男團', 'team_name' => '台灣大學A', 'result' => '八強', 'tags' => ['大專', '團體']]],
            'summary' => "## 整體\n\n團體賽打進八強，第二天狀態明顯比第一天好。\n\n## 檢討\n\n- 接發球太保守\n- 第五點決勝局頂住壓力",
            'is_public' => true,
            'matchups' => [],
            'team_ties' => [
                [
                    'opponent_team' => '台大電機系隊',
                    'stage' => '預賽第一場',
                    'points_manual' => false,
                    'notes' => '抓對方第二單打成功。',
                    'rubbers' => [
                        ['rubber_no' => 1, 'format' => 'singles', 'involves_owner' => false, 'teammates' => '陳大文', 'opponent_name' => '林小華', 'opponent_hand' => 'right', 'opponent_grip' => 'shakehand', 'opponent_forehand' => 'inverted', 'opponent_backhand' => 'inverted', 'our_games' => 1, 'their_games' => 3, 'game_scores' => [], 'notes' => null],
                        ['rubber_no' => 2, 'format' => 'singles', 'involves_owner' => true, 'teammates' => null, 'opponent_name' => '王小明', 'opponent_hand' => 'left', 'opponent_grip' => 'penhold', 'opponent_forehand' => 'inverted', 'opponent_backhand' => 'short_pips', 'our_games' => 3, 'their_games' => 1, 'game_scores' => [[11, 8], [9, 11], [11, 6], [11, 7]], 'notes' => '發短球後搶攻有效。'],
                        ['rubber_no' => 3, 'format' => 'doubles', 'involves_owner' => true, 'teammates' => '陳大文', 'opponent_name' => '林小華 / 張志明', 'opponent_hand' => null, 'our_games' => 3, 'their_games' => 2, 'game_scores' => [], 'notes' => null],
                    ],
                ],
            ],
        ]);

        $save->handle($user, [
            'title' => '球館月賽',
            'starts_on' => '2026-09-06',
            'ends_on' => null,
            'venue' => '大安運動中心',
            'entries' => [['key' => 1, 'name' => '社會單打', 'team_name' => null, 'result' => '亞軍', 'tags' => ['社會', '單打']]],
            'summary' => null,
            'is_public' => true,
            'matchups' => [
                ['format' => 'singles', 'stage' => '小組循環賽', 'teammates' => null, 'opponent_name' => '王小明', 'opponent_hand' => 'left', 'opponent_grip' => 'penhold', 'opponent_forehand' => 'inverted', 'opponent_backhand' => 'short_pips', 'our_games' => 3, 'their_games' => 0, 'game_scores' => [[11, 5], [11, 9], [12, 10]], 'notes' => null],
                ['format' => 'singles', 'stage' => '決賽', 'teammates' => null, 'opponent_name' => '李大華', 'opponent_hand' => 'right', 'opponent_forehand' => 'inverted', 'opponent_backhand' => 'long_pips', 'our_games' => 1, 'their_games' => 3, 'game_scores' => [], 'notes' => '對削球耐心不夠，太早發力。'],
            ],
            'team_ties' => [],
        ]);
    }
}
