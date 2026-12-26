const {pool} = require('../lib/db.lib');
exports.select = async (userId, productId = null, connection = pool) => {
  const query = `SELECT p.*, c.item_id, COALESCE(c.quantity, 0) AS quantity
    FROM products p LEFT JOIN cart c ON c.product_id = p.product_id AND c.user_id = ?`;
  const [rows] = productId === null
    ? await connection.execute(query + ' ORDER BY p.product_id', [userId])
    : await connection.execute(query + ' WHERE p.product_id = ?', [userId, productId]);
  return rows;
};
