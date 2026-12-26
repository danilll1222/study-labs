const router = require('express').Router();
const auth = require('../controllers/auth.controller');
router.post('/registration', auth.register);
router.post('/login', auth.login);
router.get('/me', auth.me);
router.post('/logout', auth.logout);
module.exports = router;
