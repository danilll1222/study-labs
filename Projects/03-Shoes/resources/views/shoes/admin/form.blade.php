@extends('shoes.base')
@section('title', $product ? 'Карточка и остатки' : 'Новая модель')
@section('body')
<p><a href="{{ route('admin.shoes.index') }}">К управлению товарами</a></p>
<form method="post" class="row g-3" action="{{ $product ? route('admin.shoes.update', $product->id) : route('admin.shoes.store') }}">
  @csrf
  @if ($product)
    @method('PUT')
    <input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
  @endif
  <label class="col-md-6">Название
    <input class="form-control" required maxlength="255" name="title" value="{{ old('title', $product->title ?? '') }}">
  </label>
  <label class="col-md-6">Производитель
    <input class="form-control" required maxlength="255" name="maker" value="{{ old('maker', $product->maker ?? '') }}">
  </label>
  <label class="col-md-6">Категория
    <select class="form-select" name="category" required>
      <option value="">Выбери категорию</option>
      @foreach ($categories as $category)
        <option value="{{ $category }}" @selected(old('category', $product->category ?? '') === $category)>{{ $category }}</option>
      @endforeach
    </select>
  </label>
  <label class="col-md-6">Цена за пару в рублях
    <input class="form-control" name="price" type="number" step="1" min="1" max="4294967295" required value="{{ old('price', $product->price ?? '') }}">
  </label>
  <label class="col-md-6">Описание
    <textarea class="form-control" rows="4" name="description" required maxlength="5000">{{ old('description', $product->description ?? '') }}</textarea>
  </label>
  <label class="col-md-6">Состав
    <textarea class="form-control" rows="4" name="composition" required maxlength="5000">{{ old('composition', $product->composition ?? '') }}</textarea>
  </label>
  <fieldset class="col-12">
    <legend class="h5">Фотография</legend>
    <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-6 g-2">
    @forelse ($pictures as $picture)
      <div class="col">
        <label class="border rounded p-2 w-100 text-center">
          <img loading="lazy" class="shoe" src="{{ asset('images/'.$picture) }}" alt="">
          <input required type="radio" name="picture" value="{{ $picture }}" @checked(old('picture', $product->picture ?? '') === $picture)>
          <small class="text-break">{{ $picture }}</small>
        </label>
      </div>
    @empty
      <p>Нет доступных фотографий. Проверь каталог public/images и исходную таблицу.</p>
    @endforelse
    </div>
  </fieldset>
  <fieldset class="col-12">
    <legend class="h5">Остатки по размерам</legend>
    <p>Хотя бы один размер нужен. Ноль оставляет размер в каталоге без возможности покупки. Пустое поле убирает размер из каталога и открытых корзин.</p>
    <div class="row row-cols-2 row-cols-md-5 g-2">
      @foreach ($sizes as $size)
        <label class="col">Размер {{ (float) $size->label }}
          <input type="number" min="0" max="4294967295" step="1" class="form-control" placeholder="Нет размера"
                 name="stock[{{ $size->id }}]" value="{{ old('stock.'.$size->id, $stock[$size->id] ?? '') }}">
        </label>
      @endforeach
    </div>
  </fieldset>
  <div class="col-12"><button class="btn btn-action" type="submit">Сохранить товар и остатки</button></div>
</form>
@if ($product)
  <details class="mt-5 border rounded p-3">
    <summary class="text-danger">Удалить модель</summary>
    <form method="post" action="{{ route('admin.shoes.destroy', $product->id) }}">
      @csrf
      @method('DELETE')
      <input type="hidden" name="revision" value="{{ $revision }}">
      <p class="mt-3">Модель и все её размеры исчезнут из каталога и корзин. История оформленных заказов сохранится.</p>
      <label class="d-block mb-3"><input type="checkbox" required name="confirm" value="1"> Удалить «{{ $product->title }}»</label>
      <button type="submit" class="btn btn-outline-danger">Подтвердить удаление</button>
    </form>
  </details>
@endif
@endsection
