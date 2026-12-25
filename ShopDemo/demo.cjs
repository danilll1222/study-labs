"use strict";

const fs = require("node:fs");
const path = require("node:path");
const assert = require("node:assert/strict");
const { DatabaseSync } = require("node:sqlite");
const { execFile } = require("node:child_process");

const mode = process.argv[2] || "--open";
if (!["--open", "--test", "--check", "--local"].includes(mode)) {
  console.error("Допустимы --open, --test, --check или --local.");
  process.exit(1);
}

const candidates = [
  path.resolve(__dirname, "../Debts/Interfaces/StudyShop"),
  path.resolve(__dirname, "../../College_26/Debts/Interfaces/StudyShop")
];
const project = candidates.find(folder => fs.existsSync(path.join(folder, "server.js")));
if (!project) {
  console.error("Папка Debts/Interfaces/StudyShop не найдена. Распакуй комплект целиком.");
  process.exit(1);
}

for (const name of ["express", "express-session", "cors", "passport", "passport-local", "bcryptjs"]) {
  try {
    require.resolve(name, { paths: [project] });
  } catch {
    console.error("Нет локального пакета " + name + ". Открой ShopDemo/index.html.");
    process.exit(1);
  }
}

// Создаём пять таблиц и тестовые товары из учебной схемы, не меняя исходный файл.
const sqlite = new DatabaseSync(":memory:");
const sql = fs.readFileSync(path.join(project, "schema.sql"), "utf8")
  .replace(/^(?:CREATE DATABASE|USE )[^;]+;/gm, "")
  .replace(/INT PRIMARY KEY AUTO_INCREMENT/g, "INTEGER PRIMARY KEY AUTOINCREMENT")
  .replace(/VARCHAR\(\d+\)/g, "TEXT")
  .replace(/ ENGINE=InnoDB;/g, ";");
sqlite.exec("PRAGMA foreign_keys=ON;\n" + sql);

// Адаптер возвращает такую же форму ответа, какую ожидают модели StudyShop.
const connection = {
  async execute(query, args = []) {
    const statement = sqlite.prepare(query);
    if (/^\s*SELECT/i.test(query)) return [statement.all(...args)];
    try {
      const row = statement.run(...args);
      return [{ insertId: row.lastInsertRowid, affectedRows: row.changes }];
    } catch (error) {
      if (error.errcode === 2067 || error.errcode === 1555) error.code = "ER_DUP_ENTRY";
      throw error;
    }
  }
};

// Одна база в памяти обслуживает по очереди отдельные запросы и целые транзакции.
let next = Promise.resolve();
function enqueue(job) {
  const operation = next.then(job);
  next = operation.catch(() => {});
  return operation;
}
const pool = {
  execute: (query, args) => enqueue(() => connection.execute(query, args)),
  end: () => enqueue(() => sqlite.close())
};
function transaction(userId, action) {
  return enqueue(async () => {
    sqlite.exec("BEGIN IMMEDIATE");
    try {
      const result = await action(connection);
      sqlite.exec("COMMIT");
      return result;
    } catch (error) {
      sqlite.exec("ROLLBACK");
      throw error;
    }
  });
}

// В этом процессе заменяется только модуль подключения к БД. Файлы проекта остаются прежними.
const dbFile = require.resolve(path.join(project, "lib/db.lib.js"));
require.cache[dbFile] = { id: dbFile, filename: dbFile, loaded: true, exports: { pool, transaction } };

if (mode === "--test") {
  require(path.join(project, "tests/api.test.js"));
} else {
  const app = require(path.join(project, "server.js"));
  const server = app.listen(0, "127.0.0.1", async () => {
    const url = "http://127.0.0.1:" + server.address().port + "/";
    if (mode === "--check") {
      try {
        const page = await fetch(url);
        assert.equal(page.status, 200);
        assert.match(await page.text(), /ДУБЛЬ/);
        for (const asset of ["style.css", "script.js"]) {
          const response = await fetch(url + asset);
          assert.equal(response.status, 200);
          assert.ok((await response.text()).length > 100);
        }
        const data = await (await fetch(url + "product")).json();
        assert.equal(data.data.length, 3);
        assert.equal(data.data[0].price, 1990);
        console.log("Проверены главная страница, CSS, JS и каталог из трёх товаров.");
      } catch (error) {
        console.error(error);
        process.exitCode = 1;
      } finally {
        server.close();
        await pool.end();
      }
      return;
    }
    console.log("\nУчебный магазин запущен. База SQLite работает только в памяти.");
    console.log("Открой в браузере " + url);
    console.log("Для остановки нажми Control + C в этом окне. Данные исчезнут.\n");
    if (mode === "--open" && process.platform === "darwin") {
      execFile("/usr/bin/open", [url], error => {
        if (error) console.log("Открой адрес вручную.");
      });
    }
  });
}
