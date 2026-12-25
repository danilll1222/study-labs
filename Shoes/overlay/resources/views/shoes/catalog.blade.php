@extends('shoes.base')
@section('title', 'Каталог')
@section('body')
@auth
  <nav class="d-flex flex-wrap gap-3 mb-3">
    <a href="/">Все модели</a>
    @foreach ($categories as $category)
      <a href="{{ request()->fullUrlWithQuery(['category' => $category]) }}">{{ $category }}</a>
    @endforeach
    <a href="{{ request()->fullUrlWithQuery(['sort' => 'asc']) }}">Сначала дешевле</a>
    <a href="{{ request()->fullUrlWithQuery(['sort' => 'desc']) }}">Сначала дороже</a>
  </nav>
  <form method="get" class="input-group mb-4">
    @foreach (['category','sort'] as $key)
      @if (request()->filled($key))
        <input type="hidden" name="{{ $key }}" value="{{ request($key) }}">
      @endif
    @endforeach
    <input required class="form-control" name="q" value="{{ request('q') }}" placeholder="Название модели" aria-label="Название модели">
    <button class="btn btn-action">Найти</button>
  </form>
@endauth
@forelse ($products as $p)
  <article class="row align-items-center border border-dark rounded m-0 mb-3 py-2">
    <div class="col-sm-3"><img class="shoe" src="/shoes/{{ $p->picture }}" alt="{{ $p->title }}"></div>
    <div class="col-sm-7">
      <h2 class="h5 text-center"><a href="/shoes/{{ $p->id }}">{{ $p->maker }} | {{ $p->title }}</a></h2>
      <div>{{ $p->category }}</div>
      <div>Количество {{ $p->stock }}</div>
      <small>{{ $p->composition }}</small>
    </div>
    <strong class="col-sm-2 text-sm-end fs-5">{{ $p->price }} ₽</strong>
  </article>
@empty
  <p>Совпадений нет. <a href="/">Показать весь каталог</a></p>
@endforelse
@endsection
