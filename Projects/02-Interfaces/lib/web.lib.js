const {randomBytes} = require('node:crypto');

const port = Number(process.env.PORT || 3040);
const prefix = (process.env.FRAMES_PREFIX || '').replace(/\/+$/, '');
if (prefix && !/^\/[A-Za-z0-9_-]+$/.test(prefix)) {
  throw new Error('В FRAMES_PREFIX укажи один каталог, например /frames.');
}
const secure = process.env.FRAMES_HTTPS === '1';
const origin = new URL(process.env.FRAMES_ORIGIN || 'http://127.0.0.1:' + port).origin;
if (secure && !origin.startsWith('https://')) {
  throw new Error('При FRAMES_HTTPS=1 нужен FRAMES_ORIGIN с HTTPS.');
}
const secret = process.env.SESSION_SECRET || randomBytes(32).toString('hex');
if (secret.length < 32) throw new Error('SESSION_SECRET должен содержать не менее 32 символов.');

const cookie = {path: prefix || '/', httpOnly: true, secure, sameSite: 'lax'};
module.exports = {port, prefix, origin, secure, secret, cookie};
