PRAGMA foreign_keys=ON;
BEGIN IMMEDIATE;
CREATE TABLE IF NOT EXISTS owners (
 id INTEGER PRIMARY KEY, category TEXT NOT NULL CHECK(category IN ('Физлицо','Юрлицо'))
);
CREATE TABLE IF NOT EXISTS clients (id INTEGER PRIMARY KEY);
CREATE TABLE IF NOT EXISTS properties (
 id INTEGER PRIMARY KEY, owner_id INTEGER NOT NULL REFERENCES owners(id),
 kind TEXT NOT NULL CHECK(kind IN ('Квартира','Дом','Офис')),
 district TEXT NOT NULL, area INTEGER NOT NULL CHECK(area BETWEEN 1 AND 10000)
);
CREATE TABLE IF NOT EXISTS contracts (
 id INTEGER PRIMARY KEY, property_id INTEGER NOT NULL REFERENCES properties(id),
 operation TEXT NOT NULL CHECK(operation IN ('Покупка','Продажа','Аренда')),
 signed TEXT NOT NULL, expires TEXT NOT NULL CHECK(expires>=signed),
 rate INTEGER NOT NULL CHECK(rate BETWEEN 1 AND 100),
 state TEXT NOT NULL DEFAULT 'Открыт' CHECK(state IN ('Открыт','Закрыт','Отменён'))
);
CREATE UNIQUE INDEX IF NOT EXISTS one_open ON contracts(property_id) WHERE state='Открыт';
CREATE TABLE IF NOT EXISTS visits (
 id INTEGER PRIMARY KEY, contract_id INTEGER NOT NULL REFERENCES contracts(id),
 client_id INTEGER NOT NULL REFERENCES clients(id), moment TEXT NOT NULL,
 UNIQUE(contract_id,moment), UNIQUE(client_id,moment)
);
CREATE TABLE IF NOT EXISTS inspections (
 id INTEGER PRIMARY KEY, property_id INTEGER NOT NULL REFERENCES properties(id),
 inspected TEXT NOT NULL, grade TEXT NOT NULL, valuation INTEGER NOT NULL CHECK(valuation>0),
 fee INTEGER NOT NULL CHECK(fee>=0)
);
CREATE TABLE IF NOT EXISTS deals (
 id INTEGER PRIMARY KEY, contract_id INTEGER NOT NULL UNIQUE REFERENCES contracts(id),
 client_id INTEGER NOT NULL REFERENCES clients(id),
 completed TEXT NOT NULL, amount INTEGER NOT NULL CHECK(amount>0),
 commission INTEGER NOT NULL CHECK(commission>=0 AND commission<=amount)
);
CREATE TABLE IF NOT EXISTS payments (
 id INTEGER PRIMARY KEY, paid TEXT NOT NULL, amount INTEGER NOT NULL CHECK(amount>0)
);
CREATE TABLE IF NOT EXISTS audit (
 id INTEGER PRIMARY KEY, action TEXT NOT NULL, record_id INTEGER NOT NULL,
 changed TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL);
COMMIT;
