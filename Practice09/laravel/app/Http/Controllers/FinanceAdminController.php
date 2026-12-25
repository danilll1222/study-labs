<?php
namespace App\Http\Controllers;

use App\Services\FinanceMath;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FinanceAdminController extends Controller
{
    public function __construct()
    {
        // Проверка на каждом административном запросе, включая прямую ссылку CSV.
        $this->middleware(function ($request, $next) {
            abort_unless($request->user() && $request->user()->is_admin, 403);
            return $next($request);
        })->except('login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email'=>'required|email', 'password'=>'required|string']);
        if (!Auth::attempt($credentials + ['is_admin'=>true])) {
            return back()->withErrors(['email'=>'Проверь данные учебного администратора.']);
        }
        $request->session()->regenerate();
        return redirect('/finance/admin');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/finance');
    }

    public function index()
    {
        return view('finance.admin', [
            'list'=>DB::table('calculators')->orderBy('id')->get(),
            'history'=>DB::table('calculations')->orderByDesc('id')->simplePaginate(20),
            'kinds'=>FinanceMath::KINDS,
        ]);
    }

    public function save(Request $request, $id = null)
    {
        $values = $request->validate([
            'title'=>'required|string|max:80',
            'kind'=>['required', Rule::in(FinanceMath::KINDS)],
            'rate'=>['required', 'numeric', 'between:0,100', 'regex:/^\d+(?:\.\d{1,2})?$/'],
        ]);
        if ($id === null) DB::table('calculators')->insert($values);
        else DB::table('calculators')->where('id', $id)->update($values);
        return redirect('/finance/admin');
    }

    public function remove($id)
    {
        DB::table('calculators')->where('id', $id)->delete();
        return redirect('/finance/admin');
    }

    public function csv()
    {
        // Выгружаем только код формулы, числа и JSON, без свободного текста и адресов.
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Дата', 'Формула', 'Параметры', 'Результаты'], ';', '"', '');
            foreach (DB::table('calculations')->orderBy('id')->cursor() as $row) {
                fputcsv($out, [$row->id, $row->created_at, $row->kind, $row->inputs, $row->results], ';', '"', '');
            }
            fclose($out);
        }, 'calculations.csv', ['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
