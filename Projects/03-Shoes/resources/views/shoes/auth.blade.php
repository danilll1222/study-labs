@extends('shoes.base')
@section('title', $register ? 'Регистрация' : 'Вход')
@section('body')
<p>Учебная витрина. Используйте вымышленные данные и отдельный пароль. Заказы не передаются в доставку.</p>
<form method="post" class="col-md-5 d-grid gap-3">
  @csrf
  @if ($register)
    @foreach (['surname' => 'Фамилия', 'name' => 'Имя', 'patronymic' => 'Отчество'] as $name => $label)
      <label>{{ $label }}<input required name="{{ $name }}" value="{{ old($name) }}" maxlength="100" class="form-control"></label>
    @endforeach
  @endif
  <label>Почта<input required type="email" name="email" value="{{ old('email') }}" class="form-control"></label>
  <label>Пароль от 8 символов<input required type="password" minlength="8" maxlength="64" name="password" class="form-control"></label>
  @if ($register)
    <label>Повтори пароль<input required type="password" name="password_confirmation" class="form-control"></label>
  @endif
  <button class="btn btn-action">{{ $register ? 'Зарегистрироваться' : 'Войти' }}</button>
</form>
@endsection
