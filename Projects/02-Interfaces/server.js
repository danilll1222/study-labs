const {pool} = require('./lib/db.lib');
const express = require('express');
const cors = require('cors');
const session = require('express-session');
const {port, prefix, origin, secure, secret, cookie} = require('./lib/web.lib');
const {passport} = require('./middleware/auth');
const {send} = require('./lib/response.lib');
const m = require('./lib/messages.lib');
const app = express();

app.disable('x-powered-by');
if (secure) app.set('trust proxy', 'loopback');
app.use((req, res, next) => {
  // Прокси отрезал внешний префикс. Он нужен express-session для проверки пути cookie.
  if (prefix) req.originalUrl = prefix + req.originalUrl;
  if (req.method !== 'GET' && req.headers.origin && req.headers.origin !== origin) {
    return send(res, null, 403, m.input);
  }
  res.set('X-Content-Type-Options', 'nosniff');
  res.set('Content-Security-Policy', "default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
  next();
});

app.use(cors({origin, credentials: true}));
app.use(express.static(__dirname + '/public'));
app.use((req, res, next) => {
  res.set('Cache-Control', 'no-store');
  next();
});
app.use(express.json({limit: '16kb'}));
app.use(session({
  name: 'frames.sid', secret,
  saveUninitialized: false, resave: false,
  cookie: {...cookie, maxAge: 3600000}
}));
app.use(passport.initialize());
app.use(passport.session());
app.use('/auth', require('./routers/auth.router'));
app.use('/product', require('./routers/product.router'));
app.use('/shopping-cart', require('./routers/cart.router'));
app.use('/orders', require('./routers/orders.router'));
app.use((req, res) => send(res, null, 404, m.missing));
app.use((err, req, res, next) => {
  if (err.httpStatus) return send(res, null, err.httpStatus, err.message);
  if (err.code === 'ER_DUP_ENTRY') return send(res, null, 409, m.conflict);
  if ([400, 413].includes(err.status)) return send(res, null, err.status, m.input);
  send(res, null, 500, m.error);
});
if (require.main === module) {
  pool.execute('SELECT product_id FROM products LIMIT 1')
    .then(() => app.listen(port, '127.0.0.1', () => console.info(origin + prefix + '/')))
    .catch(err => {
      console.error('Проверь MySQL, .env и schema.sql.', err.code);
      process.exitCode = 1;
      return pool.end();
    });
}
module.exports = app;
