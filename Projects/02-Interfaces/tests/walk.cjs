const {JSDOM} = require('jsdom');
const {randomUUID} = require('node:crypto');
const {setTimeout: pause} = require('node:timers/promises');
const url = process.env.WALK_URL || 'http://127.0.0.1:3040/';
let cookie = '';
const withCookie = async (path, opts={}) => {
  const res = await fetch(new URL(path, url), {...opts,headers:{...opts.headers, cookie}});
  if (res.headers.has('set-cookie')) cookie=res.headers.get('set-cookie').split(';')[0];
  console.log('  ' + (opts.method||'GET').padEnd(7) + new URL(path,url).pathname.padEnd(27) + res.status);
  return res;
};
(async()=>{
  const html = await (await fetch(url)).text();
  const js = await (await fetch(new URL('script.js', url))).text();
  const {window:w} = new JSDOM(html, {url, runScripts:'outside-only'});
  w.fetch=withCookie;
  const $=s=>w.document.querySelector(s);
  function click(s){ $(s).click() }
  async function check(fn){
    for(let i=0;i<300 && !fn();i++) await pause(30);
    if(!fn()) throw Error('Нет ожидаемого элемента: '+fn+' '+$('#message').textContent);
  }
  async function step(title,fn,output,after=3100){
    console.log('\n\x1b[36m'+title+'\x1b[0m\n');
    await fn();
    await pause(100);
    console.log('\n\x1b[32m  ✓  '+output()+'\x1b[0m');
    await pause(after);
  }
  const email='demo-'+randomUUID().slice(0,5)+'@example.test', password=randomUUID();
  const auth=(type)=>{
    $('#auth').elements.email.value=email;$('#auth').elements.password.value=password;
    click('[value='+type+']');
  };
  await step('01 / Клиент  ·  каталог из MySQL',async()=>{
    w.eval(js);await check(()=>$('.card'));
  },()=> $('h1').textContent+'  ·  товаров: '+w.document.querySelectorAll('.card').length);
  await step('02 / Регистрация  ·  автоматический вход',async()=>{
    auth('registration');await check(()=>$('#email').textContent===email && $('.card a'));
  },()=> 'Покупатель: '+$('#email').textContent);
  await step('03 / Карточка товара  ·  добавление в корзину',async()=>{
    click('.card a');await check(()=>$('.detail'));click('.detail button');
    await check(()=>$('.detail button')?.textContent.includes('ещё'));
  },()=> $('h1').textContent+'  /  '+$('.detail strong').textContent+'  /  '+$('#basket').textContent);
  await step('04 / Изменение количества с 1 до 2',async()=>{
    click('#basket');await check(()=>$('.row'));
    click('[aria-label^="Увеличить"]'); await check(()=>$('.row span')?.textContent==='2');
  },()=> $('.row strong').textContent+'  ×  '+$('.row span').textContent+'  /  '+$('h2').textContent);
  await step('05 / Удаление позиции',async()=>{
    click('.row button.light'); await check(()=>$('#view p')?.textContent==='Пока пусто.');
  },()=> $('#basket').textContent+'  /  '+$('#view p').textContent);
  await step('06 / Возвращение к каталогу и выбор двух товаров',async()=>{
    click('#view a');await check(()=>$('.card'));click('.card button');
    await check(()=>$('#basket').textContent.endsWith('1') && $('.card:nth-child(2) button'));click('.card:nth-child(2) button');
    await check(()=>$('#basket').textContent.endsWith('2') && $('.card a'));
  },()=> $('#basket').textContent+'  /  '+$('.card a').textContent+' + '+$('.card:nth-child(2) a').textContent);
  await step('07 / Выход и повторный вход  ·  корзина сохраняется',async()=>{
    click('#logout');await check(()=>!$('#auth').hidden);
    auth('login');await check(()=>$('#basket').textContent.endsWith('2') && $('.card a'));
    click('#basket');await check(()=>$('.row'));
  },()=> $('#email').textContent+'  /  '+$('#basket').textContent+'  /  '+$('h2').textContent);
  await step('08 / Оформление и подтверждение заказа',async()=>{
    click('.actions button');await check(()=>$('.actions button')?.textContent.includes('Подтвердить'));
    click('.actions button');await check(()=>$('h1')?.textContent.includes('оформлен'));
  },()=> $('h1').textContent+'  /  '+$('#view p').textContent);
  await step('09 / Личный раздел  ·  история заказов',async()=>{
    click('#orders');await check(()=>$('.order'));
  },()=> $('.order h2').textContent+'  /  '+$('.order strong').textContent+'  /  '+$('#basket').textContent,2000);
  w.close()
})().catch(err=>{console.error(err);process.exit(1)});
