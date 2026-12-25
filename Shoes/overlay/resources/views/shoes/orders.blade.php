@extends('shoes.base')
@section('title', 'Личный кабинет')
@section('body')
@forelse ($orders as $order)
  <section class="border p-3 mb-3">
    <h2 class="h5">№ {{ $order->id }} · {{ $order->created_at }}</h2>
    <p>{{ $order->customer }}</p>
    @foreach ($lines->get($order->id, []) as $line)
      <p>{{ $line->title }} · размер {{ (float) $line->size }} · {{ $line->price }} ₽ × {{ $line->quantity }} = {{ $line->price * $line->quantity }} ₽</p>
    @endforeach
    <strong>Итого {{ $order->total }} ₽</strong>
  </section>
@empty
  <p>Заказов пока нет.</p>
@endforelse
@endsection
