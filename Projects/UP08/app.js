'use strict';
const byId=id=>document.getElementById(id);
const hall=byId('hall'), genre=byId('genre');
const key='kadr.orders.v1';
const days=cinema.dates();
let day=days[0], current=null, selected=[];
let orders=[], saved=true;
function readOrders(){
  if(!saved) return;
  try {
    orders=cinema.decode(localStorage.getItem(key));
  } catch {
    saved=false;
  }
}
function writeOrders(){
  if(saved){
    try { localStorage.setItem(key,JSON.stringify(orders)); }
    catch { saved=false; }
  }
}
function element(tag,text,cls=''){
  const node=document.createElement(tag);
  node.textContent=text;
  if(cls) node.className=cls;
  return node;
}
function button(text,action){
  const node=element('button',text);
  node.type='button';
  node.addEventListener('click',action);
  return node;
}
function formatDate(date){
  const d=new Date(date+'T12:00:00');
  return d.toLocaleDateString('ru-RU',{day:'numeric',month:'short',weekday:'short'});
}
function initFilters(){
  for(const name of new Set(cinema.films.map(f=>f.genre))) genre.add(new Option(name,name));
  genre.addEventListener('change',renderFilms);
  for(const date of days){
    const btn=button(formatDate(date),()=>{
      day=date;
      for(const item of byId('days').children) item.setAttribute('aria-pressed',String(item===btn));
      renderFilms();
    });
    btn.setAttribute('aria-pressed',String(date===day));
    byId('days').append(btn);
  }
}
function renderFilms(){
  const list=byId('posters');
  list.replaceChildren();
  for(const film of cinema.films){
    if(genre.value && film.genre!==genre.value) continue;
    const card=byId('card').content.firstElementChild.cloneNode(true);
    card.querySelector('img').src='assets/'+film.id+'.svg';
    card.querySelector('h2').textContent=film.title;
    card.querySelector('.meta').textContent=[film.genre, film.minutes+' мин', film.age+'+'].join(' • ');
    card.querySelector('.description').textContent=film.description;
    for(const time of film.times){
      const session=cinema.show(film,day,time);
      const full=cinema.busy(session,orders).size===cinema.seats.length;
      const btn=button(time,()=>openHall(session));
      btn.append(element('small', full?'Мест нет':session.price+' ₽'));
      btn.disabled=full;
      btn.setAttribute('aria-label',film.title+' в '+time+', '+(full?'мест нет':session.price+' рублей'));
      card.querySelector('.times').append(btn);
    }
    list.append(card);
  }
}
function openHall(session){
  readOrders();
  current=session;
  selected=[];
  byId('notice').textContent='';
  byId('film').textContent=session.film.title;
  byId('session').textContent=[formatDate(session.date),session.time,session.price+' ₽ за место'].join(' • ');
  buildSeats();
  hall.showModal();
}
function buildSeats(){
  const room=byId('seats');
  room.replaceChildren();
  const taken=cinema.busy(current,orders);
  selected=selected.filter(n=>!taken.has(n));
  for(let row=1; row<=cinema.rows; row++){
    const line=element('div','','seat-row');
    line.append(element('span',row));
    for(let i=1;i<=cinema.columns;i++){
      const n=(row-1)*cinema.columns+i;
      const btn=button(i,()=>{
        byId('notice').textContent='';
        if(selected.includes(n)) selected=selected.filter(v=>v!==n);
        else if(selected.length<cinema.limit) selected.push(n);
        else byId('notice').textContent='Можно выбрать максимум четыре места.';
        btn.setAttribute('aria-pressed',String(selected.includes(n)));
        updateSummary();
      });
      btn.setAttribute('aria-label',cinema.label(n)+(taken.has(n)?', занято':''));
      btn.setAttribute('aria-pressed',String(selected.includes(n)));
      btn.disabled=taken.has(n);
      line.append(btn);
    }
    room.append(line);
  }
  updateSummary();
}
function updateSummary(){
  const total=selected.length*current.price;
  byId('summary').textContent=selected.length?selected.map(cinema.label).join(' • '):'Выберите место на схеме';
  byId('book').textContent='Забронировать'+(total?' за '+total+' ₽':'');
  byId('book').disabled=!total;
}
function renderOrders(message=''){
  const list=byId('orders');
  list.replaceChildren();
  byId('status').textContent=message;
  byId('count').textContent=orders.length;
  if(!saved) list.append(element('p','Хранилище недоступно. Новые брони сохраняются только до перезагрузки.'));
  if(!orders.length) list.append(element('p','Броней пока нет. Нажмите на время сеанса в афише и выберите места.'));
  for(const order of orders){
    const session=cinema.parse(order.key);
    const item=element('div','','order');
    const info=element('div','');
    info.append(element('h3',session.film.title+' • '+formatDate(session.date)+' • '+session.time),
      element('p',order.seats.map(cinema.label).join(' • ')),
      element('strong',order.seats.length*session.price+' ₽'));
    const remove=button('Отменить бронь',()=>{
      if(!confirm('Снять бронь на фильм «'+session.film.title+'»?')) return;
      readOrders();
      orders=orders.filter(v=>v.key!==order.key || String(v.seats)!==String(order.seats));
      writeOrders();
      renderOrders('Бронь отменена.');
      renderFilms();
      document.querySelector('#tickets h2').focus();
    });
    item.append(info,remove);
    list.append(item);
  }
}
byId('book').addEventListener('click',()=>{
  readOrders();
  if(new Date(current.date+'T'+current.time)<=new Date()){
    byId('notice').textContent='Сеанс уже начался. Обновите страницу для нового расписания.';
    return;
  }
  try {
    const order=cinema.reserve(current,selected,orders);
    orders.unshift(order);
    writeOrders();
  } catch(error) {
    byId('notice').textContent=error.message;
    buildSeats();
    return;
  }
  hall.close();
  renderFilms();
  renderOrders('Готово. Места забронированы в этом браузере.');
  document.querySelector('#tickets h2').focus();
  byId('tickets').scrollIntoView();
});
hall.querySelector('.close').addEventListener('click',()=>hall.close());
window.addEventListener('storage',event=>{
  if(event.key!==key && event.key!==null) return;
  readOrders();
  renderOrders('Список обновлён в другой вкладке.');
  renderFilms();
  if(hall.open){
    buildSeats();
    byId('notice').textContent='Схема мест обновлена. Проверьте выбор.';
  }
});
readOrders();
initFilters();
renderFilms();
renderOrders();
