<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BasketController extends Controller
{
    // Пользователь берётся из сессии, клиент передаёт только вариант и количество.
    private function items()
    {
        return DB::table('cart_items')->where('user_id', auth()->id());
    }

    private function rows($lock = false)
    {
        $query = $this->items()
            ->join('variants as v', 'v.id', '=', 'cart_items.variant_id')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->join('sizes as s', 's.id', '=', 'v.size_id')
            ->orderBy('v.id');
        if ($lock) $query->lockForUpdate();
        return $query->get(['cart_items.id', 'v.id as variant_id', 'cart_items.quantity',
            'p.title', 'p.price', 'v.stock', 's.label as size']);
    }

    private function total($rows)
    {
        return $rows->sum(fn ($row) => $row->price * $row->quantity);
    }

    private function checkStock($quantity, $stock)
    {
        if ($quantity > $stock) {
            throw ValidationException::withMessages(['quantity' => 'Недостаточно пар выбранного размера. Осталось '.$stock.'.']);
        }
    }

    public function index()
    {
        $rows = $this->rows();
        return view('shoes.cart', ['rows' => $rows, 'total' => $this->total($rows)]);
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer',
            'variant_id' => 'required|integer',
            'quantity' => 'required|integer|min:1|max:9999',
        ]);
        DB::transaction(function () use ($data) {
            $variant = DB::table('variants')->where('product_id', $data['product_id'])
                ->lockForUpdate()->find($data['variant_id']);
            abort_unless($variant, 404);
            // Учитываем уже выбранные пары этой модели и размера.
            $found = $this->items()->where('variant_id', $variant->id)->lockForUpdate()->first();
            $quantity = ($found->quantity ?? 0) + $data['quantity'];
            $this->checkStock($quantity, $variant->stock);
            DB::table('cart_items')->updateOrInsert(
                ['user_id' => auth()->id(), 'variant_id' => $variant->id],
                ['quantity' => $quantity]
            );
        }, 3);
        return redirect('/cart');
    }

    public function update(Request $request, $id)
    {
        $qty = $request->validate(['quantity' => 'required|integer|min:1|max:9999'])['quantity'];
        DB::transaction(function () use ($id, $qty) {
            $item = $this->items()->lockForUpdate()->find($id);
            abort_unless($item, 404);
            $variant = DB::table('variants')->lockForUpdate()->find($item->variant_id);
            $this->checkStock($qty, $variant->stock);
            $this->items()->where('id', $id)->update(['quantity' => $qty]);
        }, 3);
        return back();
    }

    public function remove($id)
    {
        abort_unless($this->items()->where('id', $id)->delete(), 404);
        return back();
    }

    public function clear()
    {
        $this->items()->delete();
        return back();
    }

    public function checkout(Request $request)
    {
        // Запись заказа и списание остатков либо проходят вместе, либо откатываются.
        DB::transaction(function () use ($request) {
            $rows = $this->rows(true);
            if ($rows->isEmpty()) throw ValidationException::withMessages(['cart' => 'Корзина пуста.']);
            $u = $request->user();
            $id = DB::table('orders')->insertGetId([
                'user_id' => $u->id, 'customer' => "$u->surname $u->name $u->patronymic",
                'total' => $this->total($rows),
            ]);
            foreach ($rows as $row) {
                $this->checkStock($row->quantity, $row->stock);
                DB::table('variants')->where('id', $row->variant_id)->decrement('stock', $row->quantity);
                DB::table('order_items')->insert([
                    'order_id' => $id, 'variant_id' => $row->variant_id, 'title' => $row->title,
                    'size' => $row->size, 'quantity' => $row->quantity, 'price' => $row->price,
                ]);
            }
            $this->items()->whereIn('id', $rows->pluck('id'))->delete();
        }, 3);
        return redirect('/orders');
    }

    public function orders(Request $request)
    {
        $query = DB::table('orders')->orderByDesc('id');
        if (!$request->user()->is_admin) $query->where('user_id', auth()->id());
        $orders = $query->get();
        $lines = DB::table('order_items')->whereIn('order_id', $orders->pluck('id'))->get()->groupBy('order_id');
        return view('shoes.orders', compact('orders', 'lines'));
    }
}
