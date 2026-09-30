<?php

namespace Database\Seeders;

use App\Models\Drug\DrugInfo;
use Illuminate\Database\Seeder;

class DrugSplitSaleSeeder extends Seeder
{
    public function run(): void
    {
        // 给几个药品设置拆零销售
        $drugs = [
            ['id' => 65, 'min_pack_qty' => 24, 'min_pack_unit' => '粒', 'sell_price' => 12.80],
            ['id' => 66, 'min_pack_qty' => 20, 'min_pack_unit' => '粒', 'sell_price' => 16.50],
            ['id' => 67, 'min_pack_qty' => 20, 'min_pack_unit' => '片', 'sell_price' => 9.80],
            ['id' => 68, 'min_pack_qty' => 6, 'min_pack_unit' => '片', 'sell_price' => 28.50],
        ];

        foreach ($drugs as $d) {
            $drug = DrugInfo::find($d['id']);
            if ($drug) {
                $splitPrice = round($d['sell_price'] / $d['min_pack_qty'], 4);
                $drug->update([
                    'allow_split_sale' => 1,
                    'split_price' => $splitPrice,
                    'min_pack_qty' => $d['min_pack_qty'],
                    'min_pack_unit' => $d['min_pack_unit'],
                ]);
                $this->command->info("Updated {$drug->name}: split_price={$splitPrice}/{$d['min_pack_unit']}");
            }
        }
    }
}
