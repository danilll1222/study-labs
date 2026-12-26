const bcrypt = require('bcryptjs');
const users = require('../models/user.model');
const {check} = require('../lib/response.lib');
const m = require('../lib/messages.lib');
exports.find = users.publicUser;
exports.register = async ({email, password}) => {
  check(typeof email === 'string' && email.trim().length <= 190 &&
    /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim()) &&
    typeof password === 'string' && password.length >= 8 && Buffer.byteLength(password) <= 72, 400, m.email);
  return users.insert(email.trim().toLowerCase(), await bcrypt.hash(password, 10));
};
exports.login = async (email, password) => {
  if (typeof email !== 'string' || typeof password !== 'string' || Buffer.byteLength(password) > 72) return false;
  const row = await users.byEmail(email.trim().toLowerCase());
  if (!row || !(await bcrypt.compare(password, row.password_hash))) return false;
  return {user_id: row.user_id, email: row.email};
};
