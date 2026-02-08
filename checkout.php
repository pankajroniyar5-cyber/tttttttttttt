<?php
require_once 'config/database.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Redirect if cart is empty
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Get cart items
$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $product_ids = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
    
    $stmt = $conn->prepare("SELECT * FROM products WHERE id IN ($placeholders) AND status = 'active'");
    $stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($product = $result->fetch_assoc()) {
        $quantity = $_SESSION['cart'][$product['id']];
        $subtotal = $product['price'] * $quantity;
        
        $cart_items[] = [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => $quantity,
            'subtotal' => $subtotal,
            'image' => $product['image']
        ];
        
        $total += $subtotal;
    }
}

// Get settings
$shipping_charge = floatval(get_site_setting('shipping_charge', '50'));
$final_total = $total + $shipping_charge;
$cod_enabled = get_site_setting('cod_enabled', '1') == '1';
$qr_enabled = get_site_setting('qr_enabled', '1') == '1';
$qr_image = get_site_setting('qr_image', '');

// Process order
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $phone = sanitize_input($_POST['phone']);
    $address = sanitize_input($_POST['address']);
    $payment_method = sanitize_input($_POST['payment_method']);
    
    // Validate
    if (empty($name) || empty($email) || empty($phone) || empty($address)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";
    } elseif (!in_array($payment_method, ['cod', 'qr'])) {
        $error = "Invalid payment method.";
    } elseif ($payment_method == 'cod' && !$cod_enabled) {
        $error = "Cash on Delivery is currently disabled.";
    } elseif ($payment_method == 'qr' && !$qr_enabled) {
        $error = "QR Payment is currently disabled.";
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Create or get customer
            $customer_id = null;
            $stmt = $conn->prepare("SELECT id FROM customers WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $customer_id = $result->fetch_assoc()['id'];
                
                // Update customer info
                $stmt = $conn->prepare("UPDATE customers SET name = ?, phone = ?, address = ? WHERE id = ?");
                $stmt->bind_param("sssi", $name, $phone, $address, $customer_id);
                $stmt->execute();
            } else {
                $stmt = $conn->prepare("INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $name, $email, $phone, $address);
                $stmt->execute();
                $customer_id = $conn->insert_id;
            }
            
            // Create order
            $order_number = generate_order_number();
            $stmt = $conn->prepare("INSERT INTO orders (customer_id, order_number, total_amount, shipping_charge, final_amount, payment_method, shipping_address) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isddsss", $customer_id, $order_number, $total, $shipping_charge, $final_total, $payment_method, $address);
            $stmt->execute();
            $order_id = $conn->insert_id;
            
            // Create order items
            foreach ($cart_items as $item) {
                $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiidd", $order_id, $item['id'], $item['quantity'], $item['price'], $item['subtotal']);
                $stmt->execute();
            }
            
            // Handle payment receipt for QR payment
            $payment_receipt = '';
            if ($payment_method == 'qr' && isset($_FILES['payment_receipt']) && $_FILES['payment_receipt']['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['payment_receipt']['name'];
                $filetype = pathinfo($filename, PATHINFO_EXTENSION);
                
                if (in_array(strtolower($filetype), $allowed)) {
                    $newname = 'receipt_' . $order_number . '.' . $filetype;
                    $upload_path = 'uploads/payments/' . $newname;
                    
                    // Create directory if not exists
                    if (!file_exists('uploads/payments')) {
                        mkdir('uploads/payments', 0777, true);
                    }
                    
                    if (move_uploaded_file($_FILES['payment_receipt']['tmp_name'], $upload_path)) {
                        $payment_receipt = 'uploads/payments/' . $newname;
                    }
                }
            }
            
            // Create payment record
            $payment_status = ($payment_method == 'cod') ? 'pending' : 'pending';
            $stmt = $conn->prepare("INSERT INTO payments (order_id, payment_method, amount, payment_receipt, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issss", $order_id, $payment_method, $final_total, $payment_receipt, $payment_status);
            $stmt->execute();
            
            // Generate PDF Invoice
            require_once 'config/pdf_generator.php';
            $invoice_result = generateOrderInvoice($order_id);
            
            // Queue email notifications
            require_once 'config/emailjs_config.php';
            sendAdminOrderNotification($order_id);
            sendCustomerOrderConfirmation($order_id);
            
            // Commit transaction
            $conn->commit();
            
            // Clear cart
            $_SESSION['cart'] = [];
            
            // Store order ID in session for confirmation page
            $_SESSION['last_order_id'] = $order_id;
            
            // Redirect to order confirmation
            header('Location: order_confirmation.php');
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to place order. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo get_site_setting('site_name', 'EVEREST SELECT'); ?></title>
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
        
        /* Page Content */
        .page-header {
            background: white;
            padding: 30px 0;
            border-bottom: 1px solid #e1e5e9;
            margin-bottom: 30px;
        }
        
        .page-title {
            font-size: 36px;
            color: #333;
            margin-bottom: 10px;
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
        
        /* Checkout Content */
        .checkout-content {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .checkout-form {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 30px;
        }
        
        .form-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .payment-methods {
            margin-bottom: 25px;
        }
        
        .payment-option {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .payment-option:hover {
            border-color: #667eea;
            background: #f8f9fa;
        }
        
        .payment-option.selected {
            border-color: #667eea;
            background: #f0f4ff;
        }
        
        .payment-option input[type="radio"] {
            margin-right: 12px;
        }
        
        .payment-label {
            font-weight: 500;
            color: #333;
        }
        
        .payment-description {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .qr-section {
            display: none;
            margin-top: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .qr-section.active {
            display: block;
        }
        
        .qr-image {
            max-width: 200px;
            margin: 15px auto;
            display: block;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        
        .file-upload {
            margin-top: 15px;
        }
        
        .file-upload label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .file-upload input[type="file"] {
            width: 100%;
            padding: 10px;
            border: 2px dashed #ddd;
            border-radius: 5px;
            background: white;
        }
        
        /* Order Summary */
        .order-summary {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 25px;
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        
        .summary-title {
            font-size: 20px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .summary-item-name {
            font-weight: 500;
            color: #333;
            flex: 1;
        }
        
        .summary-item-details {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .summary-item-price {
            text-align: right;
            min-width: 80px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            color: #666;
        }
        
        .summary-row.total {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            padding-top: 15px;
            border-top: 2px solid #f0f0f0;
            margin-top: 15px;
        }
        
        .place-order-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
            margin-top: 20px;
        }
        
        .place-order-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(40, 167, 69, 0.3);
        }
        
        .place-order-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }
        
        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
            .checkout-content {
                grid-template-columns: 1fr;
            }
            
            .order-summary {
                position: static;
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
                    <li><a href="cart.php">Shopping Cart</a></li>
                    <li><a href="checkout.php">Checkout</a></li>
                    <li><a href="admin/login.php">Admin</a></li>
                </ul>
            </div>
        </nav>
    </header>
    
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <h1 class="page-title">Checkout</h1>
            <div class="breadcrumb">
                <a href="index.php">Home</a> → <a href="cart.php">Shopping Cart</a> → Checkout
            </div>
        </div>
    </div>
    
    <!-- Checkout Content -->
    <div class="container">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="checkout-content">
            <!-- Checkout Form -->
            <div class="checkout-form">
                <h2 class="form-title">Billing & Shipping Information</h2>
                
                <form method="POST" action="" enctype="multipart/form-data" id="checkoutForm">
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Shipping Address *</label>
                        <textarea id="address" name="address" required><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="payment-methods">
                        <label style="font-weight: 500; margin-bottom: 15px; display: block;">Payment Method *</label>
                        
                        <?php if ($cod_enabled): ?>
                            <div class="payment-option" onclick="selectPayment('cod')">
                                <input type="radio" name="payment_method" value="cod" id="payment_cod" <?php echo (($_POST['payment_method'] ?? '') == 'cod') ? 'checked' : ''; ?>>
                                <div>
                                    <div class="payment-label">Cash on Delivery (COD)</div>
                                    <div class="payment-description">Pay when you receive your order</div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($qr_enabled): ?>
                            <div class="payment-option" onclick="selectPayment('qr')">
                                <input type="radio" name="payment_method" value="qr" id="payment_qr" <?php echo (($_POST['payment_method'] ?? '') == 'qr') ? 'checked' : ''; ?>>
                                <div>
                                    <div class="payment-label">QR Payment</div>
                                    <div class="payment-description">Pay via mobile banking/QR code</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div id="qrSection" class="qr-section">
                        <p style="text-align: center; margin-bottom: 15px;">Scan the QR code below to make payment:</p>
                        <?php if ($qr_image): ?>
                            <img src="<?php echo $qr_image; ?>" alt="Payment QR Code" class="qr-image">
                        <?php else: ?>
                            <p style="text-align: center; color: #666;">QR code not available</p>
                        <?php endif; ?>
                        
                        <div class="file-upload">
                            <label for="payment_receipt">Upload Payment Receipt *</label>
                            <input type="file" id="payment_receipt" name="payment_receipt" accept="image/*" required>
                            <small style="color: #666;">Please upload a screenshot of your payment confirmation</small>
                        </div>
                    </div>
                    
                    <button type="submit" class="place-order-btn">Place Order</button>
                </form>
            </div>
            
            <!-- Order Summary -->
            <div class="order-summary">
                <h3 class="summary-title">Order Summary</h3>
                
                <?php foreach ($cart_items as $item): ?>
                    <div class="summary-item">
                        <div>
                            <div class="summary-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                            <div class="summary-item-details">Qty: <?php echo $item['quantity']; ?> × <?php echo format_price($item['price']); ?></div>
                        </div>
                        <div class="summary-item-price"><?php echo format_price($item['subtotal']); ?></div>
                    </div>
                <?php endforeach; ?>
                
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span><?php echo format_price($total); ?></span>
                </div>
                
                <div class="summary-row">
                    <span>Shipping:</span>
                    <span><?php echo format_price($shipping_charge); ?></span>
                </div>
                
                <div class="summary-row total">
                    <span>Total:</span>
                    <span><?php echo format_price($final_total); ?></span>
                </div>
            </div>
        </div>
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
        function selectPayment(method) {
            // Remove selected class from all options
            document.querySelectorAll('.payment-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            event.currentTarget.classList.add('selected');
            
            // Check the radio button
            document.getElementById('payment_' + method).checked = true;
            
            // Show/hide QR section
            const qrSection = document.getElementById('qrSection');
            if (method === 'qr') {
                qrSection.classList.add('active');
                document.getElementById('payment_receipt').required = true;
            } else {
                qrSection.classList.remove('active');
                document.getElementById('payment_receipt').required = false;
            }
        }
        
        // Initialize payment selection
        document.addEventListener('DOMContentLoaded', function() {
            const selectedPayment = document.querySelector('input[name="payment_method"]:checked');
            if (selectedPayment) {
                const paymentOption = selectedPayment.closest('.payment-option');
                if (paymentOption) {
                    paymentOption.classList.add('selected');
                }
                
                if (selectedPayment.value === 'qr') {
                    document.getElementById('qrSection').classList.add('active');
                }
            }
        });
        
        // Form validation
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            // Clear previous error messages
            const existingError = document.querySelector('.validation-error');
            if (existingError) {
                existingError.remove();
            }
            
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
            if (!paymentMethod) {
                e.preventDefault();
                showValidationError('Please select a payment method');
                return false;
            }
            
            if (paymentMethod.value === 'qr') {
                const receiptFile = document.getElementById('payment_receipt').files[0];
                if (!receiptFile) {
                    e.preventDefault();
                    showValidationError('Please upload your payment receipt');
                    return false;
                }
            }
        });
        
        function showValidationError(message) {
            const errorDiv = document.createElement('div');
            errorDiv.className = 'validation-error';
            errorDiv.textContent = message;
            errorDiv.style.cssText = 'background: #f8d7da; color: #721c24; padding: 10px; margin: 10px 0; border-radius: 4px; border: 1px solid #f5c6cb;';
            
            const form = document.getElementById('checkoutForm');
            form.insertBefore(errorDiv, form.firstChild);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (errorDiv.parentNode) {
                    errorDiv.remove();
                }
            }, 5000);
        }
    </script>
</body>
</html>
