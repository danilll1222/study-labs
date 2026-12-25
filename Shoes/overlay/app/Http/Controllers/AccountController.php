<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'surname' => 'required|string|max:100',
            'patronymic' => 'required|string|max:100',
            'email' => 'required|email|max:190|unique:users',
            'password' => 'required|string|min:8|max:64|confirmed',
        ]);
        // Роль нельзя установить через форму регистрации.
        $user = new User();
        foreach (['name', 'surname', 'patronymic', 'email'] as $key) {
            $user->$key = $data[$key];
        }
        $user->password = Hash::make($data['password']);
        $user->save();
        Auth::login($user);
        $request->session()->regenerate();
        return redirect('/');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (!Auth::attempt($data)) {
            return back()->withErrors(['email' => 'Проверь почту и пароль.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
