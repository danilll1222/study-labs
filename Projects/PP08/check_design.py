"""Проверка локальной копии афиши. Пример: python3 check_design.py /путь/к/UP08"""
from pathlib import Path
from xml.etree import ElementTree as ET
import argparse, re
def luminance(color):
    channels = [int(color[i:i+2],16)/255 for i in [1,3,5]]
    linear = [n/12.92 if n <= .04045 else ((n+.055)/1.055)**2.4 for n in channels]
    return sum(a*b for a,b in zip(linear,[.2126,.7152,.0722]))
def ratio(a,b):
    x,y=sorted((luminance(a),luminance(b)))
    return (y+.05)/(x+.05)
def audit(path):
    css=(path/'style.css').read_text(encoding='utf-8')
    colors=dict(re.findall(r'--([a-z-]+):\s*(#[0-9a-fA-F]{6})',css))
    print('Пары цветов. Более высокий коэффициент означает больший контраст.')
    for x,y in [('ink','bg'),('note','bg'),('blue','bg'),('blue','white')]:
        a=colors[x]
        b='#ffffff' if y=='white' else colors[y]
        print(f'{a} / {b} — {ratio(a,b):.2f} к 1')
    print('Файлы и пропорции')
    size=0
    for name in ['sea','light','nine']:
        file=path/'assets'/(name+'.svg')
        svg=ET.parse(file).getroot()
        w=float(svg.get('width',0));h=float(svg.get('height',0))
        if not w or not h:
            _,_,w,h=map(float,svg.get('viewBox','').split())
        value=file.stat().st_size
        size+=value
        print(f'{file.name} — {value} байт, {w:g} × {h:g}, формат 8 к 5 — {w*5==h*8}')
    print('Всего байт',size)
    print('Медиазапросы',', '.join(re.findall(r'@media\s*\(([^)]*)\)',css)))
    print('Ограничение. Скрипт проверяет объявленные значения, а не внешний вид страницы в браузере.')
if __name__=='__main__':
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('folder',type=Path)
    audit(parser.parse_args().folder)
