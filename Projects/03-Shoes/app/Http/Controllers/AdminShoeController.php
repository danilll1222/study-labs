<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminShoeController extends Controller
{
    private const CATEGORIES = ['Детская обувь', 'Женская обувь', 'Мужская обувь'];

    // В списке только реальные фотографии из исходной таблицы, без логотипов и путей.
    private function pictures()
    {
        $items = json_decode(file_get_contents(database_path('seeders/products.json')), true, 512, JSON_THROW_ON_ERROR);
        $pictures = [];
        foreach (array_column($items, 'picture') as $file) {
            if (preg_match('/\AIMG_[A-Za-z]+_[0-9]+\.png\z/', $file)
                && is_file(public_path('images/'.$file)) && !is_link(public_path('images/'.$file))) {
                $pictures[] = $file;
            }
        }
        sort($pictures);
        return array_unique($pictures);
    }

    public function index()
    {
        $products = DB::table('products')->select('products.*')->selectSub(
            DB::table('variants')->selectRaw('COALESCE(SUM(stock),0)')->whereColumn('product_id', 'products.id'),
            'stock'
        )->orderByDesc('id')->get();
        return view('shoes.admin.index', compact('products'));
    }

    // Версия товара и остатков защищает от перезаписи покупки из давно открытой формы.
    private function snapshot($id, $lock = false)
    {
        $model = DB::table('products')->where('id', $id);
        $variants = DB::table('variants')->where('product_id', $id)->orderBy('size_id');
        if ($lock) {
            $model->lockForUpdate();
            $variants->lockForUpdate();
        }
        $product = $model->first();
        abort_unless($product, 404);
        $stock = $variants->pluck('stock', 'size_id')->all();
        $revision = hash('sha256', json_encode([$product, $stock], JSON_THROW_ON_ERROR));
        return compact('product', 'stock', 'revision');
    }

    private function form($data)
    {
        return view('shoes.admin.form', $data + [
            'categories' => self::CATEGORIES, 'pictures' => $this->pictures(),
            'sizes' => DB::table('sizes')->orderBy('label')->get(),
        ]);
    }

    public function create()
    {
        return $this->form(['product' => null, 'stock' => [], 'revision' => null]);
    }

    public function edit($id)
    {
        return $this->form($this->snapshot($id));
    }

    private function fields(Request $request)
    {
        $ids = DB::table('sizes')->pluck('id')->implode(',');
        abort_if($ids === '', 503, 'Сначала загрузи справочник размеров.');
        $data = $request->validate([
            'category' => ['required', 'string', Rule::in(self::CATEGORIES)],
            'title' => 'required|string|max:255',
            'maker' => 'required|string|max:255',
            'picture' => ['required', 'string', Rule::in($this->pictures())],
            'description' => 'required|string|max:5000',
            'composition' => 'required|string|max:5000',
            'price' => 'required|integer|min:1|max:4294967295',
            // Требуем все ключи формы. Потеря части запроса не должна удалять размеры.
            'stock' => ['required', 'array:'.$ids, 'required_array_keys:'.$ids],
            'stock.*' => 'nullable|integer|min:0|max:4294967295',
        ], [
            'picture.in' => 'Выбери одно из доступных фото.',
            'stock.*.integer' => 'Введи целое число пар.',
            'stock.*.min' => 'Остаток не может быть отрицательным.',
            'stock.required_array_keys' => 'Состав размеров изменился. Открой форму заново.',
        ]);
        // Ноль оставляем в каталоге, пустое поле означает отсутствие варианта.
        $stock = array_filter($data['stock'], fn ($value) => $value !== null && $value !== '');
        if (!$stock) {
            throw ValidationException::withMessages(['stock' => 'Укажи хотя бы один размер. Ноль допустим.']);
        }
        unset($data['stock']);
        return [$data, $stock];
    }

    private function saveStock($id, array $stock)
    {
        foreach ($stock as $size => $quantity) {
            DB::table('variants')->updateOrInsert(
                ['product_id' => $id, 'size_id' => $size], ['stock' => $quantity]
            );
        }
        // Удаляем отсутствующие размеры только у текущего товара.
        DB::table('variants')->where('product_id', $id)->whereNotIn('size_id', array_keys($stock))->delete();
    }

    public function store(Request $request)
    {
        [$fields, $stock] = $this->fields($request);
        DB::transaction(function () use ($fields, $stock) {
            $this->saveStock(DB::table('products')->insertGetId($fields), $stock);
        }, 3);
        return redirect()->route('admin.shoes.index')->with('notice', 'Модель добавлена.');
    }

    private function requireCurrent(Request $request, $id)
    {
        $data = $request->validate(['revision' => 'required|string|size:64']);
        $current = $this->snapshot($id, true);
        abort_unless(hash_equals($current['revision'], $data['revision']), 409,
            'Карточка или остатки изменились. Открой товар заново.');
    }

    public function update(Request $request, $id)
    {
        [$fields, $stock] = $this->fields($request);
        DB::transaction(function () use ($request, $id, $fields, $stock) {
            $this->requireCurrent($request, $id);
            DB::table('products')->where('id', $id)->update($fields);
            $this->saveStock($id, $stock);
        }, 3);
        return redirect()->route('admin.shoes.index')->with('notice', 'Модель и остатки обновлены.');
    }

    public function destroy(Request $request, $id)
    {
        $request->validate(['confirm' => 'accepted']);
        DB::transaction(function () use ($request, $id) {
            $this->requireCurrent($request, $id);
            // Миграция удаляет варианты и корзины, а в заказах оставляет снимок покупки.
            DB::table('products')->where('id', $id)->delete();
        }, 3);
        return redirect()->route('admin.shoes.index')->with('notice', 'Модель удалена из каталога.');
    }
}
