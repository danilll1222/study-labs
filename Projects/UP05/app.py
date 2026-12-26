"""Учебный журнал агентства. В интерфейсе используются только номера участников."""
import csv
import io
import os
import secrets
import sqlite3
import time
from datetime import date, datetime, timedelta
from pathlib import Path

from flask import (Flask, abort, flash, g, redirect, render_template, request,
                   session, url_for)

BASE = Path(__file__).resolve().parent
CHOICES = {
    'category': ('Физлицо', 'Юрлицо'),
    'kind': ('Квартира', 'Дом', 'Офис'),
    'district': ('Центр', 'Север', 'Юг', 'Запад', 'Восток'),
    'operation': ('Покупка', 'Продажа', 'Аренда'),
    'grade': ('Отличное', 'Хорошее', 'Нужен ремонт'),
}
SECTIONS = {'objects': 'Объекты', 'contracts': 'Договоры', 'visits': 'Осмотры',
            'deals': 'Сделки', 'reports': 'Отчёты'}


def db():
    if 'conn' not in g:
        conn = sqlite3.connect(app.config['DATABASE'], timeout=8)
        conn.row_factory = sqlite3.Row
        conn.execute('PRAGMA foreign_keys=ON')
        g.conn = conn
    return g.conn


def initialize():
    path = Path(app.config['DATABASE'])
    path.parent.mkdir(parents=True, exist_ok=True)
    conn = db()
    conn.executescript((BASE / 'schema.sql').read_text(encoding='utf-8'))
    with conn:
        conn.execute('BEGIN IMMEDIATE')
        if not conn.execute("SELECT value FROM settings WHERE key='seed'").fetchone():
            for sql in (BASE / 'demo.sql').read_text(encoding='utf-8').split(';'):
                if sql.strip():
                    conn.execute(sql)


app = Flask(__name__)
password = os.environ.get('ESTATE_PASSWORD', '')
secret = os.environ.get('ESTATE_SECRET', '')
prefix = os.environ.get('ESTATE_PREFIX', '').rstrip('/')
if prefix and (not prefix.startswith('/') or '..' in prefix):
    raise ValueError('Некорректный ESTATE_PREFIX')
if password and (len(password) < 12 or len(secret) < 32):
    raise ValueError('Для редактирования задайте пароль от 12 и секрет от 32 символов.')

app.config.update(
    DATABASE=os.environ.get('ESTATE_DB', str(BASE / 'instance' / 'agency.sqlite3')),
    SECRET_KEY=secret or secrets.token_hex(32), EDIT_PASSWORD=password,
    SESSION_COOKIE_NAME='estate_session', SESSION_COOKIE_PATH=prefix or '/',
    SESSION_COOKIE_HTTPONLY=True, SESSION_COOKIE_SAMESITE='Strict',
    SESSION_COOKIE_SECURE=os.environ.get('ESTATE_HTTPS') == '1',
    PERMANENT_SESSION_LIFETIME=timedelta(minutes=30), MAX_CONTENT_LENGTH=16384,
)

# Внешний прокси передаёт путь уже без /estate. url_for добавляет префикс обратно.
original_wsgi = app.wsgi_app
def mounted_app(environ, start_response):
    if prefix:
        environ['SCRIPT_NAME'] = prefix
    return original_wsgi(environ, start_response)
app.wsgi_app = mounted_app


@app.teardown_appcontext
def close_db(error):
    conn = g.pop('conn', None)
    if conn is not None:
        conn.close()


with app.app_context():
    initialize()


def editing():
    return bool(app.config['EDIT_PASSWORD'] and session.get('manager'))


@app.before_request
def protect_forms():
    if request.method == 'POST':
        token = session.get('csrf', '')
        if not token or not secrets.compare_digest(token.encode(), request.form.get('csrf', '').encode()):
            abort(403)
        if request.endpoint not in ('login', 'logout') and not editing():
            abort(403)


