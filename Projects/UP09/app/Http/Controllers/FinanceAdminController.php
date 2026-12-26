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
            // Счётчик отражает расчёты всех страниц истории, без данных пользователей.
            'totals'=>DB::table('calculations')->selectRaw('kind, count(*) as amount')
                ->groupBy('kind')->orderBy('kind')->pluck('amount','kind'),
            'history'=>DB::table('calculations')->orderByDesc('id')->simplePaginate(20),
            'kinds'=>FinanceMath::KINDS,
        ]);
    }

    public function save(Request $request, $id = null)
    {
        $values = $request->validate([
            'title'=>'required|string|max:80',
            'kind'=>['required', Rule::in(FinanceMath::KINDS)],
            'amount'=>'required|numeric|decimal:0,2|between:0,1000000000',
            'first'=>'required|numeric|decimal:0,2|between:0,1000000000',
            'max_years'=>'required|integer|between:1,60',
            'years'=>'required|integer|between:1,60|lte:max_years',
            'rate'=>['required', 'numeric', 'between:0,100', 'regex:/^\d+(?:\.\d{1,2})?$/'],
        ]);
        // Новые значения должны давать корректный расчёт при первом открытии.
        if ($values['kind'] === 'loan') $values['first'] = 0;
        try {
            FinanceMath::calculate($values['kind'], $values['amount'], $values['first'], $values['years'], $values['rate']);
        } catch (\InvalidArgumentException $error) {
            return back()->withErrors(['amount'=>$error->getMessage()]);
        }
        if ($id === null) DB::table('calculators')->insert($values);
        else DB::table('calculators')->where('id', $id)->update($values);
        return redirect('/finance/admin')->with('note','Сохранено.');
    }

    public function remove($id)
    {
        DB::table('calculators')->where('id', $id)->delete();
        return redirect('/finance/admin')->with('note','Калькулятор удалён. История сохранена.');
    }

    public function csv()
    {
        // Выгружаем только код формулы, числа, без свободного текста и адресов.
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Дата', 'Формула', 'Сумма', 'Взнос', 'Срок (лет)', 'Ставка (%)', 'Платёж', 'Кредит', 'Все выплаты', 'Проценты', 'Доход', 'Итог', 'Внесено', 'Начислено'], ';', '"', '');
            foreach (DB::table('calculations')->orderBy('id')->cursor() as $row) {
                $in = json_decode($row->inputs, true);
                $results = json_decode($row->results, true);
                $data = [$row->id, $row->created_at, $row->kind, $in['amount'], $in['first'], $in['years'], $in['rate']];
                foreach (['Платёж','Кредит','Все выплаты','Проценты','Доход по условию','Итог','Внесено','Начислено'] as $label) {
                    $data[] = $results[$label] ?? '';
                }
                fputcsv($out, $data, ';', '"', '');
            }
            fclose($out);
        }, 'calculations.csv', ['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
