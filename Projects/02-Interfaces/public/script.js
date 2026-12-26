const get = id => document.getElementById(id);
const view = get('view');
const money = n => n.toLocaleString('ru-RU') + ' ₽';
const icons = {'Звук': 'mic', 'Свет': 'light', 'Опоры': 'tripod'};
let user;
let basket = [];
let lastOrder;

async function api(url, method = 'GET', body) {
  const response = await fetch(url, {
    method, credentials: 'same-origin',
    headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body)
  });
  const result = await response.json();
  if (!response.ok) {
    if (response.status === 401 && user) {
      lastOrder = null;
      await render();
    }
    throw new Error(result.message);
  }
  return result.data;
}

function el(tag, text = '', className = '') {
  const element = document.createElement(tag);
  element.className = className;
  element.textContent = text;
  return element;
}

function link(text, path) {
  const a = el('a', text);
  a.href = path;
  return a;
}

async function run(action) {
  get('message').textContent = '';
  try {
    await action();
  } catch (error) {
    const message = get('message');
    message.textContent = error instanceof TypeError ? 'Нет связи с сервером.' : error.message;
    message.scrollIntoView?.({block: 'nearest'});
  }
}

function button(text, action, className = '') {
  const btn = el('button', text, className);
  btn.type = 'button';
  btn.onclick = () => run(async () => {
    btn.disabled = true;
    try { await action(); } finally { btn.disabled = false; }
  });
  return btn;
}

function card(product, detail = false) {
  const block = el('article', '', detail ? 'detail' : 'card');
  const picture = el('div', '', 'pic');
  picture.dataset.category = product.category;
  const image = el('img');
  image.alt = '';
  image.src = 'icons/' + (icons[product.category] || 'light') + '.svg';
  picture.append(image, el('span', product.category));
  const price = el('div', '', 'bar');
  const label = product.quantity ? 'Добавить ещё · ' + product.quantity : 'В корзину';
  const add = button(label, async () => {
    if (!user) {
      get('auth').elements.email.focus();
      throw new Error('Войди или зарегистрируйся выше.');
    }
    await api('shopping-cart', 'POST', {product_id: product.product_id});
    await render();
  });
  price.append(el('strong', money(product.price)), add);
  if (detail) {
    const info = el('div');
    info.append(el('h1', product.title), el('p', product.description),
      el('p', 'В корзине — ' + product.quantity), price);
    block.append(picture, info);
  } else {
    block.append(picture, link(product.title, '#product/' + product.product_id),
      el('p', product.description), price);
  }
  return block;
}

function catalog(products) {
  const top = el('div', '', 'bar');
  const filters = el('div', '', 'filters');
  const search = el('input');
  search.type = 'search';
  search.placeholder = 'Поиск по названию';
  search.setAttribute('aria-label', search.placeholder);
  const category = el('select');
  category.setAttribute('aria-label', 'Категория');
  category.append(new Option('Все товары', ''));
  for (const name of new Set(products.map(product => product.category))) {
    category.append(new Option(name, name));
  }
  filters.append(search, category);
  top.append(el('h1', 'Техника для съёмок'), filters);
  const grid = el('div', '', 'grid');
  view.append(top, grid);
  function filter() {
    grid.replaceChildren();
    for (const product of products) {
      if (category.value && category.value !== product.category) continue;
      if (!product.title.toLowerCase().includes(search.value.trim().toLowerCase())) continue;
      grid.append(card(product));
    }
    if (!grid.children.length) grid.append(el('p', 'Ничего не найдено. Измените условия поиска.'));
  }
  category.onchange = search.oninput = filter;
  filter();
}

function cart() {
  view.append(el('h1', 'Корзина'));
  if (!user) return view.append(el('p', 'Войди в аккаунт, чтобы увидеть свои товары.'));
  if (!basket.length) return view.append(el('p', 'Пока пусто.'), link('Перейти в каталог', '#catalog'));
  let total = 0;
  for (const item of basket) {
    const row = el('article', '', 'row');
    const cost = item.quantity * item.price;
    total += cost;
    async function setCount(quantity) {
      await api('shopping-cart', 'PATCH', {item_id: item.item_id, quantity});
      await render();
    }
    const minus = button('−', () => setCount(item.quantity - 1));
    const plus = button('+', () => setCount(item.quantity + 1));
    minus.setAttribute('aria-label', 'Уменьшить количество ' + item.title);
    plus.setAttribute('aria-label', 'Увеличить количество ' + item.title);
    minus.disabled = item.quantity === 1;
    plus.disabled = item.quantity === 99;
    row.append(el('strong', item.title), minus, el('span', item.quantity), plus,
      el('b', money(cost)), button('Удалить', async () => {
        await api('shopping-cart/' + item.item_id, 'DELETE');
        await render();
      }, 'light'));
    view.append(row);
  }
  const actions = el('div', '', 'actions');
  const checkout = button('Оформить заказ', () => {
    actions.replaceChildren(button('Подтвердить заказ', async () => {
      lastOrder = await api('orders', 'POST');
      location.hash = '#done';
    }), button('Отмена', () => actions.replaceChildren(checkout), 'light'));
  });
  actions.append(checkout);
  view.append(el('h2', 'Итого ' + money(total)), actions);
}

async function orders() {
  view.append(el('h1', 'История заказов'));
  if (!user) return view.append(el('p', 'Войди в аккаунт для просмотра заказов.'));
  const history = await api('orders');
  if (!history.length) return view.append(el('p', 'Заказов ещё нет.'));
  for (const order of history) {
    const block = el('article', '', 'order');
    block.append(el('h2', 'Заказ № ' + order.order_id), el('time', new Date(order.created_at).toLocaleString('ru-RU')));
    for (const item of order.items) {
      block.append(el('p', item.title + ' · ' + item.quantity + ' × ' + money(item.price)));
    }
    block.append(el('strong', 'Итого ' + money(order.total)));
    view.append(block);
  }
}

async function render() {
  user = await api('auth/me');
  basket = user ? await api('shopping-cart') : [];
  get('email').textContent = user?.email || '';
  get('orders').hidden = get('account').hidden = !user;
  get('auth').hidden = Boolean(user);
  get('basket').textContent = 'Корзина · ' + basket.reduce((n, item) => n + item.quantity, 0);
  view.replaceChildren();
  const hash = location.hash || '#catalog';
  for (const item of document.querySelectorAll('nav a')) {
    if (item.hash === hash) item.setAttribute('aria-current', 'page');
    else item.removeAttribute('aria-current');
  }
  if (hash === '#cart') return cart();
  if (hash === '#orders') return orders();
  if (hash === '#done' && user && lastOrder) {
    return view.append(el('h1', 'Заказ № ' + lastOrder.order_id + ' оформлен'),
      el('p', 'Сумма ' + money(lastOrder.total) + '. Корзина очищена.'), link('Посмотреть заказы', '#orders'));
  }
  if (/^#product\/\d+$/.test(hash)) {
    view.append(link('← В каталог', '#catalog'));
    const product = await api('product/' + hash.split('/')[1]);
    return view.append(card(product, true));
  }
  catalog(await api('product'));
}

get('auth').onsubmit = event => {
  event.preventDefault();
  run(async () => {
    const body = Object.fromEntries(new FormData(get('auth')));
    const action = event.submitter?.value || 'login';
    await api('auth/' + action, 'POST', body);
    get('auth').reset();
    await render();
  });
};
get('logout').onclick = () => run(async () => {
  await api('auth/logout', 'POST');
  lastOrder = null;
  location.hash = '#catalog';
  await render();
});
window.addEventListener('hashchange', () => run(render));
run(render);
