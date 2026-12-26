const router = require('express').Router();
const cart = require('../controllers/cart.controller');
const {requireUser} = require('../middleware/auth');
router.use(requireUser);
router.get('/', cart.list);
router.post('/', cart.add);
router.patch('/', cart.edit);
router.delete('/:id', cart.remove);
module.exports = router;
