const passport = require('passport');
const LocalStrategy = require('passport-local').Strategy;
const users = require('../services/user.service');
const {send} = require('../lib/response.lib');
const m = require('../lib/messages.lib');
passport.use(new LocalStrategy({usernameField: 'email'}, (email, password, done) => {
  users.login(email, password).then(user => done(null, user), done);
}));
passport.serializeUser((user, done) => done(null, user.user_id));
passport.deserializeUser((id, done) => {
  users.find(id).then(user => done(null, user || false), done);
});
function requireUser(req, res, next) {
  if (!req.isAuthenticated()) return send(res, null, 401, m.login);
  next();
}
module.exports = {passport, requireUser};
