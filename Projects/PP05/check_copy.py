"""Тест резервного копирования и восстановления локальной учебной базы SQLite."""
import sqlite3, argparse
from pathlib import Path
from contextlib import closing
from tempfile import TemporaryDirectory
def summary(db):
    result={}
    for (name,) in db.execute("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"):
        table='"'+name.replace('"','""')+'"'
        result[name]=db.execute('SELECT count(*) FROM '+table).fetchone()[0]
    return result
def test_backup(src):
    # Исходник открывается строго для чтения. Обе копии удаляются вместе с временной папкой.
    with TemporaryDirectory() as folder:
        backup=Path(folder)/'copy.db'
        restored=Path(folder)/'restored.db'
        with closing(sqlite3.connect(src.resolve().as_uri()+'?mode=ro',uri=True)) as origin, closing(sqlite3.connect(backup)) as copy:
            origin.backup(copy)
            a=summary(origin)
        with closing(sqlite3.connect(backup)) as copy, closing(sqlite3.connect(restored)) as target:
            copy.backup(target)
            b=summary(target)
            ok=target.execute('PRAGMA integrity_check').fetchall()==[('ok',)]
            broken=target.execute('PRAGMA foreign_key_check').fetchall()
            print('Таблица • строк в исходной базе • после восстановления')
            for table,rows in a.items():
                print(table,rows,b.get(table,'нет таблицы'),sep=' • ')
            print('Количество строк совпадает —',a==b)
            print('Структурная целостность —',ok)
            print('Нарушений ссылок —',len(broken))
            if a!=b or not ok or broken:
                raise SystemExit('Проверки не пройдены.')
            print('Временные базы созданы отдельно от исходного файла и удаляются после теста.')
if __name__=='__main__':
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('file',type=Path,help='путь к учебной базе SQLite')
    test_backup(parser.parse_args().file)
