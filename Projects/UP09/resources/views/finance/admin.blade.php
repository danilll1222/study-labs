@extends('finance.base')
@section('title','Панель администратора')
@section('content')
<h1>Управление калькуляторами</h1>
<p>Здесь задаются параметры, с которыми откроется форма. В потребительском кредите взнос всегда равен нулю.</p>
@php
  $labels = ['home'=>'Ипотека','car'=>'Автокредит','loan'=>'Потребительский кредит','pension'=>'Накопления'];
@endphp
@foreach ($list->push(null) as $item)
<details>
  <summary>{{ $item?->title ?? 'Добавить калькулятор' }} @if($item) · {{ $item->rate }} % @endif</summary>
  <form class="grid" method="post" action="{{ url('/finance/admin/items') }}{{ $item ? '/'.$item->id : '' }}">
    @csrf
    @if ($item)
      @method('PUT')
    @endif
    <label>Название<input required maxlength="80" name="title" value="{{ $item?->title }}"></label>
    <label>Формула<select name="kind" required>
    @foreach ($kinds as $kind)
      <option value="{{ $kind }}" @selected($item?->kind === $kind)>{{ $labels[$kind] }}</option>
    @endforeach
    </select></label>
    <label>Сумма, ₽<input required type="number" step="0.01" min="0" max="1000000000" name="amount" value="{{ $item?->amount ?? 100000 }}"></label>
    <label>Взнос, ₽<input required type="number" step="0.01" min="0" max="1000000000" name="first" value="{{ $item?->first ?? 0 }}"></label>
    <label>Срок, лет<input required type="number" min="1" max="60" name="years" value="{{ $item?->years ?? 1 }}"></label>
    <label>Предельный срок, лет<input required type="number" min="1" max="60" name="max_years" value="{{ $item?->max_years ?? 60 }}"></label>
    <label>Ставка, %<input required type="number" min="0" max="100" step="0.01" name="rate" value="{{ $item?->rate ?? 9.6 }}"></label>
    <button>{{ $item ? 'Сохранить' : 'Добавить' }}</button>
  </form>
  @if ($item)
    <form method="post" action="{{ url('/finance/admin/items') }}/{{ $item->id }}" onsubmit="return confirm('Удалить калькулятор? История сохранится.')">
      @csrf @method('DELETE')
      <button class="link remove">Удалить калькулятор</button>
    </form>
  @endif
</details>
@endforeach
<h2>Статистика</h2>
<p>Сохранено расчётов за всё время — {{ $totals->sum() }}.</p>
<ul>
@foreach($labels as $key=>$name)
  <li>{{ $name }} — {{ $totals->get($key, 0) }}</li>
@endforeach
</ul>
<h2>История расчётов</h2>
<p><a href="{{ url('/finance/admin/csv') }}">Экспортировать все записи в CSV</a></p>
@forelse ($history as $row)
  @php($data = json_decode($row->inputs, true))
  <article>
    <b>№ {{ $row->id }} · {{ $row->title }} · {{ $row->created_at }}</b>
    <p>Сумма {{ $data['amount'] }} ₽ · Взнос {{ $data['first'] }} ₽ · Срок {{ $data['years'] }} г. · Ставка {{ $data['rate'] }} %</p>
    @foreach (json_decode($row->results, true) as $label=>$value)
      <div>{{ $label }} · {{ number_format($value, 2, ',', ' ') }} ₽</div>
    @endforeach
  </article>
@empty
  <p>Пока нет сохранённых расчётов.</p>
@endforelse
@if ($history->previousPageUrl())
<a href="{{ url('/finance/admin') }}?page={{ $history->currentPage()-1 }}">Назад</a>
@endif
@if ($history->nextPageUrl())
<a href="{{ url('/finance/admin') }}?page={{ $history->currentPage()+1 }}">Далее</a>
@endif
@endsection
