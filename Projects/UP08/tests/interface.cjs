const {JSDOM}=require('jsdom'),assert=require('node:assert/strict'),fs=require('fs');
const data=f=>fs.readFileSync(require('node:path').join(__dirname,'..',f),'utf8');
const code=data('cinema.js')+'\n'+data('app.js');
function load(value=null,blocked=false){
 const dom=new JSDOM(data('index.html'),{runScripts:'outside-only',url:'https://demo.invalid/'});
 const win=dom.window;
 win.HTMLDialogElement.prototype.showModal=function(){this.open=true};
 win.HTMLDialogElement.prototype.close=function(){this.open=false};
 win.HTMLElement.prototype.scrollIntoView=()=>{};
 win.confirm=()=>true;
 if (value)win.localStorage.setItem('kadr.orders.v1',value)
 if(blocked)Object.defineProperty(win,'localStorage',{get:()=>{throw Error('disabled')}})
 win.eval(code)
 return win
}
let win=load(),doc=win.document,all=s=>Array.from(doc.querySelectorAll(s)),get=s=>doc.querySelector(s),click=s=>get(s).click();
assert.equal(all('article').length,3); assert.equal(all('.times button').length,6);
get('#genre').value='Комедия';get('#genre').dispatchEvent(new win.Event('change'));assert.equal(all('article').length,1);
all('#days button')[1].click();click('.times button');
assert.equal(all('#seats button').length,32);assert.equal(all('#seats button:disabled').length,4);
assert.ok(get('#book').disabled);
const seat=all('#seats button:enabled');
seat.slice(0,5).forEach(n=>n.click());
assert.equal(all('#seats [aria-pressed=true]').length,4);
assert.match(get('#book').textContent,/1200/);assert.match(get('#notice').textContent,/четыре/);
seat[0].click();assert.match(get('#book').textContent,/900/);
click('#book');assert.equal(all('.order').length,1);assert.ok(!get('#hall').open);
const stored=win.localStorage.getItem('kadr.orders.v1'); win.close();
win=load(stored);doc=win.document;assert.equal(all('.order').length,1);all('#days button')[1].click();all('.times button')[4].click();
assert.equal(all('#seats button:disabled').length,7); click('.close');click('.order button');
assert.equal(all('.order').length,0); assert.equal(get('#count').textContent,'0');
all('.times button')[4].click(); assert.equal(all('#seats button:disabled').length,4);
win.close();
for(const w of [load('!bad'),load(null,true)]){win=w;doc=w.document;assert.match(get('#orders').textContent,/недоступно/);click('.times button');click('#seats button:enabled');click('#book');assert.equal(all('.order').length,1);w.close()}
console.log('PASS DOM: films, genre, days, hall, seat limit, price, booking, persistence, cancel, storage disabled/corrupt')
