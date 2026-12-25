const {pool} = require('../lib/db.lib');
exports.list = async (userId, db = pool) => {
  const [rows] = await db.execute(`SELECT c.item_id, c.quantity, p.product_id, p.title, p.price
    FROM cart c JOIN products p ON c.product_id = p.product_id
    WHERE c.user_id = ? ORDER BY c.item_id`, [userId]);
  return rows;
};
exports.insert = (db, userId, productId, quantity) =>
  db.execute('INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)', [userId, productId, quantity]);
exports.update = (db, userId, itemId, quantity) =>
  db.execute('UPDATE cart SET quantity = ? WHERE user_id = ? AND item_id = ?', [quantity, userId, itemId]);
exports.remove = (db, userId, itemId) =>
  db.execute('DELETE FROM cart WHERE user_id = ? AND item_id = ?', [userId, itemId]);
exports.order = async (db, userId, total, rows) => {
  const [result] = await db.execute('INSERT INTO orders (user_id, total) VALUES (?, ?)', [userId, total]);
  for (const row of rows) {
    await db.execute('INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)',
      [result.insertId, row.product_id, row.quantity, row.price]);
  }
  await db.execute('DELETE FROM cart WHERE user_id = ?', [userId]);
  return {order_id: result.insertId, total};
};
