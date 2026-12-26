<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ShoeSeeder extends Seeder
{
    public function run()
    {
        if (DB::table('products')->exists() || DB::table('sizes')->exists()) {
            throw new \RuntimeException('Для импорта нужна пустая учебная база.');
        }
        DB::transaction(function () {
            // Оба JSON получены из исходных таблиц колледжа без изменения цен.
            $sizes = json_decode(file_get_contents(__DIR__.'/sizes.json'), true, 512, JSON_THROW_ON_ERROR);
            $products = json_decode(file_get_contents(__DIR__.'/products.json'), true, 512, JSON_THROW_ON_ERROR);
            foreach ($sizes as $size) {
                $keys[(string)$size] = DB::table('sizes')->insertGetId(['label' => $size]);
            }
            // В исходниках нет связи моделей с размерами и остатками. Здесь учебные значения.
            $ranges = [
                'Детская обувь' => [26, 27, 28],
                'Женская обувь' => [37, 37.5, 38],
                'Мужская обувь' => [41, 41.5, 42],
            ];
            foreach ($products as $product) {
                $id = DB::table('products')->insertGetId($product);
                foreach ($ranges[$product['category']] as $i => $size) {
                    DB::table('variants')->insert([
                        'product_id' => $id,
                        'size_id' => $keys[(string)$size],
                        'stock' => [2, 4, 0][$i],
                    ]);
                }
            }
        });
    }
}
