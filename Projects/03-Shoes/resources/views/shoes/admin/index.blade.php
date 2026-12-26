@extends('shoes.base')
@section('title', 'Управление товарами')
@section('body')
<div class="mb-4"><a class="btn btn-action" href="{{ route('admin.shoes.create') }}">Добавить модель</a></div>
@forelse ($products as $p)
  <article class="row m-0 align-items-center border rounded p-2 mb-2">
    <div class="col-sm-2"><img class="shoe" src="{{ asset('images/'.$p->picture) }}" alt="{{ $p->title }}"></div>
    <div class="col-sm-7">
      <h2 class="h5"><a href="{{ url('products/'.$p->id) }}">{{ $p->title }}</a></h2>
      <p class="mb-1">{{ $p->category }} · {{ $p->maker }}</p>
      <p class="mb-1">{{ $p->price }} ₽ · на складе {{ $p->stock }} пар</p>
    </div>
    <div class="col-sm-3"><a class="btn btn-outline-dark" href="{{ route('admin.shoes.edit', $p->id) }}">Карточка и остатки</a></div>
  </article>
@empty
  <p>Каталог пуст. Добавь первую модель.</p>
@endforelse
@endsection
