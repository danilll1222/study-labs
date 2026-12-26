const {cookie} = require('../lib/web.lib');
const users = require('../services/user.service');
const {passport} = require('../middleware/auth');
const {send} = require('../lib/response.lib');
const m = require('../lib/messages.lib');
exports.register = async (req, res, next) => {
  const user = await users.register(req.body || {});
  req.logIn(user, err => err ? next(err) : send(res, user, 201, m.registered));
};
exports.login = (req, res, next) => {
  passport.authenticate('local', (err, user) => {
    if (err) return next(err);
    if (!user) return send(res, null, 401, m.credentials);
    req.logIn(user, error => error ? next(error) : send(res, user));
  })(req, res, next);
};
exports.me = (req, res) => send(res, req.user || null);
exports.logout = (req, res, next) => {
  req.session.destroy(err => err ? next(err) : send(res.clearCookie('frames.sid', cookie)));
};
