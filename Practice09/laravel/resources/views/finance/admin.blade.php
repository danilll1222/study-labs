@extends('finance.base')
@section('content')
<h1>Управление калькуляторами</h1>
<p>home — ипотека, car — автокредит, loan — потребительский, pension — накопления.</p>
@foreach ($list->push(null) as $item)
<section>
  <h2>{{ $item?->title ?? 'Новый калькулятор' }}</h2>
  <form method="post" action="/finance/admin/items{{ $item ? '/'.$item->id : '' }}">
    @csrf
    @if ($item)
      @method('PUT')
    @endif
    <label>Название<input required maxlength="80" name="title" value="{{ $item?->title }}"></label>
    <label>Формула<select name="kind" required>
    @foreach ($kinds as $kind)
      <option value="{{ $kind }}" {{ $item?->kind === $kind ? 'selected' : '' }}>{{ $kind }}</option>
    @endforeach
    </select></label>
    <label>Ставка по умолчанию<input required type="number" min="0" max="100" step="0.01" name="rate" value="{{ $item?->rate }}"></label>
    <button>{{ $item ? 'Сохранить' : 'Добавить' }}</button>
  </form>
  @if ($item)
    <form method="post" action="/finance/admin/items/{{ $item->id }}" onsubmit="return confirm('Удалить калькулятор? История сохранится.')">
      @csrf @method('DELETE')
      <button>Удалить</button>
    </form>
  @endif
</section>
@endforeach
<h2>История расчётов</h2>
<a href="/finance/admin/csv">Экспортировать все записи в CSV</a>
@forelse ($history as $row)
  <article>
    <b>№ {{ $row->id }} · {{ $row->title }} · {{ $row->created_at }}</b>
    <p>{{ $row->inputs }}</p>
    @foreach (json_decode($row->results, true) as $label=>$value)
      <div>{{ $label }} · {{ $value }} ₽</div>
    @endforeach
  </article>
@empty
  <p>Пока нет сохранённых расчётов.</p>
@endforelse
@if ($history->previousPageUrl())
<a href="{{ $history->previousPageUrl() }}">Назад</a>
@endif
@if ($history->nextPageUrl())
<a href="{{ $history->nextPageUrl() }}">Далее</a>
@endif
@endsection
