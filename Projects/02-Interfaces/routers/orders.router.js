const router = require('express').Router();
const cart = require('../controllers/cart.controller');
const {requireUser} = require('../middleware/auth');
router.use(requireUser);
router.get('/', cart.history);
router.post('/', cart.order);
module.exports = router;
