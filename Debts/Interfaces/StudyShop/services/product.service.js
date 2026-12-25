const products = require('../models/product.model');
const {id, check} = require('../lib/response.lib');
const m = require('../lib/messages.lib');
exports.list = (userId = null) => products.select(userId);
exports.one = async (userId, productId, connection) => {
  const [item] = await products.select(userId ?? null, id(productId), connection);
  check(item, 404, m.missing);
  return item;
};
