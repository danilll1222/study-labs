-- MySQL 8. Для отдельной учебной базы, без удаления старых таблиц.
CREATE DATABASE IF NOT EXISTS frames_study CHARACTER SET utf8mb4;
USE frames_study;
CREATE TABLE users (
  user_id INT PRIMARY KEY AUTO_INCREMENT,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(100) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE products (
  product_id INT PRIMARY KEY AUTO_INCREMENT,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(400) NOT NULL,
  price INT NOT NULL CHECK (price > 0),
  category VARCHAR(24) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE cart (
  item_id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL CHECK (quantity BETWEEN 1 AND 99),
  UNIQUE (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(user_id),
  FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB;
CREATE TABLE orders (
  order_id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT NOT NULL,
  total BIGINT NOT NULL CHECK (total > 0),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;
CREATE TABLE order_items (
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL CHECK (quantity BETWEEN 1 AND 99),
  price INT NOT NULL CHECK (price > 0),
  PRIMARY KEY (order_id, product_id),
  FOREIGN KEY (order_id) REFERENCES orders(order_id),
  FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB;
-- Все цены в целых рублях
INSERT INTO products (title, description, price, category) VALUES
('Петличка Mono', 'Проводной микрофон для интервью. Кабель 2 м и ветрозащита в комплекте.', 1990, 'Звук'),
('Мини-свет 60', 'Карманный LED-свет для лица и предметов. Температура от 3200 до 5600 К.', 3450, 'Свет'),
('Штатив Mini', 'Настольная опора для компактной камеры массой до 1 кг. Высота 24 см.', 1500, 'Опоры'),
('Микрофон Axis', 'Узконаправленный микрофон для записи речи на улице. Выход 3,5 мм.', 5100, 'Звук'),
('Панель 120', 'Мягкий свет для портретов. В комплекте рассеиватель и сетевой адаптер.', 6790, 'Свет'),
('Штатив Travel', 'Алюминиевый штатив до 150 см с поворотной головкой. Нагрузка до 3 кг.', 4700, 'Опоры');
