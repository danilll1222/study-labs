@extends('shoes.base')
@section('title', 'Корзина')
@section('body')
@forelse ($rows as $row)
  <article class="border rounded p-3 mb-3">
    <h2 class="h5">{{ $row->title }} · размер {{ (float) $row->size }}</h2>
    <p>{{ $row->price }} ₽ за пару · доступно {{ $row->stock }} · сумма {{ $row->price * $row->quantity }} ₽</p>
    <div class="d-flex gap-3 flex-wrap align-items-end">
      <form method="post" action="{{ url('/cart') }}/{{ $row->id }}" class="d-flex gap-2 align-items-end">
        @csrf @method('PATCH')
        <label>Количество<input class="form-control" type="number" min="1" max="{{ $row->stock }}" required name="quantity" value="{{ $row->quantity }}"></label>
        <button class="btn btn-action">Обновить</button>
      </form>
      <form method="post" action="{{ url('/cart') }}/{{ $row->id }}">@csrf @method('DELETE')
        <button class="btn btn-outline-danger">Удалить</button>
      </form>
    </div>
  </article>
@empty
  <p>Корзина пуста. <a href="{{ url('/') }}">Выбрать пару</a></p>
@endforelse
@if ($rows->isNotEmpty())
  <h2 class="h4">Итого {{ $total }} ₽</h2>
  <div class="d-flex flex-wrap gap-3">
    <form action="{{ url('/cart') }}" method="post">@csrf @method('DELETE')
      <button class="btn btn-outline-danger">Отказаться от заказа</button>
    </form>
    <form action="{{ url('/orders') }}" method="post">@csrf <button class="btn btn-action">Оформить заказ</button></form>
  </div>
@endif
@endsection