@app.after_request
def response_policy(response):
    response.headers['Content-Security-Policy'] = "default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'"
    response.headers['X-Content-Type-Options'] = 'nosniff'
    response.headers['Cache-Control'] = 'no-store'
    return response


@app.post('/login')
def login():
    expected = app.config['EDIT_PASSWORD']
    if not expected:
        abort(403)
    now = time.time()
    failures = [t for t in session.get('failures', []) if t > now - 60]
    if len(failures) >= 5:
        abort(429)
    if secrets.compare_digest(request.form.get('password', '').encode(), expected.encode()):
        session.clear()
        session.permanent = True
        session['manager'] = True
        flash('Включён режим менеджера.')
    else:
        session['failures'] = failures + [now]
        flash('Пароль не подошёл.')
    return redirect(url_for('home'), 303)


@app.post('/logout')
def logout():
    session.clear()
    return redirect(url_for('home'), 303)


def number(key, low=1, high=1_000_000_000):
    value = int(request.form.get(key, ''))
    if not low <= value <= high:
        raise ValueError
    return value


def choice(key):
    value = request.form.get(key)
    if value not in CHOICES[key]:
        raise ValueError
    return value


def day(key):
    return date.fromisoformat(request.form.get(key, '')).isoformat()


def active_contract(conn, contract_id, when):
    contract = conn.execute('SELECT * FROM contracts WHERE id=?', (contract_id,)).fetchone()
    if not contract or contract['state'] != 'Открыт':
        raise ValueError
    if not contract['signed'] <= when <= contract['expires']:
        raise ValueError
    return contract


def create_record(conn, action):
    if action == 'owner':
        return conn.execute('INSERT INTO owners(category) VALUES(?)', (choice('category'),)).lastrowid
    if action == 'client':
        return conn.execute('INSERT INTO clients DEFAULT VALUES').lastrowid
    if action == 'property':
        return conn.execute('INSERT INTO properties(owner_id,kind,district,area) VALUES(?,?,?,?)',
                            (number('owner'), choice('kind'), choice('district'), number('area', 1, 10000))).lastrowid
    if action == 'contract':
        fields = (number('property'), choice('operation'), day('signed'), day('expires'), number('rate', 1, 100))
        if fields[2] > fields[3]:
            raise ValueError
        return conn.execute('INSERT INTO contracts(property_id,operation,signed,expires,rate) VALUES(?,?,?,?,?)', fields).lastrowid
    if action == 'cancel':
        key = number('contract')
        change = conn.execute("UPDATE contracts SET state='Отменён' WHERE id=? AND state='Открыт'", (key,))
        if change.rowcount != 1:
            raise ValueError
        return key
    if action == 'visit':
        key = number('contract')
        moment = datetime.strptime(request.form.get('moment', ''), '%Y-%m-%dT%H:%M').isoformat(timespec='minutes')
        active_contract(conn, key, moment[:10])
        return conn.execute('INSERT INTO visits(contract_id,client_id,moment) VALUES(?,?,?)',
                            (key, number('client'), moment)).lastrowid
    if action == 'inspection':
        fields = (number('property'), day('inspected'), choice('grade'), number('valuation'), number('fee', 0))
        return conn.execute('INSERT INTO inspections(property_id,inspected,grade,valuation,fee) VALUES(?,?,?,?,?)', fields).lastrowid
    if action == 'deal':
        key, amount, completed = number('contract'), number('amount'), day('completed')
        contract = active_contract(conn, key, completed)
        commission = (amount * contract['rate'] + 50) // 100
        cursor = conn.execute('INSERT INTO deals(contract_id,client_id,completed,amount,commission) VALUES(?,?,?,?,?)',
                              (key, number('client'), completed, amount, commission))
        conn.execute("UPDATE contracts SET state='Закрыт' WHERE id=?", (key,))
        return cursor.lastrowid
    if action == 'payment':
        return conn.execute('INSERT INTO payments(paid,amount) VALUES(?,?)', (day('paid'), number('amount'))).lastrowid
    abort(404)


