<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShoeController extends Controller
{
    public function index(Request $request)
    {
        // К одной карточке привязываем суммарный остаток всех её размеров.
        $query = DB::table('products')->select('products.*')->selectSub(
            DB::table('variants')->selectRaw('COALESCE(SUM(stock),0)')->whereColumn('product_id', 'products.id'),
            'stock'
        );
        // Фильтры гостя игнорируются даже при прямой подстановке URL.
        if ($request->user()) {
            $request->validate([
                'category' => 'sometimes|required|string|max:100',
                'sort' => 'sometimes|required|in:asc,desc',
                'q' => 'sometimes|required|string|max:100',
            ]);
            if ($request->filled('category')) $query->where('category', $request->category);
            if ($request->filled('q')) $query->where('title', 'like', '%'.$request->q.'%');
            if ($request->filled('sort')) $query->orderBy('price', $request->sort);
        }
        return view('shoes.catalog', [
            'products' => $query->orderBy('id')->get(),
            'categories' => DB::table('products')->distinct()->pluck('category'),
        ]);
    }

    public function show($id)
    {
        $product = DB::table('products')->find($id);
        abort_unless($product, 404);
        $sizes = DB::table('variants as v')->join('sizes as s', 's.id', '=', 'v.size_id')
            ->where('v.product_id', $id)->orderBy('s.label')->get(['v.id', 'v.stock', 's.label']);
        return view('shoes.product', compact('product', 'sizes'));
    }

    public function api()
    {
        return response()->json(DB::table('products')->orderBy('id')->get());
    }
}
