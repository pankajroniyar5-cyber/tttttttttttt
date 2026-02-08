<?php
require_once 'config/database.php';

$product_id = intval($_GET['id'] ?? 0);

if ($product_id <= 0) {
    header('Location: products.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Get product details
$stmt = $conn->prepare("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ? AND p.status = 'active'
");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    header('Location: products.php');
    exit();
}

// Get related products from same category
$related_products = [];
$stmt = $conn->prepare("
    SELECT * FROM products 
    WHERE category_id = ? AND id != ? AND status = 'active' 
    ORDER BY RAND() LIMIT 4
");
$stmt->bind_param("ii", $product['category_id'], $product_id);
$stmt->execute();
$result = $stmt->get_result();
$related_products = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - <?php echo get_site_setting('site_name', 'EVEREST SELECT'); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f8f9fa;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header Styles */
        header {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-top {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 0;
        }
        
        .header-top-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
        }
        
        .header-main {
            padding: 20px 0;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
            text-decoration: none;
        }
        
        .header-actions {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .header-action {
            text-decoration: none;
            color: #333;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 8px;
            transition: background 0.3s;
        }
        
        .header-action:hover {
            background: #f8f9fa;
        }
        
        nav {
            background: #f8f9fa;
            border-top: 1px solid #e1e5e9;
        }
        
        .nav-menu {
            display: flex;
            list-style: none;
            gap: 0;
        }
        
        .nav-menu a {
            display: block;
            padding: 15px 20px;
            color: #333;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.3s;
        }
        
        .nav-menu a:hover {
            background: #e9ecef;
            color: #667eea;
        }
        
        /* Page Header */
        .page-header {
            background: white;
            padding: 30px 0;
            border-bottom: 1px solid #e1e5e9;
            margin-bottom: 30px;
        }
        
        .breadcrumb {
            color: #666;
            font-size: 14px;
        }
        
        .breadcrumb a {
            color: #667eea;
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        /* Product Details */
        .product-details {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 40px;
            margin-bottom: 40px;
        }
        
        .product-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .product-image-section {
            position: relative;
        }
        
        .main-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 10px;
            background: #f0f0f0;
        }
        
        .product-info {
            display: flex;
            flex-direction: column;
        }
        
        .product-category {
            color: #667eea;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        
        .product-title {
            font-size: 32px;
            color: #333;
            margin-bottom: 20px;
            line-height: 1.2;
        }
        
        .product-price {
            font-size: 36px;
            font-weight: bold;
            color: #28a745;
            margin-bottom: 20px;
        }
        
        .stock-status {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .in-stock {
            background: #d4edda;
            color: #155724;
        }
        
        .out-of-stock {
            background: #f8d7da;
            color: #721c24;
        }
        
        .product-description {
            color: #666;
            line-height: 1.8;
            margin-bottom: 30px;
        }
        
        .add-to-cart-section {
            display: flex;
            gap: 15px;
            align-items: center;
            margin-top: auto;
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            overflow: hidden;
        }
        
        .quantity-btn {
            width: 40px;
            height: 40px;
            border: none;
            background: #f8f9fa;
            cursor: pointer;
            font-size: 18px;
            transition: background 0.3s;
        }
        
        .quantity-btn:hover {
            background: #e9ecef;
        }
        
        .quantity-input {
            width: 60px;
            height: 40px;
            border: none;
            text-align: center;
            font-size: 16px;
        }
        
        .add-to-cart-btn {
            flex: 1;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .add-to-cart-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }
        
        .add-to-cart-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }
        
        /* Product Tabs */
        .product-tabs {
            margin-top: 40px;
        }
        
        .tab-nav {
            display: flex;
            border-bottom: 2px solid #f0f0f0;
            margin-bottom: 20px;
        }
        
        .tab-btn {
            padding: 12px 24px;
            background: none;
            border: none;
            color: #666;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
        }
        
        .tab-btn.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .tab-content {
            padding: 20px 0;
        }
        
        .tab-pane {
            display: none;
        }
        
        .tab-pane.active {
            display: block;
        }
        
        /* Related Products */
        .related-products {
            margin-bottom: 40px;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 28px;
            color: #333;
            margin-bottom: 10px;
        }
        
        .section-subtitle {
            color: #666;
            font-size: 16px;
        }
        
        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }
        
        .related-card {
            background: white;
            border: 1px solid #e1e5e9;
            border-radius: 10px;
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }
        
        .related-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .related-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            background: #f0f0f0;
        }
        
        .related-info {
            padding: 15px;
        }
        
        .related-name {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .related-price {
            font-size: 18px;
            font-weight: bold;
            color: #28a745;
        }
        
        /* Footer */
        footer {
            background: #333;
            color: white;
            padding: 40px 0 20px;
            margin-top: 60px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 30px;
        }
        
        .footer-section h3 {
            margin-bottom: 20px;
            color: #667eea;
        }
        
        .footer-section ul {
            list-style: none;
        }
        
        .footer-section ul li {
            margin-bottom: 10px;
        }
        
        .footer-section a {
            color: #ccc;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-section a:hover {
            color: #667eea;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #555;
            color: #999;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .product-content {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .main-image {
                height: 300px;
            }
            
            .product-title {
                font-size: 24px;
            }
            
            .product-price {
                font-size: 28px;
            }
            
            .add-to-cart-section {
                flex-direction: column;
            }
            
            .quantity-selector {
                width: 100%;
                justify-content: center;
            }
            
            .add-to-cart-btn {
                width: 100%;
            }
            
            .tab-nav {
                overflow-x: auto;
            }
            
            .related-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
            }
            
            .header-content {
                flex-direction: column;
                gap: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-top">
            <div class="container">
                <div class="header-top-content">
                    <div>📧 <?php echo get_site_setting('contact_email', 'info@everestselect.com'); ?></div>
                    <div>📞 <?php echo get_site_setting('contact_phone', '+977-98XXXXXXXX'); ?></div>
                </div>
            </div>
        </div>
        
        <div class="header-main">
            <div class="container">
                <div class="header-content">
                    <a href="index.php" class="logo"><?php echo get_site_setting('site_name', 'EVEREST SELECT'); ?></a>
                    
                    <div class="header-actions">
                        <a href="orders.php" class="header-action">
                            📦 My Orders
                        </a>
                        <a href="cart.php" class="header-action">
                            🛒 Cart
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <nav>
            <div class="container">
                <ul class="nav-menu">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="products.php">All Products</a></li>
                    <li><a href="products.php?category=<?php echo $product['category_id']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a></li>
                    <li><a href="admin/login.php">Admin</a></li>
                </ul>
            </div>
        </nav>
    </header>
    
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="breadcrumb">
                <a href="index.php">Home</a> → 
                <a href="products.php">Products</a> → 
                <a href="products.php?category=<?php echo $product['category_id']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a> → 
                <?php echo htmlspecialchars($product['name']); ?>
            </div>
        </div>
    </div>
    
    <!-- Product Details -->
    <div class="container">
        <div class="product-details">
            <div class="product-content">
                <div class="product-image-section">
                    <?php if ($product['image']): ?>
                        <img src="<?php echo $product['image']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="main-image">
                    <?php else: ?>
                        <div class="main-image" style="display: flex; align-items: center; justify-content: center; color: #999; font-size: 18px;">No Image Available</div>
                    <?php endif; ?>
                </div>
                
                <div class="product-info">
                    <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                    <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                    <div class="product-price"><?php echo format_price($product['price']); ?></div>
                    
                    <div class="stock-status <?php echo $product['stock_quantity'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                        <?php echo $product['stock_quantity'] > 0 ? '✓ In Stock (' . $product['stock_quantity'] . ' available)' : '✗ Out of Stock'; ?>
                    </div>
                    
                    <div class="product-description">
                        <?php echo nl2br(htmlspecialchars($product['description'] ?: 'High-quality product with excellent features and durability. Perfect for everyday use.')); ?>
                    </div>
                    
                    <div class="add-to-cart-section">
                        <div class="quantity-selector">
                            <button class="quantity-btn" onclick="changeQuantity(-1)">−</button>
                            <input type="number" class="quantity-input" id="quantity" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>">
                            <button class="quantity-btn" onclick="changeQuantity(1)">+</button>
                        </div>
                        
                        <button class="add-to-cart-btn" onclick="addToCart()" <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                            <?php echo $product['stock_quantity'] > 0 ? 'Add to Cart' : 'Out of Stock'; ?>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Product Tabs -->
            <div class="product-tabs">
                <div class="tab-nav">
                    <button class="tab-btn active" onclick="showTab('description')">Description</button>
                    <button class="tab-btn" onclick="showTab('details')">Product Details</button>
                    <button class="tab-btn" onclick="showTab('shipping')">Shipping & Returns</button>
                </div>
                
                <div class="tab-content">
                    <div id="description" class="tab-pane active">
                        <h3>Product Description</h3>
                        <p><?php echo nl2br(htmlspecialchars($product['description'] ?: 'This is a premium quality product designed to meet your needs. Made with high-quality materials and attention to detail, it offers excellent performance and durability. Perfect for both personal and professional use.')); ?></p>
                    </div>
                    
                    <div id="details" class="tab-pane">
                        <h3>Product Details</h3>
                        <ul style="list-style: none; padding: 0;">
                            <li><strong>Category:</strong> <?php echo htmlspecialchars($product['category_name']); ?></li>
                            <li><strong>Price:</strong> <?php echo format_price($product['price']); ?></li>
                            <li><strong>Availability:</strong> <?php echo $product['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock'; ?></li>
                            <?php if ($product['stock_quantity'] > 0): ?>
                                <li><strong>Stock Quantity:</strong> <?php echo $product['stock_quantity']; ?> units</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    
                    <div id="shipping" class="tab-pane">
                        <h3>Shipping & Returns</h3>
                        <p><strong>Shipping:</strong></p>
                        <ul>
                            <li>Standard shipping: <?php echo format_price(get_site_setting('shipping_charge', '50')); ?></li>
                            <li>Delivery within 3-5 business days</li>
                            <li>Free shipping on orders above NPR 5000</li>
                        </ul>
                        
                        <p style="margin-top: 20px;"><strong>Returns:</strong></p>
                        <ul>
                            <li>7-day return policy</li>
                            <li>Product must be in original condition</li>
                            <li>Contact us for return arrangements</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if (!empty($related_products)): ?>
            <div class="related-products">
                <div class="section-header">
                    <h2 class="section-title">Related Products</h2>
                    <p class="section-subtitle">You might also like</p>
                </div>
                
                <div class="related-grid">
                    <?php foreach ($related_products as $related): ?>
                        <div class="related-card" onclick="window.location.href='product_details.php?id=<?php echo $related['id']; ?>'">
                            <?php if ($related['image']): ?>
                                <img src="<?php echo $related['image']; ?>" alt="<?php echo htmlspecialchars($related['name']); ?>" class="related-image">
                            <?php else: ?>
                                <div class="related-image" style="display: flex; align-items: center; justify-content: center; color: #999;">No Image</div>
                            <?php endif; ?>
                            
                            <div class="related-info">
                                <h4 class="related-name"><?php echo htmlspecialchars($related['name']); ?></h4>
                                <div class="related-price"><?php echo format_price($related['price']); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About Us</h3>
                    <p><?php echo get_site_setting('site_name', 'EVEREST SELECT'); ?> is your trusted online shopping destination for quality products at competitive prices.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="products.php">Products</a></li>
                        <li><a href="orders.php">My Orders</a></li>
                        <li><a href="cart.php">Shopping Cart</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <p>📧 <?php echo get_site_setting('contact_email', 'info@everestselect.com'); ?></p>
                    <p>📞 <?php echo get_site_setting('contact_phone', '+977-98XXXXXXXX'); ?></p>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo get_site_setting('site_name', 'EVEREST SELECT'); ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <script>
        function changeQuantity(change) {
            const input = document.getElementById('quantity');
            const newValue = parseInt(input.value) + change;
            const maxValue = parseInt(input.max);
            
            if (newValue >= 1 && newValue <= maxValue) {
                input.value = newValue;
            }
        }
        
        function addToCart() {
            const quantity = document.getElementById('quantity').value;
            
            fetch('cart_actions.php?action=add&product_id=<?php echo $product_id; ?>')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Show success message inline
                        const successMsg = document.createElement('div');
                        successMsg.innerHTML = '✅ Product added to cart!';
                        successMsg.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #28a745; color: white; padding: 15px 20px; border-radius: 5px; z-index: 1000; font-weight: 600;';
                        document.body.appendChild(successMsg);
                        setTimeout(() => successMsg.remove(), 3000);
                        
                        // Update cart count if needed
                        const cartCount = document.querySelector('.cart-count');
                        if (cartCount) {
                            cartCount.textContent = data.cart_count;
                        }
                    } else {
                        // Show error message inline
                        const errorMsg = document.createElement('div');
                        errorMsg.innerHTML = '❌ Failed to add product to cart.';
                        errorMsg.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #dc3545; color: white; padding: 15px 20px; border-radius: 5px; z-index: 1000; font-weight: 600;';
                        document.body.appendChild(errorMsg);
                        setTimeout(() => errorMsg.remove(), 3000);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    // Show error message inline
                    const errorMsg = document.createElement('div');
                    errorMsg.innerHTML = '❌ An error occurred. Please try again.';
                    errorMsg.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #dc3545; color: white; padding: 15px 20px; border-radius: 5px; z-index: 1000; font-weight: 600;';
                    document.body.appendChild(errorMsg);
                    setTimeout(() => errorMsg.remove(), 3000);
                });
        }
        
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-pane').forEach(pane => {
                pane.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked button
            event.target.classList.add('active');
        }
        
        // Quantity input validation
        document.getElementById('quantity').addEventListener('input', function() {
            const value = parseInt(this.value);
            const max = parseInt(this.max);
            
            if (isNaN(value) || value < 1) {
                this.value = 1;
            } else if (value > max) {
                this.value = max;
            }
        });
    </script>
</body>
</html>
