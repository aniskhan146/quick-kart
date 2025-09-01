# Quick Kart - E-commerce Web Application

A PHP-based e-commerce platform for online shopping.

## Features
- Product catalog and search
- Shopping cart functionality
- User authentication and profiles
- Order management
- Admin panel
- File upload for products

## Deployment on Render

### Prerequisites
1. Create a Render account at [render.com](https://render.com)
2. Set up a MySQL database (you can use Render's PostgreSQL or external MySQL)

### Steps to Deploy

1. **Push to GitHub:**
   ```bash
   git init
   git add .
   git commit -m "Initial commit"
   git remote add origin your-github-repo-url
   git push -u origin main
   ```

2. **Create Web Service on Render:**
   - Connect your GitHub repository
   - Choose "Web Service"
   - Runtime: PHP
   - Build Command: `composer install --no-dev --optimize-autoloader`
   - Start Command: `php -S 0.0.0.0:$PORT -t .`

3. **Set Environment Variables:**
   ```
   DB_HOST=your_database_host
   DB_USER=your_database_user
   DB_PASS=your_database_password
   DB_NAME=your_database_name
   ```

4. **Database Setup:**
   - Create MySQL database tables
   - Import your existing data if any

### Local Development
```bash
php -S localhost:8000
```

## Database Schema
The application uses MySQL with tables for:
- users
- products
- categories
- cart
- orders
- order_items

## File Structure
- `index.php` - Homepage
- `admin/` - Admin panel
- `common/` - Shared configuration and functions
- `assets/` - Static files and uploads
