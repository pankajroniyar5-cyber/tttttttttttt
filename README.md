# EVEREST SELECT - Professional E-Commerce Website

A complete, production-ready e-commerce website built with PHP, MySQL, and vanilla JavaScript. Features a full admin panel, customer portal, and real payment integration.

## 🚀 Features

### Customer Portal
- **Home Page**: Featured products, categories, and modern UI
- **Product Catalog**: Browse products by category, search functionality
- **Product Details**: Detailed product pages with image galleries
- **Shopping Cart**: Add/remove items, update quantities
- **Checkout Process**: Complete order placement with multiple payment options
- **Order Tracking**: View order history and status updates
- **Payment Methods**: 
  - Cash on Delivery (COD)
  - QR Payment with receipt upload
- **Responsive Design**: Works perfectly on desktop and mobile

### Admin Panel
- **Secure Authentication**: Admin login (admin/A11)
- **Dashboard**: Order statistics, revenue tracking, recent orders
- **Category Management**: Add, edit, delete categories
- **Product Management**: Full CRUD with image uploads
- **Order Management**: View orders, update status, manage payments
- **Payment Settings**: Enable/disable COD, upload QR codes
- **Shipping Control**: Set global shipping charges
- **Website Settings**: Configure site name, contact info
- **Professional UI**: Modern, intuitive admin interface

### Technical Features
- **Database**: MySQL with proper relationships and indexes
- **Security**: Input validation, SQL injection prevention
- **File Uploads**: Product images, payment receipts
- **Email Integration**: EmailJS for order notifications
- **Session Management**: Secure cart and user sessions
- **Error Handling**: Comprehensive error management
- **SEO Friendly**: Clean URLs and meta tags

## 📋 Requirements

- XAMPP (Apache, MySQL, PHP)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Modern web browser

## 🛠️ Installation

### 1. Database Setup

1. Start XAMPP and launch Apache & MySQL
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Create a new database named `everest_select`
4. Import the `database.sql` file:
   - Click on the `everest_select` database
   - Click "Import" tab
   - Choose the `database.sql` file
   - Click "Go"

### 2. File Setup

1. Extract the project files to `C:\xampp\htdocs\whiteyyyy\`
2. Ensure the following directories exist and are writable:
   - `uploads/products/`
   - `uploads/payments/`
   - `uploads/`

### 3. Configuration

The database connection is pre-configured for XAMPP:
- Host: localhost
- Username: root
- Password: (empty)
- Database: everest_select

### 4. Access the Website

- **Customer Portal**: http://localhost/whiteyyyy/
- **Admin Panel**: http://localhost/whiteyyyy/admin/

## 🔑 Default Credentials

**Admin Login:**
- Username: `admin`
- Password: `A11`

## 📧 EmailJS Configuration

To enable email notifications, update the EmailJS credentials in the relevant files:

1. **Service ID**: `service_6tjje6m`
2. **Public Key**: `jvS5yCc49Y2jxqFWj`
3. **Admin Template**: `template_mp5h0er`
4. **Customer Template**: `template_jslobm9`

## 🏗️ Project Structure

```
whiteyyyy/
├── admin/
│   ├── login.php              # Admin login page
│   ├── dashboard.php          # Admin dashboard
│   ├── categories.php         # Category management
│   ├── products.php           # Product management
│   ├── orders.php             # Order management
│   ├── order_details.php      # Order details view
│   ├── settings.php           # Site settings
│   └── logout.php             # Admin logout
├── config/
│   └── database.php           # Database configuration
├── uploads/
│   ├── products/              # Product images
│   └── payments/              # Payment receipts
├── index.php                  # Home page
├── products.php               # Product listing
├── product_details.php        # Product details
├── cart.php                   # Shopping cart
├── cart_actions.php           # Cart AJAX actions
├── checkout.php               # Checkout process
├── order_confirmation.php     # Order confirmation
├── orders.php                 # Customer order tracking
├── database.sql               # Database schema
└── README.md                  # This file
```

## 🧪 Testing Checklist

### ✅ Basic Functionality
- [ ] Website loads correctly
- [ ] Admin login works (admin/A11)
- [ ] Database connection successful
- [ ] Products display on home page
- [ ] Categories are visible

### ✅ Customer Features
- [ ] Product browsing works
- [ ] Search functionality works
- [ ] Add to cart works
- [ ] Cart management (update/remove items)
- [ ] Checkout process completes
- [ ] Order confirmation displays
- [ ] Order tracking works

### ✅ Admin Features
- [ ] Dashboard shows statistics
- [ ] Category management (add/edit/delete)
- [ ] Product management with image upload
- [ ] Order management and status updates
- [ ] Settings page works
- [ ] QR code upload works

### ✅ Payment Features
- [ ] COD orders process correctly
- [ ] QR payment option works
- [ ] Payment receipt upload works
- [ ] Payment status updates

### ✅ Technical Features
- [ ] Image uploads work correctly
- [ ] File permissions are correct
- [ ] No PHP errors or warnings
- [ ] Responsive design on mobile
- [ ] Security measures in place

## 🔧 Customization

### Changing Site Settings
1. Login to admin panel
2. Go to Settings page
3. Update site name, contact info, shipping charges

### Adding Payment Methods
1. Modify checkout.php payment options
2. Update database schema if needed
3. Add corresponding admin settings

### Customizing Design
- Edit CSS in individual files
- Maintain responsive design principles
- Test on multiple devices

## 🚀 Deployment to Vercel

This project is designed for XAMPP but can be adapted for Vercel:

1. Convert PHP functions to serverless functions
2. Use Vercel's serverless database or external MySQL
3. Update file upload handling for cloud storage
4. Configure environment variables

## 📞 Support

For issues or questions:
- Check the testing checklist above
- Verify database connection
- Ensure file permissions are correct
- Check PHP error logs

## 📄 License

This project is for educational and demonstration purposes. Feel free to modify and use according to your needs.

---

**Built with ❤️ using PHP, MySQL, and vanilla JavaScript**
