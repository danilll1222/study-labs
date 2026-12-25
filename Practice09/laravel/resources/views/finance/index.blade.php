@extends('finance.base')
@section('content')
<h1>Учебный расчёт</h1>
<p>Примеры в рублях. Расчёты сохраняются в локальной базе. Используй вымышленные значения.</p>
<nav>
@foreach ($list as $item)
<a href="/finance?id={{ $item->id }}">{{ $item->title }}</a>
@endforeach
</nav>
@if ($current)
<section>
<h2>{{ $current->title }}</h2>
<form method="post" action="/finance/calculate/{{ $current->id }}">
  @csrf
  <label>{{ $current->kind === 'pension' ? 'Начальная сумма' : 'Стоимость или сумма' }}
    <input required type="number" step="0.01" min="0" max="1000000000" name="amount" value="{{ old('amount',2000000) }}">
  </label>
  @if ($current->kind === 'loan')
    <input type="hidden" name="first" value="0">
  @else
    <label>{{ $current->kind === 'pension' ? 'Ежемесячный взнос' : 'Первый взнос' }}
      <input required type="number" step="0.01" min="0" max="1000000000" name="first" value="{{ old('first',500000) }}">
    </label>
  @endif
  <label>Лет<input required type="number" min="1" max="60" name="years" value="{{ old('years',20) }}"></label>
  <label>Годовая ставка, %<input required type="number" step="0.01" min="0" max="100" name="rate" value="{{ old('rate',$current->rate) }}"></label>
  <button>Рассчитать и сохранить</button>
</form>
</section>
@else
<p>Добавь первый калькулятор под учётной записью администратора.</p>
@endif
@if (session('results'))
<section>
<h2>Результат</h2>
@foreach (session('results') as $label=>$value)
<p>{{ $label }} · <b>{{ number_format($value, 2, ',', ' ') }} ₽</b></p>
@endforeach
<form action="/finance/letter" method="post">@csrf <button>Записать письмо в локальный журнал</button></form>
</section>
@endif
@guest
<details>
<summary>Вход администратора</summary>
<form action="/finance/login" method="post">@csrf
  <label>Учебный email<input required type="email" name="email"></label>
  <label>Пароль<input required type="password" name="password"></label>
  <button>Войти</button>
</form>
</details>
@endguest
@endsection
