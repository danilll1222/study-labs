@extends('finance.base')
@section('title', $current ? $current->title.' — онлайн-калькулятор' : 'Финансовые калькуляторы')
@section('content')
<h1>Финансовые калькуляторы</h1>
<nav aria-label="Выбор калькулятора">
@foreach ($list as $item)
  <a href="{{ url('/finance?id=') }}{{ $item->id }}" @if($current?->id === $item->id) aria-current="page" @endif>{{ $item->title }}</a>
@endforeach
</nav>
@if ($current)
@php
  $pension = $current->kind === 'pension';
  $inputs = $last ? json_decode($last->inputs, true) : [];
@endphp
<div class="split">
<section>
<h2>{{ $current->title }}</h2>
<form class="grid" method="post" action="{{ url('/finance/calculate') }}/{{ $current->id }}">
  @csrf
  <label class="wide">{{ $pension ? 'Начальная сумма' : ($current->kind === 'loan' ? 'Сумма кредита' : 'Стоимость') }}, ₽
    <input required type="number" step="0.01" min="0" max="1000000000" name="amount" value="{{ old('amount',$inputs['amount'] ?? $current->amount) }}">
  </label>
  @if ($current->kind === 'loan')
    <input type="hidden" name="first" value="0">
  @else
    <label class="wide">{{ $pension ? 'Ежемесячный взнос' : 'Первоначальный взнос' }}, ₽
      <input required type="number" step="0.01" min="0" max="1000000000" name="first" value="{{ old('first',$inputs['first'] ?? $current->first) }}">
    </label>
  @endif
  <label>Срок, лет<input required type="number" min="1" max="{{ $current->max_years }}" name="years" value="{{ old('years',$inputs['years'] ?? $current->years) }}"></label>
  <label>Годовая ставка, %<input required type="number" step="0.01" min="0" max="100" name="rate" value="{{ old('rate',$inputs['rate'] ?? $current->rate) }}"></label>
  <button class="wide">Рассчитать</button>
</form>
</section>
<section class="total">
@if ($last)
  @foreach (json_decode($last->results, true) as $label=>$value)
    @if ($loop->first)
      <p>{{ $pension ? 'Сумма к концу срока' : 'Ежемесячный платёж' }}
      <strong>{{ number_format($value, 2, ',', ' ') }} ₽</strong></p>
    @else
      <div class="pay"><span>{{ $label }}</span><b>{{ number_format($value, 2, ',', ' ') }} ₽</b></div>
    @endif
  @endforeach
  <p class="small">Последний расчёт за {{ $inputs['years'] }} г. по ставке {{ $inputs['rate'] }} % годовых.</p>
  <form action="{{ url('/finance/letter') }}" method="post">
    @csrf
    <input type="hidden" name="id" value="{{ $last->id }}">
    <label>Электронная почта<input type="email" name="email" required placeholder="name@example.test"></label>
    <button>Отправить результат</button>
  </form>
  @if(config('mail.default') === 'log')
    <small>Тестовый режим. Используйте вымышленный адрес, письмо останется в журнале приложения.</small>
  @endif
@else
  <h2>{{ $pension ? 'Как считаются накопления' : 'Как считается платёж' }}</h2>
  @if ($pension)
    <p>Проценты начисляются каждый месяц. В конце месяца к балансу прибавляется взнос. В результате видно, сколько вы внесли сами и сколько принесли проценты.</p>
  @else
    <p>Кредит погашается равными ежемесячными платежами. В сумму входят основной долг и проценты.</p>
    <p>Для оценки необходимого дохода умножаем ежемесячный платёж на 2,5.</p>
  @endif
  <p class="small">Заполните поля и нажмите «Рассчитать». Максимальный срок для этой программы составляет {{ $current->max_years }} лет.</p>
@endif
</section>
</div>
<details>
  <summary>Поделиться калькулятором</summary>
  <p>Ссылка открывает исходную форму. Суммы, адрес и результат в неё не входят.</p>
  <a href="{{ $canonical }}">{{ $current->title }}</a>
  <button type="button" class="link" id="copy-link" data-url="{{ $canonical }}">Скопировать ссылку</button>
  <small id="copy-note" role="status"></small>
</details>
<script defer src="{{ url('/share.js') }}"></script>
@else
<p>Калькуляторы временно недоступны.</p>
@endif
@guest
<details>
<summary>Вход администратора</summary>
<form class="inline" action="{{ url('/finance/login') }}" method="post">@csrf
  <label>Почта<input required type="email" name="email" autocomplete="username"></label>
  <label>Пароль<input required type="password" name="password" autocomplete="current-password"></label>
  <button>Войти</button>
</form>
</details>
@endguest
@endsection
