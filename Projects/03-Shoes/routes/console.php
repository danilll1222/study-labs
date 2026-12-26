<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Первичная настройка администратора доступна только из консоли.
Artisan::command('admin:create {email}', function () {
    $email = strtolower(trim($this->argument('email')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $this->error('Укажи корректный адрес администратора.');
        return 1;
    }
    if (User::whereEmail($email)->exists()) {
        $this->error('Этот адрес уже занят. Выбери другой адрес.');
        return 1;
    }
    $password = Str::random(20);
    $admin = new User();
    $admin->email = $email;
    $admin->name = 'Администратор';
    $admin->surname = 'Магазин';
    $admin->patronymic = 'Системный';
    $admin->password = Hash::make($password);
    $admin->is_admin = true;
    $admin->save();
    $this->info('Пароль для входа (показывается один раз) '.$password);
})->purpose('Создать отдельного администратора');
