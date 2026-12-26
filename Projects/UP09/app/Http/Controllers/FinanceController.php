<?php
namespace App\Http\Controllers;

use App\Services\FinanceMath;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class FinanceController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['id'=>'sometimes|integer|min:1']);
        $list = DB::table('calculators')->orderBy('id')->get();
        $current = $list->firstWhere('id', $request->query('id')) ?? $list->first();
        $last = DB::table('calculations')->find($request->session()->get('finance_last'));
        if (!$current || !$last || $last->calculator_id != $current->id) $last = null;
        // Только идентификатор программы включается в ссылку и метаданные.
        $canonical = $current ? url('/finance?id='.$current->id) : url('/finance');
        $description = match ($current?->kind) {
            'home' => 'Рассчитайте платёж по ипотеке с учётом срока и первоначального взноса. Посмотрите сумму процентов и необходимый доход.',
            'car' => 'Узнайте ежемесячный платёж за автомобиль, общую стоимость кредита и размер процентов с учётом первого взноса.',
            'loan' => 'Рассчитайте ежемесячный платёж и переплату по потребительскому кредиту. Укажите сумму, годовую ставку и срок.',
            'pension' => 'Оцените будущие накопления с ежемесячным пополнением. Сравните сумму собственных взносов и начисленных процентов.',
            default => 'Финансовые калькуляторы учебного сервиса Ритм Банк.',
        };
        return response()->view('finance.index', compact('list','current','last','canonical','description'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, $id)
    {
        $calc = DB::table('calculators')->find($id);
        abort_unless($calc, 404);
        $money = ['required', 'numeric', 'min:0', 'max:1000000000', 'regex:/^\d+(?:\.\d{1,2})?$/'];
        $input = $request->validate([
            'amount'=>$money, 'first'=>$money, 'years'=>'required|integer|between:1,'.$calc->max_years,
            'rate'=>['required', 'numeric', 'between:0,100', 'regex:/^\d+(?:\.\d{1,2})?$/'],
        ]);
        if ($calc->kind === 'loan') $input['first'] = 0;
        try {
            $results = FinanceMath::calculate($calc->kind, $input['amount'], $input['first'], $input['years'], $input['rate']);
        } catch (\InvalidArgumentException $error) {
            throw ValidationException::withMessages(['amount'=>$error->getMessage()]);
        }

        $record = DB::table('calculations')->insertGetId([
            'calculator_id'=>$calc->id, 'title'=>$calc->title, 'kind'=>$calc->kind,
            'inputs'=>json_encode($input, JSON_THROW_ON_ERROR),
            'results'=>json_encode($results, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
        // Сохраняем номер последнего расчёта в сессии. Чужой результат получить нельзя.
        $request->session()->put('finance_last', $record);
        return redirect('/finance?id='.$id);
    }

    public function letter(Request $request)
    {
        $record = DB::table('calculations')->find($request->session()->get('finance_last'));
        abort_unless($record, 404);
        $data = $request->validate(['email'=>'required|email|max:190', 'id'=>'required|integer']);
        // Если в другой вкладке был новый расчёт, не отправляем устаревшие данные.
        abort_unless((int) $data['id'] === $record->id, 409, 'Обнови страницу расчёта.');
        $input = json_decode($record->inputs, true);
        $body = $record->title."\n";
        $body .= "Сумма {$input['amount']} ₽. Взнос {$input['first']} ₽. Срок {$input['years']} г. Ставка {$input['rate']} %.\n";
        foreach (json_decode($record->results, true) as $key=>$value) {
            $body .= $key.' — '.number_format($value, 2, ',', ' ')." ₽\n";
        }
        try {
            Mail::raw($body, function ($mail) use ($data) {
                $mail->to($data['email'])->subject('Ритм Банк · результат расчёта');
            });
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $error) {
            return back()->withErrors(['email'=>'Почтовый сервер недоступен. Попробуйте позже.']);
        }
        $status = config('mail.default') === 'log'
            ? 'Тестовое письмо сохранено в storage/logs/laravel.log. Для доставки включите SMTP.'
            : 'Письмо передано почтовому сервису.';
        return redirect('/finance?id='.$record->calculator_id)->with('note', $status);
    }
}
