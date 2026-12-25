const get = id => document.getElementById(id);
const view = get('view');
const money = n => n.toLocaleString('ru-RU') + ' ₽';
let user;
let basket = [];
let lastOrder;

async function api(url, method = 'GET', body) {
  const response = await fetch(url, {
    method, credentials: 'same-origin',
    headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body)
  });
  const result = await response.json();
  if (!response.ok) throw new Error(result.message);
  return result.data;
}

function el(tag, text, className = '') {
  const element = document.createElement(tag);
  element.className = className;
  element.textContent = text;
  return element;
}

async function run(action) {
  get('message').textContent = '';
  try {
    await action();
  } catch (error) {
    get('message').textContent = error.message;
  }
}

function button(text, action) {
  const btn = el('button', text);
  btn.type = 'button';
  btn.onclick = () => run(async () => {
    btn.disabled = true;
    try { await action(); } finally { btn.disabled = false; }
  });
  return btn;
}

function card(product) {
  const block = el('article', '', 'card');
  block.dataset.no = String(product.product_id).padStart(2, '0');
  const link = el('a', product.title);
  link.href = '#product/' + product.product_id;
  const add = button('В корзину', async () => {
    if (!user) {
      get('auth').elements.email.focus();
      throw new Error('Войди или зарегистрируйся выше.');
    }
    await api('/shopping-cart', 'POST', {product_id: product.product_id});
    await render();
  });
  block.append(link, el('p', product.description), el('strong', money(product.price)),
    el('small', 'В корзине — ' + product.quantity), add);
  return block;
}

function cart() {
  view.append(el('h1', 'Корзина'));
  if (!user) return view.append(el('p', 'Войди в аккаунт, чтобы увидеть свои товары.'));
  if (!basket.length) return view.append(el('p', 'Пока пусто. Выбери товар из каталога.'));
  let total = 0;
  for (const item of basket) {
    const row = el('article', '', 'row');
    const cost = item.quantity * item.price;
    total += cost;
    async function setCount(quantity) {
      await api('/shopping-cart', 'PATCH', {item_id: item.item_id, quantity});
      await render();
    }
    const minus = button('−', () => setCount(item.quantity - 1));
    const plus = button('+', () => setCount(item.quantity + 1));
    minus.disabled = item.quantity === 1;
    plus.disabled = item.quantity === 99;
    row.append(el('strong', item.title), minus, el('span', item.quantity), plus,
      el('b', money(cost)), button('Удалить', async () => {
        await api('/shopping-cart/' + item.item_id, 'DELETE');
        await render();
      }));
    view.append(row);
  }
  view.append(el('h2', 'Итого ' + money(total)), button('Оформить заказ', async () => {
    if (!window.confirm('Подтвердить учебный заказ на ' + money(total) + '?')) return;
    lastOrder = await api('/orders', 'POST');
    location.hash = '#done';
  }));
}

async function render() {
  user = await api('/auth/me');
  basket = user ? await api('/shopping-cart') : [];
  get('email').textContent = user?.email || '';
  get('auth').hidden = Boolean(user);
  get('account').hidden = !user;
  get('basket').textContent = 'Корзина · ' + basket.reduce((n, item) => n + item.quantity, 0);
  view.replaceChildren();
  const hash = location.hash;
  if (hash === '#cart') return cart();
  if (hash === '#done' && lastOrder) {
    return view.append(el('h1', 'Заказ № ' + lastOrder.order_id + ' оформлен'),
      el('p', 'Сумма ' + money(lastOrder.total) + '. Корзина очищена.'));
  }
  if (/^#product\/\d+$/.test(hash)) {
    const product = await api('/product/' + hash.split('/')[1]);
    view.append(el('h1', product.title), card(product));
    return;
  }
  const products = await api('/product');
  const grid = el('div', '', 'grid');
  products.forEach(item => grid.append(card(item)));
  view.append(el('h1', 'Техника для съёмок'), grid);
}
get('auth').onsubmit = event => {
  event.preventDefault();
  run(async () => {
    const body = Object.fromEntries(new FormData(get('auth')));
    await api('/auth/' + event.submitter.value, 'POST', body);
    get('auth').reset();
    await render();
  });
};
get('logout').onclick = () => run(async () => {
  await api('/auth/logout', 'POST');
  lastOrder = null;
  await render();
});
window.addEventListener('hashchange', () => run(render));
run(render);
