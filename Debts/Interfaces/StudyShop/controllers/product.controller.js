const products = require('../services/product.service');
const {send} = require('../lib/response.lib');
exports.list = async (req, res) => send(res, await products.list(req.user?.user_id));
exports.one = async (req, res) => send(res, await products.one(req.user?.user_id, req.params.id));
