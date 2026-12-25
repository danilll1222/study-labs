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
  price INT NOT NULL CHECK (price > 0)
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
  total INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;
CREATE TABLE order_items (
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  price INT NOT NULL,
  PRIMARY KEY (order_id, product_id),
  FOREIGN KEY (order_id) REFERENCES orders(order_id),
  FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB;
-- Все цены в целых рублях
INSERT INTO products (title, description, price) VALUES
('Петличка', 'Проводной микрофон для интервью. Кабель 2 м и ветрозащита в комплекте.', 1990),
('Мини-свет', 'Карманный светодиодный прибор с регулировкой температуры от 3200 до 5600 К.', 3450),
('Штатив', 'Настольная опора для компактной камеры массой до 1 кг.', 1500);