@app.post('/save/<action>')
def save(action):
    page = {'owner':'objects', 'property':'objects', 'contract':'contracts', 'cancel':'contracts',
            'client':'visits', 'visit':'visits', 'inspection':'visits', 'deal':'deals', 'payment':'reports'}
    conn = db()
    try:
        with conn:
            conn.execute('BEGIN IMMEDIATE')
            record = create_record(conn, action)
            conn.execute('INSERT INTO audit(action,record_id) VALUES(?,?)', (action, record))
        flash(f'Изменения сохранены. Запись № {record}.')
    except (ValueError, OverflowError):
        flash('Проверьте значения полей и даты. Осмотр и сделка должны попадать в срок открытого договора.')
    except sqlite3.IntegrityError:
        flash('Конфликт данных. Проверьте связи, свободное время и наличие открытого договора.')
    return redirect(url_for('home', tab=page[action]), 303)


def monthly_report(period):
    result = []
    limit = (period + '%',)
    for operation in CHOICES['operation']:
        row = db().execute('''SELECT count(*),coalesce(sum(amount),0),coalesce(sum(commission),0)
            FROM deals JOIN contracts ON contracts.id=deals.contract_id
            WHERE completed LIKE ? AND operation=?''', (*limit, operation)).fetchone()
        result.append((operation, *row))
    fees = db().execute('SELECT count(*),coalesce(sum(fee),0) FROM inspections WHERE inspected LIKE ?', limit).fetchone()
    result.append(('Инспекции', fees[0], 0, fees[1]))
    paid = db().execute('SELECT coalesce(sum(amount),0) FROM payments WHERE paid LIKE ?', limit).fetchone()[0]
    revenue = sum(r[3] for r in result)
    return result, paid, revenue


def period_value():
    try:
        return datetime.strptime(request.args.get('period', '2026-04'), '%Y-%m').strftime('%Y-%m')
    except ValueError:
        abort(400)


@app.get('/report.csv')
def report_csv():
    period = period_value()
    rows, paid, revenue = monthly_report(period)
    output = io.StringIO()
    writer = csv.writer(output, delimiter=';')
    writer.writerow(['Месяц','Операция','Кол-во','Сумма сделок, ₽','Доход, ₽','Налоговые перечисления, ₽'])
    for row in rows:
        writer.writerow([period, *row, ''])
    writer.writerow([period,'Итого',sum(r[1] for r in rows),sum(r[2] for r in rows),revenue,paid])
    return app.response_class(output.getvalue().encode('utf-8-sig'), mimetype='text/csv',
        headers={'Content-Disposition':f'attachment; filename="estate-{period}.csv"'})


@app.template_filter('rub')
def rub(amount):
    return f'{amount:,}'.replace(',', ' ') + ' ₽'


@app.get('/')
def home():
    tab = request.args.get('tab', 'objects')
    if tab not in SECTIONS:
        abort(404)
    session.setdefault('csrf', secrets.token_urlsafe(24))
    data = {}
    for table in ('owners','properties','clients','contracts','visits','inspections','deals','payments'):
        data[table] = db().execute('SELECT * FROM ' + table + ' ORDER BY id DESC').fetchall()
    data['active'] = [c for c in data['contracts'] if c['state']=='Открыт']
    data['free'] = [p for p in data['properties'] if p['id'] not in {c['property_id'] for c in data['active']}]
    period = period_value()
    rows, paid, revenue = monthly_report(period)
    return render_template('index.html', **data, tab=tab, sections=SECTIONS, options=CHOICES, editor=editing(),
        can_login=bool(app.config['EDIT_PASSWORD']), period=period, rows=rows, paid=paid, revenue=revenue,
        token=session['csrf'], today=date.today().isoformat())


if __name__ == '__main__':
    app.run(host='127.0.0.1', port=3055, debug=False)
