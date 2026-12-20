CREATE DATABASE IF NOT EXISTS db_digosiju CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_digosiju;

CREATE TABLE users (id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,email VARCHAR(120) UNIQUE NOT NULL,password VARCHAR(255) NOT NULL,role ENUM('admin','customer') DEFAULT 'customer',phone VARCHAR(30),address TEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE categories (id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(80) NOT NULL,image VARCHAR(255));
CREATE TABLE products (id INT AUTO_INCREMENT PRIMARY KEY,category_id INT NULL,name VARCHAR(120) NOT NULL,description TEXT,price DECIMAL(12,2) NOT NULL,stock INT DEFAULT 0,min_stock INT DEFAULT 5,image VARCHAR(255),active TINYINT(1) DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE SET NULL);
CREATE TABLE orders (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,total DECIMAL(12,2) NOT NULL,status ENUM('pending','confirmed','processing','ready','shipped','completed','cancelled') DEFAULT 'pending',payment_method VARCHAR(50),payment_status ENUM('unpaid','paid') DEFAULT 'unpaid',delivery_method VARCHAR(50),delivery_cost DECIMAL(12,2) DEFAULT 0,address TEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  note TEXT NULL,discount DECIMAL(12,2) DEFAULT 0,voucher_code VARCHAR(30) NULL,
  dest_lat DECIMAL(10,7) NULL,dest_lng DECIMAL(10,7) NULL,
  payment_proof VARCHAR(255) NULL,payment_proof_at DATETIME NULL,paid_at DATETIME NULL,
  courier_name VARCHAR(80) NULL,courier_phone VARCHAR(30) NULL,courier_token VARCHAR(64) NULL,
  courier_lat DECIMAL(10,7) NULL,courier_lng DECIMAL(10,7) NULL,courier_updated_at DATETIME NULL,
  FOREIGN KEY(user_id) REFERENCES users(id));
CREATE TABLE order_items (id INT AUTO_INCREMENT PRIMARY KEY,order_id INT NOT NULL,product_id INT NOT NULL,qty INT NOT NULL,price DECIMAL(12,2) NOT NULL,subtotal DECIMAL(12,2) NOT NULL,FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,FOREIGN KEY(product_id) REFERENCES products(id));
CREATE TABLE stock_logs (id INT AUTO_INCREMENT PRIMARY KEY,product_id INT NOT NULL,type ENUM('in','out','adjustment') NOT NULL,qty INT NOT NULL,note VARCHAR(255),created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE);
CREATE TABLE expenses (id INT AUTO_INCREMENT PRIMARY KEY,title VARCHAR(150) NOT NULL,amount DECIMAL(12,2) NOT NULL,note TEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE payments (id INT AUTO_INCREMENT PRIMARY KEY,order_id INT NOT NULL,method VARCHAR(50),amount DECIMAL(12,2),status ENUM('pending','paid','failed') DEFAULT 'pending',paid_at DATETIME NULL,FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE);
CREATE TABLE contacts (id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100),email VARCHAR(120),message TEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE testimonials (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NULL,rating TINYINT,message TEXT,active TINYINT(1) DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL);

CREATE TABLE order_status_logs (id INT AUTO_INCREMENT PRIMARY KEY,order_id INT NOT NULL,status VARCHAR(30) NOT NULL,note VARCHAR(255),created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE);
CREATE TABLE vouchers (id INT AUTO_INCREMENT PRIMARY KEY,code VARCHAR(30) UNIQUE NOT NULL,type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',value DECIMAL(12,2) NOT NULL,min_order DECIMAL(12,2) DEFAULT 0,max_discount DECIMAL(12,2) NULL,expires_at DATETIME NULL,active TINYINT(1) DEFAULT 1);

INSERT INTO users(name,email,password,role) VALUES ('Administrator','admin@digosiju.test', '$2y$10$N08zul9zMCZrqKbnRt8cKOH2stBAqKrA9KiWImCKCV0IBVfAnIHkq', 'admin');
INSERT INTO categories(name) VALUES ('Dimsum'),('Promo');
INSERT INTO products(category_id,name,description,price,stock,min_stock,image) VALUES (1,'Dimsum Goreng Isi Keju','Dimsum goreng dengan isian keju, cocok untuk camilan.',3500,26,5,'dimsum-keju.jpeg');
INSERT INTO vouchers(code,type,value,min_order,max_discount) VALUES ('DIGO10','percent',10,20000,15000),('HEMAT5K','fixed',5000,30000,NULL);
