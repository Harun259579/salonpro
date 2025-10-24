-- init.sql (MySQL 8+)
CREATE DATABASE IF NOT EXISTS salonpro_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE salonpro_db;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE services (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL DEFAULT 0
);

CREATE TABLE appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  service_id INT NOT NULL,
  date DATE NOT NULL,
  time TIME NOT NULL,
  status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (service_id) REFERENCES services(id)
);

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE
);

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  category_id INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE coupons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  min_order DECIMAL(10,2) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  expires_at DATE NULL
);

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  discount DECIMAL(10,2) NOT NULL DEFAULT 0,
  method ENUM('cod','pickup') NOT NULL DEFAULT 'cod',
  status ENUM('placed','processing','shipped','completed','cancelled') DEFAULT 'placed',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Seed data
INSERT INTO users(name,email,password_hash,role) VALUES
('Admin','admin@salonpro.local', '$2b$12$b0Eem8iPiIcPMID9M.21TeUoKiAAOFDIIbDOFUBBGontrF1N8g0w.', 'admin');

INSERT INTO categories(name) VALUES ('Skincare'),('Hair Care'),('Makeup'),('Fragrance'),('Tools');

INSERT INTO services(name,description,price) VALUES
('Basic Facial','Cleansing, exfoliation, and hydration', 39.00),
('Haircut & Style','Cut, wash & blow-dry', 29.00),
('Manicure','Classic manicure with polish', 19.00),
('Pedicure','Relaxing pedicure', 25.00),
('Makeup Session','Occasion makeup', 49.00);

INSERT INTO products(name,category_id,price) VALUES
('Hydrating Cleanser',1,12.99),
('Vitamin C Serum',1,18.50),
('Nourishing Shampoo',2,9.99),
('Volumizing Conditioner',2,10.99),
('Matte Lipstick',3,14.99),
('Liquid Foundation',3,16.99),
('Citrus Eau de Toilette',4,24.99),
('Facial Roller',5,11.99);

INSERT INTO coupons(code,type,amount,min_order,active,expires_at) VALUES
('WELCOME10','percent',10,20,1,NULL),
('SAVE5','fixed',5,25,1,DATE_ADD(CURDATE(), INTERVAL 90 DAY));
