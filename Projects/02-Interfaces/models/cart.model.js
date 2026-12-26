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

exports.history = async userId => {
  const [rows] = await pool.execute(`
    SELECT o.order_id, o.created_at, o.total, p.title, i.price, i.quantity
    FROM orders o
    JOIN order_items i ON i.order_id = o.order_id
    JOIN products p ON p.product_id = i.product_id
    WHERE o.user_id = ?
    ORDER BY o.order_id DESC, i.product_id`, [userId]);
  return rows;
};
