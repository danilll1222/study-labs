<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · Ритм Банк</title>
@if(isset($current))
  <meta name="description" content="{{ $description }}">
  <link rel="canonical" href="{{ $canonical }}">
  <meta property="og:type" content="website">
  <meta property="og:title" content="{{ $current->title }} · Учебный калькулятор">
  <meta property="og:description" content="{{ $description }}">
  <meta property="og:url" content="{{ $canonical }}">
@endif
@if(!isset($current) || !empty($last) || auth()->check() || !config('finance.indexable'))
  <meta name="robots" content="noindex,nofollow">
@endif
<link rel="stylesheet" href="{{ url('/finance.css') }}">
</head>
<body>
<header>
  <a class="brand" href="{{ url('/finance') }}"><span aria-hidden="true">Р</span> Ритм Банк</a>
  <a href="{{ url('/finance') }}">Калькуляторы</a>
  @if (auth()->user()?->is_admin)
    <a href="{{ url('/finance/admin') }}">Управление</a>
    <form action="{{ url('/finance/logout') }}" method="post">@csrf <button class="link">Выйти</button></form>
  @endif
</header>
<main>
@if ($errors->any())
  <p class="notice error" role="alert">{{ $errors->first() }}</p>
@endif
@if (session('note'))
  <p class="notice" role="status">{{ session('note') }}</p>
@endif
@yield('content')
</main>
<footer>Ритм Банк · Учебный сервис. Введённые суммы и результаты сохраняются в истории расчётов.</footer>
</body>
</html>
