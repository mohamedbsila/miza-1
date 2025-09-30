# Mizaa E-commerce Project

A Symfony 6 based e-commerce application.

## Hostinger Deployment Guide

### Prerequisites
- A Hostinger hosting account
- MySQL database access
- PHP 8.1 or higher
- SSH access (if possible)

### Step 1: Upload Your Project

Upload all files to your Hostinger hosting account using FTP or the File Manager in the Hostinger control panel.

### Step 2: Configure Database

1. Create a MySQL database in your Hostinger control panel
2. Create a database user and assign it to the database with all privileges
3. Update the `.env` file with your database credentials:

```
DATABASE_URL="mysql://username:password@127.0.0.1:3306/database_name?serverVersion=8.0.32&charset=utf8mb4"
```

Replace:
- `username` with your Hostinger database username
- `password` with your database password
- `database_name` with your database name

### Step 3: Configure Document Root

In the Hostinger control panel:
1. Go to **Websites** > **Your Website** > **Manage** > **Advanced** > **Website Configuration**
2. Set the document root to the `public` folder of your application
   - Example: If your files are in `public_html/my_site`, set the document root to `public_html/my_site/public`

### Step 4: Run Deployment Script

Connect to your hosting via SSH (if available) and run:

```
cd /path/to/your/project
php deploy.php
```

If SSH is not available, you may need to run these commands individually through PHP execution in the Hostinger control panel.

### Step 5: Set File Permissions

Ensure these directories are writable by the web server:
- `var/cache`
- `var/log`

You can set permissions through the File Manager or via SSH:
```
chmod -R 755 var/cache var/log
```

### Troubleshooting

#### Database Connection Issues
- Verify your database credentials in the `.env` file
- Check that your database user has sufficient privileges
- Try connecting to the database using external tools to confirm credentials

#### Permission Issues
- If you encounter "Permission denied" errors, make sure the `var` directory and its subdirectories are writable by the web server

#### 500 Internal Server Error
- Check the server logs in your Hostinger control panel
- Verify that mod_rewrite is enabled
- Make sure the .htaccess files are properly uploaded

### Maintenance

After making changes to your application:
1. Upload the changed files to your server
2. Run the deployment script again, which will:
   - Clear the cache
   - Update the database schema
   - Install assets
   
## Local Development

To run the project locally:

```
# Clone the repository
git clone [repository-url]

# Install dependencies
composer install

# Set up your local database
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate

# Run the development server
symfony server:start
```

## License

All rights reserved. 