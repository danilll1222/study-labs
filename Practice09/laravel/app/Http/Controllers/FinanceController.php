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
        return view('finance.index', compact('list', 'current'));
    }

    public function store(Request $request, $id)
    {
        $calc = DB::table('calculators')->find($id);
        abort_unless($calc, 404);
        $money = ['required', 'numeric', 'min:0', 'max:1000000000', 'regex:/^\d+(?:\.\d{1,2})?$/'];
        $input = $request->validate([
            'amount'=>$money, 'first'=>$money, 'years'=>'required|integer|between:1,60',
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
        // Только последняя запись этой сессии доступна для подготовки тестового письма.
        $request->session()->put('finance_last', $record);
        return redirect('/finance?id='.$id)->with('results', $results)->withInput($input);
    }

    public function letter(Request $request)
    {
        $record = DB::table('calculations')->find($request->session()->get('finance_last'));
        abort_unless($record, 404);
        // Жёстко ограничиваем отправку локальным журналом. SMTP не используется.
        config([
            'logging.channels.finance_demo'=>['driver'=>'single', 'path'=>storage_path('logs/finance-demo.log')],
            'mail.mailers.finance_demo'=>['transport'=>'log', 'channel'=>'finance_demo'],
            'mail.from'=>['address'=>'study@example.test', 'name'=>'Учебный расчёт'],
        ]);
        $body = $record->title."\n";
        foreach (json_decode($record->results, true) as $key=>$value) {
            $body .= $key.' — '.$value." ₽\n";
        }
        Mail::mailer('finance_demo')->raw($body, function ($mail) {
            $mail->to('demo@example.test')->subject('Учебный расчёт');
        });
        return redirect('/finance?id='.$record->calculator_id)->with('note', 'Письмо записано в storage/logs/finance-demo.log. Внешней отправки нет.');
    }
}
