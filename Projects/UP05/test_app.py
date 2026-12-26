import os
import secrets
import sqlite3
import tempfile
import unittest
from pathlib import Path

temp = tempfile.TemporaryDirectory()
os.environ.update(
    ESTATE_DB=str(Path(temp.name) / 'initial.sqlite3'),
    ESTATE_SECRET=secrets.token_urlsafe(34), ESTATE_PASSWORD=secrets.token_hex(16),
    ESTATE_PREFIX='/estate', ESTATE_HTTPS='0',
)
from app import app, db, initialize
from werkzeug.middleware.dispatcher import DispatcherMiddleware
from werkzeug.exceptions import NotFound

# Как на сервере: клиент обращается к /estate/, а прокси удаляет этот префикс.
app.wsgi_app = DispatcherMiddleware(NotFound(), {'/estate': app.wsgi_app})


class EstateTests(unittest.TestCase):
    def setUp(self):
        app.config.update(TESTING=True, DATABASE=str(Path(temp.name) / (self._testMethodName + '.sqlite3')),
                          EDIT_PASSWORD=os.environ['ESTATE_PASSWORD'])
        with app.app_context():
            initialize()
        self.client = app.test_client()
        self.client.get('/estate/')

    def value(self, sql):
        with app.app_context():
            return db().execute(sql).fetchone()[0]

    def post(self, url, **data):
        with self.client.session_transaction('/estate/') as state:
            data['csrf'] = state['csrf']
        return self.client.post('/estate' + url, data=data)

    def manager(self):
        result = self.post('/login', password=os.environ['ESTATE_PASSWORD'])
        self.assertEqual(result.status_code, 303)
        self.client.get('/estate/')

    def test_sections_and_subfolder_links(self):
        for tab in ('objects','contracts','visits','deals','reports'):
            page = self.client.get('/estate/?tab=' + tab)
            self.assertEqual(page.status_code, 200)
            self.assertIn(b'/estate/static/style.css', page.data)
            self.assertNotIn(b'/save/', page.data)
        self.assertEqual(self.client.get('/estate/?tab=other').status_code, 404)

    def test_protected_forms(self):
        self.assertEqual(self.post('/save/client').status_code, 403)
        self.post('/login', password='wrong')
        self.assertEqual(self.post('/save/client').status_code, 403)
        self.manager()
        self.assertEqual(self.client.post('/estate/save/client').status_code, 403)
        self.assertEqual(self.value('SELECT count(*) FROM clients'), 3)
        self.post('/logout')
        self.client.get('/estate/')
        self.assertEqual(self.post('/save/client').status_code, 403)

    def test_read_only(self):
        app.config['EDIT_PASSWORD'] = ''
        self.assertEqual(self.post('/login', password='').status_code, 403)
        self.assertNotIn(b'name="password"', self.client.get('/estate/').data)

    def test_owner_with_several_properties(self):
        self.manager()
        self.post('/save/owner', category='Юрлицо')
        for area in (30,60):
            self.post('/save/property', owner=4, kind='Офис', district='Восток', area=area)
        self.assertEqual(self.value('SELECT count(*) FROM properties WHERE owner_id=4'), 2)
        self.post('/save/property', owner=100, kind='Дом', district='Север', area=50)
        self.assertEqual(self.value('SELECT count(*) FROM properties'), 7)

    def test_creation_and_cancellation(self):
        self.manager()
        values = dict(property=5, operation='Аренда', signed='2026-04-04', expires='2026-04-15', rate=40)
        self.post('/save/contract', **{**values, 'expires':'2026-04-01'})
        self.post('/save/contract', **values)
        self.post('/save/contract', **values)
        self.assertEqual(self.value('SELECT count(*) FROM contracts'), 5)
        self.post('/save/cancel', contract=5)
        self.assertEqual(self.value('SELECT state FROM contracts WHERE id=5'), 'Отменён')
        self.post('/save/deal', contract=5, client=1, completed='2026-04-05', amount=50000)
        self.assertEqual(self.value('SELECT count(*) FROM deals'), 2)

    def test_viewing_time_and_inspection(self):
        self.manager()
        self.post('/save/client')
        for stamp in ('2026-04-01T10:00', '2026-04-14T11:00', '2026-04-14T11:00'):
            self.post('/save/visit', client=4, contract=2, moment=stamp)
        self.post('/save/visit', client=4, contract=3, moment='2026-04-14T11:00')
        self.assertEqual(self.value('SELECT count(*) FROM visits WHERE client_id=4'), 1)
        self.post('/save/inspection', property=5, inspected='2026-04-14', grade='Хорошее', valuation=4000000, fee=4500)
        self.assertEqual(self.value('SELECT valuation FROM inspections WHERE property_id=5'), 4000000)

    def test_transaction_and_commission(self):
        self.manager()
        self.post('/save/deal', contract=2, client=9999, completed='2026-04-16', amount=8900025)
        self.assertEqual(self.value('SELECT state FROM contracts WHERE id=2'), 'Открыт')
        for _ in range(2):
            self.post('/save/deal', contract=2, client=1, completed='2026-04-16', amount=8900025)
        self.assertEqual(self.value('SELECT state FROM contracts WHERE id=2'), 'Закрыт')
        self.assertEqual(self.value('SELECT commission FROM deals WHERE contract_id=2'), 178001)
        self.assertEqual(self.value('SELECT count(*) FROM audit'), 1)

    def test_report_and_export(self):
        self.manager()
        self.post('/save/payment', paid='2026-04-28', amount=500)
        response = self.client.get('/estate/report.csv?period=2026-04')
        self.assertEqual(response.status_code, 200)
        self.assertIn('Итого;4;5048000;179700;9500', response.data.decode('utf-8-sig'))
        self.assertIn('Итого;0;0;0;0', self.client.get('/estate/report.csv?period=2026-02').data.decode('utf-8-sig'))
        self.assertEqual(self.client.get('/estate/report.csv?period=2026-15').status_code, 400)

    def test_backup_restore(self):
        copy_path = str(Path(temp.name) / 'copy.sqlite3')
        with app.app_context():
            copy = sqlite3.connect(copy_path)
            db().backup(copy)
            try:
                self.assertEqual(copy.execute('PRAGMA integrity_check').fetchone()[0], 'ok')
                self.assertEqual(copy.execute('PRAGMA foreign_key_check').fetchall(), [])
                self.assertEqual(copy.execute('SELECT count(*) FROM deals').fetchone()[0], 2)
            finally:
                copy.close()


if __name__ == '__main__':
    unittest.main()
