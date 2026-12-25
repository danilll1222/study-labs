<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ПМ.09 · Учебный расчёт</title>
<style>
*{box-sizing:border-box}body{max-width:980px;margin:0 auto;padding:24px 16px;font:16px/1.5 system-ui,sans-serif;background:#f3f5f0;color:#173c34}
form,nav{display:flex;flex-wrap:wrap;gap:12px;align-items:end}section,article,details{padding:18px;border-radius:12px;background:white;margin:16px 0}
input,button,select{display:block;max-width:100%;padding:10px;font:inherit;border:1px solid #718a81;border-radius:6px;color:inherit}
button{color:white;background:#175446;cursor:pointer}a{color:#175446}summary{cursor:pointer}p{overflow-wrap:anywhere}label{max-width:100%}
</style>
</head>
<body>
<nav><a href="/finance">Калькуляторы</a>
@if (auth()->user()?->is_admin)
<a href="/finance/admin">Управление</a>
<form action="/finance/logout" method="post">@csrf <button>Выйти</button></form>
@endif
</nav>
@if ($errors->any())
<p role="alert">{{ $errors->first() }}</p>
@endif
@if (session('note'))
<p>{{ session('note') }}</p>
@endif
@yield('content')
</body>
</html>
