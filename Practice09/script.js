// Чистые функции не обращаются к странице. Их удобно проверять отдельно.
function credit(amount, first, years, rate) {
  const debt = amount - first;
  if (debt <= 0) throw new Error('Взнос должен быть меньше стоимости.');
  const months = years * 12;
  const r = rate / 1200;
  const factor = (1 + r) ** months;
  const payment = r === 0 ? debt / months : debt * r * factor / (factor - 1);
  const total = payment * months;
  return {debt, months, payment, total, interest: total - debt, income: payment * 2.5};
}

// Взносы в конце месяца. Этот способ начисления выбран для демонстрации.
function savings(amount, monthly, years, rate) {
  const months = years * 12;
  const r = rate / 1200;
  const factor = (1 + r) ** months;
  const invested = amount + monthly * months;
  const future = r === 0 ? invested : amount * factor + monthly * (factor - 1) / r;
  return {months, invested, future, growth: future - invested};
}

const examples = {
  home: ['Стоимость жилья, ₽', 2000000, 500000, 20, 9.6],
  car: ['Стоимость автомобиля, ₽', 800000, 200000, 3, 3.5],
  loan: ['Сумма кредита, ₽', 100000, 0, 1, 14.5],
  pension: ['Начальный капитал, ₽', 50000, 5000, 10, 6]
};
const get = id => document.getElementById(id);
const buttons = document.querySelectorAll('[data-kind]');
const fields = ['amount', 'first', 'years', 'rate'];
const money = n => n.toLocaleString('ru-RU', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ₽';
let kind = 'home';

function clearAnswer() {
  get('metric').textContent = 'Для нового результата нажми «Рассчитать»';
  get('answer').textContent = '';
  get('details').replaceChildren();
  get('note').textContent = '';
  get('letter').hidden = true;
  get('error').textContent = '';
}

function calculate() {
  clearAnswer();
  if (!get('form').reportValidity()) return;
  const values = fields.map(id => Number(get(id).value));
  let metric, answer, rows, note;
  try {
    if (kind === 'pension') {
      const s = savings(...values);
      metric = 'К концу срока';
      answer = money(s.future);
      rows = [['Месяцев', s.months], ['Собственные средства', money(s.invested)], ['Начислено', money(s.growth)]];
      note = 'Учебное допущение. Взносы в конце месяца, капитализация ежемесячная. Налоги и инфляция не учтены.';
    } else {
      const c = credit(...values);
      metric = 'Ежемесячный платёж';
      answer = money(c.payment);
      rows = [['Сумма кредита', money(c.debt)], ['Месяцев', c.months], ['Выплаты по кредиту', money(c.total)],
        ['Из них проценты', money(c.interest)], ['Доход по формуле задания', money(c.income)]];
      note = 'Выплаты без первоначального взноса, страховки и комиссий. Доход рассчитан как платёж × 2,5 по условию практики.';
    }
  } catch (error) {
    get('error').textContent = error.message;
    return;
  }
  get('metric').textContent = metric;
  get('answer').textContent = answer;
  get('note').textContent = note;
  for (const [label, value] of rows) {
    const row = document.createElement('div');
    const key = document.createElement('dt');
    const result = document.createElement('dd');
    key.textContent = label;
    result.textContent = value;
    row.append(key, result);
    get('details').append(row);
  }
  const title = document.querySelector('[aria-pressed="true"]').textContent;
  const body = ['Учебный расчёт. ' + title, 'Ставка ' + values[3] + '%', metric + ' — ' + answer,
    ...rows.map(row => row.join(' — ')), note].join('\n');
  get('letter').href = 'mailto:?subject=' + encodeURIComponent(title) + '&body=' + encodeURIComponent(body);
  get('letter').hidden = false;
}

function select(type) {
  kind = type;
  const [label, ...values] = examples[type];
  buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.kind === type)));
  get('amountLabel').textContent = label;
  get('amount').min = type === 'pension' ? '0' : '1';
  get('extra').hidden = type === 'loan';
  get('first').disabled = type === 'loan';
  get('firstLabel').textContent = type === 'pension' ? 'Взнос в конце месяца, ₽' : 'Первоначальный взнос, ₽';
  fields.forEach((id, i) => { get(id).value = values[i]; });
  calculate();
}

buttons.forEach(button => button.onclick = () => select(button.dataset.kind));
get('reset').onclick = () => select(kind);
get('form').oninput = clearAnswer;
get('form').onsubmit = event => {
  event.preventDefault();
  calculate();
};
select('home');
