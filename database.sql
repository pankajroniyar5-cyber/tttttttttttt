-- EVEREST SELECT E-COMMERCE DATABASE
-- Created for XAMPP MySQL

CREATE DATABASE IF NOT EXISTS everest_ecommerce;
USE everest_ecommerce;

-- Admins table
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin (user: admin, pass: A11)
INSERT INTO admins (username, password) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255),
    stock_quantity INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Customers table
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    address TEXT,
    password VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    total_amount DECIMAL(10,2) NOT NULL,
    shipping_charge DECIMAL(10,2) DEFAULT 0,
    final_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cod', 'qr') NOT NULL,
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    order_status ENUM('pending', 'paid', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    shipping_address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
);

-- Order items table
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Payments table
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    payment_method ENUM('cod', 'qr') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_receipt VARCHAR(255),
    transaction_id VARCHAR(100),
    status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Site settings table
CREATE TABLE site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Cart table (for guest users)
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(255) NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_session_product (session_id, product_id)
);

-- Insert default site settings
INSERT INTO site_settings (setting_key, setting_value) VALUES 
('site_name', 'EVEREST SELECT'),
('shipping_charge', '50'),
('cod_enabled', '1'),
('qr_enabled', '1'),
('qr_image', ''),
('contact_email', 'info@everestselect.com'),
('contact_phone', '+977-98XXXXXXXX');

-- Insert sample categories
INSERT INTO categories (name, description, status) VALUES 
('Electronics', 'Latest electronic gadgets and devices', 'active'),
('Clothing', 'Fashion and apparel for all ages', 'active'),
('Home & Kitchen', 'Home essentials and kitchen appliances', 'active'),
('Sports', 'Sports equipment and accessories', 'active'),
('Books', 'Educational and entertainment books', 'active');

-- Insert sample products
INSERT INTO products (category_id, name, description, price, stock_quantity, status) VALUES 
(1, 'Smartphone Pro Max', 'Latest smartphone with advanced features, 5G connectivity, and premium camera system', 45000.00, 50, 'active'),
(1, 'Laptop Ultra Book', 'High-performance laptop for professionals and students', 85000.00, 30, 'active'),
(2, 'Premium T-Shirt', 'Comfortable cotton t-shirt with modern design', 1200.00, 100, 'active'),
(2, 'Designer Jeans', 'Stylish denim jeans with perfect fit', 2500.00, 75, 'active'),
(3, 'Coffee Maker Deluxe', 'Automatic coffee maker with multiple brewing options', 12000.00, 25, 'active'),
(3, 'Air Fryer Pro', 'Healthy cooking with advanced air frying technology', 8000.00, 40, 'active'),
(4, 'Yoga Mat Premium', 'Non-slip exercise mat for yoga and fitness', 1500.00, 60, 'active'),
(4, 'Dumbbells Set', 'Adjustable dumbbell set for home workouts', 3500.00, 20, 'active'),
(5, 'JavaScript Guide', 'Complete guide to modern JavaScript programming', 800.00, 200, 'active'),
(5, 'Digital Marketing', 'Learn digital marketing strategies and techniques', 1200.00, 150, 'active');

-- Create indexes for better performance
CREATE INDEX idx_orders_customer ON orders(customer_id);
CREATE INDEX idx_orders_status ON orders(order_status);
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_status ON products(status);
CREATE INDEX idx_order_items_order ON order_items(order_id);
CREATE INDEX idx_cart_session ON cart(session_id);
