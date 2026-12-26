const {test}=require('node:test');
const assert=require('node:assert/strict');
const cinema=require('../cinema.js');
const film=cinema.films[0];
const first=cinema.show(film,'2027-01-03','12:00');
const second=cinema.show(film,'2027-01-03','17:00');
const taken=cinema.busy(first,[]);
const free=cinema.seats.filter(n=>!taken.has(n));
const initial=cinema.reserve(first,[free[0]],[]);
test('Переход между годами',()=>{
  assert.deepEqual(cinema.dates(new Date(2026,11,30)),['2026-12-31','2027-01-01','2027-01-02']);
});
test('29 февраля в високосном году',()=>{
  assert.equal(cinema.dates(new Date(2028,1,28))[0],'2028-02-29');
});
test('Цена до и после 17 часов',()=>{
  assert.equal(first.price,300);
  assert.equal(second.price,450);
});
test('Места на границах рядов',()=>{
  assert.equal(cinema.label(8),'ряд 1, место 8');
  assert.equal(cinema.label(9),'ряд 2, место 1');
  assert.equal(cinema.label(32),'ряд 4, место 8');
});
test('Сеанс восстанавливается из ключа',()=>{
  assert.deepEqual(cinema.parse(first.key),first);
  for(const key of ['sea/2027-02-29/12:00','sea/2027-03-01/14:00','abc',null]) assert.equal(cinema.parse(key),null);
});
test('Нельзя бронировать занятое место',()=>{
  assert.throws(()=>cinema.reserve(first,[[...taken][0]],[]));
  assert.throws(()=>cinema.reserve(first,initial.seats,[initial]));
});
test('Четыре места допустимы, пять или ноль нет',()=>{
  assert.equal(cinema.reserve(first,free.slice(0,4),[]).seats.length,4);
  for (const list of [[],free.slice(0,5),[0],[33],[free[0],free[0]],['2']]) assert.throws(()=>cinema.reserve(first,list,[]));
});
test('Брони разных дат не пересекаются',()=>{
  const later=cinema.show(film,'2027-01-10','12:00');
  assert.equal(cinema.busy(later,[initial]).has(free[0]),false);
});
test('Хранение и восстановление заказов',()=>{
  assert.deepEqual(cinema.decode(JSON.stringify([initial])),[initial]);
  for (const raw of ['{}','{','[null]',JSON.stringify([initial,initial])]) assert.throws(()=>cinema.decode(raw));
});
