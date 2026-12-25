<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title') · Чудо Обувь</title>
  <link rel="icon" href="/shoes/logo.ico">
  <link rel="stylesheet" href="/shoes/bootstrap.min.css">
  <style>
    header,footer {background:#D2F6E7}
    .btn-action {background:#70B2AF;color:#102624}
    .btn-action:hover {background:#D2F6E7;border-color:#70B2AF}
    .shoe {width:100%;height:130px;object-fit:contain}
    a {color:#18534e}
  </style>
</head>
<body class="d-flex flex-column min-vh-100">
<header>
<nav class="container py-3 d-flex align-items-center gap-3 flex-wrap">
  <a href="/" class="fw-bold me-auto"><img src="/shoes/logo.png" width="72" alt=""> Чудо Обувь</a>
  <a href="/">Каталог</a>
  @guest
    <a href="/login">Войти</a><a href="/register">Регистрация</a>
  @else
    @if ((int) auth()->user()->is_admin === 1)
      <a href="{{ route('admin.shoes.index') }}">Управление товарами</a>
    @endif
    <a href="/cart">Корзина</a>
    <a href="/orders">{{ auth()->user()->is_admin ? 'Все заказы' : 'Мои заказы' }}</a>
    <form method="post" action="/logout">@csrf <button class="btn btn-action">Выйти</button></form>
  @endguest
</nav>
</header>
<main class="container py-4 flex-grow-1">
  <h1 class="mb-4">@yield('title')</h1>
  @if ($errors->any())
    <div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>
  @endif
  @if (session('notice'))
    <div role="status" class="alert alert-success">{{ session('notice') }}</div>
  @endif
  @yield('body')
</main>
<footer class="p-3 text-center">Чудо Обувь · Учебный магазин</footer>
</body>
</html>
