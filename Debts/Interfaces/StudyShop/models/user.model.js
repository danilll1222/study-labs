const {pool} = require('../lib/db.lib');
exports.byEmail = async email => {
  const [rows] = await pool.execute('SELECT * FROM users WHERE email = ?', [email]);
  return rows[0];
};
exports.publicUser = async userId => {
  const [rows] = await pool.execute('SELECT user_id, email FROM users WHERE user_id = ?', [userId]);
  return rows[0];
};
exports.insert = async (email, hash) => {
  const [result] = await pool.execute('INSERT INTO users (email, password_hash) VALUES (?, ?)', [email, hash]);
  return {user_id: result.insertId, email};
};
