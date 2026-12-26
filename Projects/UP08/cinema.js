// Часы сеансов не пересекаются. Даже между двумя самыми длинными фильмами есть перерыв.
const cinema = (() => {
  const films = [
    {id:'sea', title:'На берегу', genre:'Драма', age:12, minutes:23,
      description:'В последний день лета два брата идут к морю, чтобы найти зарытую десять лет назад капсулу времени.',
      times:['12:00','17:00']},
    {id:'light', title:'Встречный свет', genre:'Детектив', age:16, minutes:27,
      description:'Водитель ночного такси узнаёт в голосе пассажира ведущего радиостанции, закрывшейся много лет назад.',
      times:['14:00','20:00']},
    {id:'nine', title:'Девять минут', genre:'Комедия', age:6, minutes:18,
      description:'До отправления поезда девять минут. В кармане лежит билет, в руках чемодан, и оба они чужие.',
      times:['15:30','18:30']}
  ];
  const limit = 4;
  const rows = 4, columns = 8;
  const seats = Array.from({length:rows*columns},(_,i)=>i+1);
  const number = n => String(n).padStart(2,'0');
  function dates(now = new Date()) {
    return [1,2,3].map(offset => {
      const d = new Date(now.getFullYear(), now.getMonth(), now.getDate()+offset,12);
      return d.getFullYear()+'-'+number(d.getMonth()+1)+'-'+number(d.getDate());
    });
  }
  function show(film,date,time) {
    return {film,date,time, key:[film.id,date,time].join('/'), price:time<'17:00'?300:450};
  }
  function parse(key) {
    if (typeof key !== 'string') return null;
    const [id,date,time] = key.split('/');
    const film=films.find(f=>f.id===id);
    if (!film || !film.times.includes(time) || !/^\d{4}-\d{2}-\d{2}$/.test(date)) return null;
    const d = new Date(date+'T00:00:00Z');
    if (!Number.isFinite(d.getTime()) || d.toISOString().slice(0,10)!==date) return null;
    const result = show(film,date,time);
    return result.key===key ? result : null;
  }
  // Номер места внутри программы сквозной. В интерфейсе показаны ряд и место в ряду.
  function label(n) {
    return 'ряд '+Math.ceil(n/columns)+', место '+((n-1)%columns+1);
  }
  function busy(session,orders) {
    const n=(Number(session.date.slice(-2))+Number(session.time.slice(0,2)))%7;
    const occupied=new Set([n+1,n+10,n+18,n+26]);
    for (const order of orders) {
      if (order.key===session.key) order.seats.forEach(seat=>occupied.add(seat));
    }
    return occupied;
  }
  function valid(list) {
    return Array.isArray(list) && list.length>0 && list.length<=limit &&
      list.every(n=>seats.includes(n)) && new Set(list).size===list.length;
  }
  function reserve(session,list,orders) {
    if (!session || !parse(session.key) || !valid(list)) throw Error('Выберите от одного до четырёх разных мест.');
    const occupied=busy(session,orders);
    if (list.some(n=>occupied.has(n))) throw Error('Одно из мест уже занято. Проверьте выбор.');
    return {key:session.key,seats:[...list].sort((a,b)=>a-b)};
  }
  function decode(raw) {
    const orders=JSON.parse(raw || '[]');
    if (!Array.isArray(orders)) throw Error('Неверный формат');
    const result=[];
    for (const order of orders) result.push(reserve(parse(order.key),order.seats,result));
    return result;
  }
  return {films, dates, show, parse, rows, columns, seats, label, limit, busy, reserve, decode};
})();
if (typeof module !== 'undefined') module.exports=cinema;
