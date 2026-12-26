const test = require('node:test');
const assert = require('node:assert/strict');
const {randomUUID} = require('node:crypto');
const app = require('../server');
const {pool} = require('../lib/db.lib');

test('Покупка и изоляция корзин на отдельной учебной базе', async t => {
  const server = app.listen(0, '127.0.0.1');
  await new Promise(resolve => server.once('listening', resolve));
  t.after(async () => {
    server.close();
    await pool.end();
  });
  function client() {
    let cookie = '';
    return async (method, path, status, body) => {
      const response = await fetch('http://127.0.0.1:' + server.address().port + path, {
        method, headers: {'Content-Type': 'application/json', cookie},
        body: JSON.stringify(body)
      });
      const result = await response.json();
      assert.equal(response.status, status, method + ' ' + path + ' → ' + result.message);
      const set = response.headers.get('set-cookie');
      if (set) cookie = set.split(';')[0];
      return result.data;
    };
  }
  const buyer = client();
  const other = client();
  const user = {email: randomUUID() + '@example.test', password: randomUUID()};
  const cart = '/shopping-cart';
  for (const method of ['GET', 'POST', 'PATCH', 'DELETE']) {
    await buyer(method, cart + (method === 'DELETE' ? '/1' : ''), 401);
  }
  await buyer('POST', '/orders', 401);
  await buyer('GET', '/orders', 401);
  await buyer('POST', '/auth/registration', 400, {email: user.email, password: 'short'});
  const [product] = await buyer('GET', '/product', 200);
  const key = {product_id: product.product_id};
  await buyer('GET', '/product/0', 400);
  const account = await buyer('POST', '/auth/registration', 201, user);
  assert.equal(account.email, user.email);
  assert.equal(account.password_hash, undefined);
  await other('POST', '/auth/registration', 409, user);
  await other('POST', '/auth/registration', 201, {...user, email:'other-' + user.email});
  await buyer('POST', cart, 400, {...key, quantity: 0});
  await buyer('POST', cart, 400, {product_id: [key.product_id]});
  await buyer('POST', cart, 400, {...key, quantity: 100});
  await buyer('GET', '/product/2147483647', 404);
  const [row] = await buyer('POST', cart, 201, key);
  const item = {item_id: row.item_id, quantity: 3};
  await buyer('POST', cart, 201, key);
  assert.equal((await buyer('GET', '/product/' + key.product_id, 200)).quantity, 2);
  assert.deepEqual(await other('GET', cart, 200), []);
  await other('PATCH', cart, 404, item);
  await other('DELETE', cart + '/' + item.item_id, 404);
  await buyer('PATCH', cart, 400, {...item, quantity: 3.5});
  await buyer('PATCH', cart, 200, item);
  await buyer('POST', '/auth/logout', 200);
  await buyer('GET', cart, 401);
  await buyer('POST', '/auth/login', 401, {...user, password:'wrong'});
  await buyer('POST', '/auth/login', 200, user);
  assert.equal((await buyer('GET', cart, 200))[0].quantity, 3);
  await buyer('DELETE', cart + '/' + item.item_id, 200);
  await buyer('POST', '/orders', 409);
  await buyer('POST', cart, 201, {...key, quantity: 2});
  const order = await buyer('POST', '/orders', 201);
  assert.equal(order.total, product.price * 2);
  const [placed] = await buyer('GET', '/orders', 200);
  assert.equal(placed.order_id, order.order_id);
  assert.equal(placed.items[0].quantity, 2);
  assert.deepEqual(await other('GET', '/orders', 200), []);
  await Promise.all([buyer('POST', cart, 201, key), buyer('POST', cart, 201, key)]);
  const [combined] = await buyer('GET', cart, 200);
  assert.equal(combined.quantity, 2);
  await buyer('POST', cart, 400, {...key, quantity: 98});
  await buyer('DELETE', cart + '/' + combined.item_id, 200);
  assert.deepEqual(await buyer('GET', cart, 200), []);
});
