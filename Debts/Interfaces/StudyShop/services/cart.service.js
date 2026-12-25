const cart = require('../models/cart.model');
const products = require('./product.service');
const {transaction} = require('../lib/db.lib');
const {check, id} = require('../lib/response.lib');
const m = require('../lib/messages.lib');
function validate(quantity) {
  check(Number.isInteger(quantity) && quantity > 0 && quantity <= 99, 400, m.quantity);
}
exports.list = user => cart.list(user);
exports.add = (user, {product_id, quantity = 1}) => transaction(user, async db => {
  validate(quantity);
  const product = await products.one(user, product_id, db);
  const count = quantity + product.quantity;
  validate(count);
  if (product.item_id) await cart.update(db, user, product.item_id, count);
  else await cart.insert(db, user, product.product_id, count);
  return cart.list(user, db);
});
exports.change = (user, itemId, quantity, remove = false) => transaction(user, async db => {
  const item = id(itemId);
  const rows = await cart.list(user, db);
  check(rows.some(row => row.item_id === item), 404, m.missing);
  if (remove) await cart.remove(db, user, item);
  else {
    validate(quantity);
    await cart.update(db, user, item, quantity);
  }
  return cart.list(user, db);
});
exports.checkout = user => transaction(user, async db => {
  const rows = await cart.list(user, db);
  check(rows.length, 409, m.empty);
  const total = rows.reduce((sum, row) => sum + row.quantity * row.price, 0);
  return cart.order(db, user, total, rows);
});
