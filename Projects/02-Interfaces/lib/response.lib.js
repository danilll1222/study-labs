const messages = require('./messages.lib');
class ResObj {
  constructor(status, message, data) {
    this.ok = status < 400;
    this.message = message;
    this.data = data;
  }
}
function send(res, data = null, status = 200, message = messages.ok) {
  return res.status(status).json(new ResObj(status, message, data));
}
function check(condition, status = 400, message = messages.input) {
  if (!condition) throw Object.assign(new Error(message), {httpStatus: status});
}
function id(value) {
  check(typeof value === 'number' || typeof value === 'string');
  check(/^[1-9]\d{0,9}$/.test(String(value)) && Number(value) <= 2147483647);
  return Number(value);
}
module.exports = {send, check, id};
