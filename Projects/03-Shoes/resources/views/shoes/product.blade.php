@extends('shoes.base')
@section('title', $product->title)
@section('body')
<div class="row">
  <div class="col-md-5"><img class="img-fluid" src="{{ url('/images') }}/{{ $product->picture }}" alt="{{ $product->title }}"></div>
  <div class="col-md-7">
    <p>{{ $product->category }} · {{ $product->maker }}</p>
    <p>{{ $product->description }}</p>
    <p>{{ $product->composition }}</p>
    <p class="fs-4">{{ $product->price }} ₽</p>
    @foreach ($sizes as $size)
      <p>Размер {{ (float) $size->label }} · остаток {{ $size->stock }}</p>
    @endforeach
    @auth
      @if ($sizes->sum('stock') > 0)
        <form action="{{ url('/cart') }}" method="post" class="d-grid gap-3">
          @csrf
          <input type="hidden" name="product_id" value="{{ $product->id }}">
          <label>Размер
            <select name="variant_id" required class="form-select">
              <option value="">Выбери размер</option>
              @foreach ($sizes->where('stock', '>', 0) as $size)
                <option value="{{ $size->id }}">{{ (float) $size->label }} · доступно {{ $size->stock }}</option>
              @endforeach
            </select>
          </label>
          <label>Количество<input required type="number" min="1" value="1" name="quantity" class="form-control"></label>
          <button class="btn btn-action">В корзину</button>
        </form>
      @else
        <p>Все размеры закончились.</p>
      @endif
    @else
      <a href="{{ url('/login') }}">Войди для покупки</a>
    @endauth
  </div>
</div>
@endsection
