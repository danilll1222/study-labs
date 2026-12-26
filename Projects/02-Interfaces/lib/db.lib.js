const fs = require('node:fs');
const mysql = require('mysql2/promise');
if (fs.existsSync('.env')) process.loadEnvFile('.env');
const env = process.env;
const pool = mysql.createPool({
  socketPath: env.DB_SOCKET || undefined,
  serverPublicKey: env.DB_SERVER_PUBLIC_KEY ? fs.readFileSync(env.DB_SERVER_PUBLIC_KEY) : undefined,
  host: env.DB_HOST || '127.0.0.1', port: Number(env.DB_PORT || 3306),
  user: env.DB_USER || 'frames_app', password: env.DB_PASSWORD || '',
  database: env.DB_NAME || 'frames_study', connectionLimit: 5
});

// Блокируем строку владельца, чтобы две операции с его корзиной не прошли одновременно.
async function transaction(userId, action) {
  const connection = await pool.getConnection();
  try {
    await connection.beginTransaction();
    await connection.execute('SELECT user_id FROM users WHERE user_id = ? FOR UPDATE', [userId]);
    const result = await action(connection);
    await connection.commit();
    return result;
  } catch (error) {
    await connection.rollback();
    throw error;
  } finally {
    connection.release();
  }
}
module.exports = {pool, transaction};
