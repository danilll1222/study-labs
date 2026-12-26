<?php
namespace App\Services;

use InvalidArgumentException;

final class FinanceMath
{
    public const KINDS = ['home', 'car', 'loan', 'pension'];

    // Данные предварительно проверены контроллером. Результаты клиента не используются.
    public static function calculate(string $kind, float $amount, float $first, int $years, float $rate): array
    {
        if (!in_array($kind, self::KINDS, true) || $years < 1 || $years > 60 ||
            $rate < 0 || $rate > 100 || $amount < 0 || $first < 0) {
            throw new InvalidArgumentException('Проверь параметры расчёта.');
        }
        $r = $rate / 1200;
        $months = $years * 12;
        $factor = (1 + $r) ** $months;
        if ($kind === 'pension') {
            // Учебная модель. Каждый взнос поступает в конце месяца.
            $invested = $amount + $first * $months;
            $future = $r == 0 ? $invested : $amount * $factor + $first * ($factor - 1) / $r;
            return ['Итог' => round($future, 2), 'Внесено' => round($invested, 2),
                'Начислено' => round($future - $invested, 2)];
        }
        $debt = $kind === 'loan' ? $amount : $amount - $first;
        if ($debt <= 0) throw new InvalidArgumentException('Сумма кредита должна быть положительной.');
        $payment = $r == 0 ? $debt / $months : $debt * $r * $factor / ($factor - 1);
        $total = $payment * $months;
        return ['Платёж' => round($payment, 2), 'Кредит' => round($debt, 2),
            'Все выплаты' => round($total, 2), 'Проценты' => round($total - $debt, 2),
            'Доход по условию' => round($payment * 2.5, 2)];
    }
}
