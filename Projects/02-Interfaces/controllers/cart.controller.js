const cart = require('../services/cart.service');
const {send} = require('../lib/response.lib');
const m = require('../lib/messages.lib');
exports.list = async (req, res) => send(res, await cart.list(req.user.user_id));
exports.add = async (req, res) => send(res, await cart.add(req.user.user_id, req.body || {}), 201);
exports.edit = async (req, res) =>
  send(res, await cart.change(req.user.user_id, req.body?.item_id, req.body?.quantity));
exports.remove = async (req, res) =>
  send(res, await cart.change(req.user.user_id, req.params.id, null, true));
exports.order = async (req, res) => send(res, await cart.checkout(req.user.user_id), 201, m.order);
exports.history = async (req, res) => send(res, await cart.history(req.user.user_id));
