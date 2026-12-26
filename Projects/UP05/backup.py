"""Создание проверенной копии без перезаписи существующих файлов."""
import os
import sqlite3
from contextlib import closing
from datetime import datetime
from pathlib import Path

source = Path(os.environ.get('ESTATE_DB', Path(__file__).parent / 'instance' / 'agency.sqlite3')).resolve()
if not source.is_file():
    raise SystemExit('Файл БД не найден. Запустите приложение и проверьте ESTATE_DB.')
target = source.with_name('agency-' + datetime.now().strftime('%Y%m%d-%H%M%S-%f') + '.sqlite3')
target.touch(mode=0o600, exist_ok=False)
with closing(sqlite3.connect(source.as_uri() + '?mode=ro', uri=True)) as db:
    with closing(sqlite3.connect(target)) as copy:
        db.backup(copy)
        if copy.execute('PRAGMA integrity_check').fetchone()[0] != 'ok' or copy.execute('PRAGMA foreign_key_check').fetchall():
            raise SystemExit('Нарушена целостность копии.')
print('Копия проверена:', target)
