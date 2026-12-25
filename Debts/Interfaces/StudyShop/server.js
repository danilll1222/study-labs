const {pool} = require('./lib/db.lib');
const express = require('express');
const cors = require('cors');
const session = require('express-session');
const {randomBytes} = require('node:crypto');
const {passport, requireUser} = require('./middleware/auth');
const {send} = require('./lib/response.lib');
const m = require('./lib/messages.lib');
const app = express();
const port = Number(process.env.PORT || 3040);
const origin = 'http://127.0.0.1:' + port;

app.use(cors({origin, credentials: true}));
app.use(express.static(__dirname + '/public'));
app.use(express.json({limit: '16kb'}));
app.use(session({
  name: 'frames.sid', secret: randomBytes(32).toString('hex'),
  saveUninitialized: false, resave: false,
  cookie: {httpOnly: true, sameSite: 'lax', maxAge: 3600000}
}));
app.use(passport.initialize());
app.use(passport.session());
app.use('/auth', require('./routers/auth.router'));
app.use('/product', require('./routers/product.router'));
app.use('/shopping-cart', require('./routers/cart.router'));
app.post('/orders', requireUser, require('./controllers/cart.controller').order);
app.use((req, res) => send(res, null, 404, m.missing));
app.use((err, req, res, next) => {
  if (err.httpStatus) return send(res, null, err.httpStatus, err.message);
  if (err.code === 'ER_DUP_ENTRY') return send(res, null, 409, m.conflict);
  if ([400, 413].includes(err.status)) return send(res, null, err.status, m.input);
  send(res, null, 500, m.error);
});
if (require.main === module) {
  pool.execute('SELECT product_id FROM products LIMIT 1')
    .then(() => app.listen(port, '127.0.0.1', () => console.info(origin)))
    .catch(err => {
      console.error('Проверь MySQL, .env и schema.sql.', err.code);
      process.exitCode = 1;
      return pool.end();
    });
}
module.exports = app;
