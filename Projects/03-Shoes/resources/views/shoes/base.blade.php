<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title') · Чудо Обувь</title>
  <link rel="icon" href="{{ url('/images/logo.ico') }}">
  <link rel="stylesheet" href="{{ url('/images/bootstrap.min.css') }}">
  <style>
    header,footer {background:#D2F6E7}
    .btn-action {background:#70B2AF;color:#102624}
    .btn-action:hover {background:#D2F6E7;border-color:#70B2AF}
    .shoe {width:100%;height:130px;object-fit:contain}
    a {color:#18534e;text-underline-offset:3px}
    .shoe {max-width:250px}
    article {background:#fff;overflow-wrap:anywhere}
    article:hover {box-shadow:0 6px 16px #11383212}
    header a {text-decoration:none;font-weight:500}
    header a:hover,article a:hover {color:#0a2723;text-decoration:underline}
    header img {object-fit:contain;max-height:58px;width:auto;max-width:72px}
    article h2 a {text-decoration:none}
    label {max-width:100%}
    @media(max-width:575px){article img{display:block;margin:auto}header nav a:first-child{width:100%}}
  </style>
</head>
<body class="d-flex flex-column min-vh-100">
<header>
<nav class="container py-3 d-flex align-items-center gap-3 flex-wrap">
  <a href="{{ url('/') }}" class="fw-bold me-auto"><img src="{{ url('/images/logo.png') }}" width="72" alt=""> Чудо Обувь</a>
  <a href="{{ url('/') }}">Каталог</a>
  @guest
    <a href="{{ url('/login') }}">Войти</a><a href="{{ url('/register') }}">Регистрация</a>
  @else
    @if ((int) auth()->user()->is_admin === 1)
      <a href="{{ route('admin.shoes.index') }}">Управление товарами</a>
    @endif
    <a href="{{ url('/cart') }}">Корзина</a>
    <a href="{{ url('/orders') }}">{{ auth()->user()->is_admin ? 'Все заказы' : 'Мои заказы' }}</a>
    <form method="post" action="{{ url('/logout') }}">@csrf <button class="btn btn-action">Выйти</button></form>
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
