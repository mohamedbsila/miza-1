<?php
/**
 * Deployment script for Hostinger
 * 
 * This script handles production deployment tasks like:
 * - Clearing cache
 * - Running migrations
 * - Warming up cache
 * - Building assets
 * 
 * Usage: php deploy.php
 */

// Display header
echo "========================================\n";
echo "Symfony Deployment Script for Hostinger\n";
echo "========================================\n\n";

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get the current directory
$rootDir = __DIR__;
echo "Project root: $rootDir\n\n";

// Function to run commands
function runCommand($command, $description = null) {
    if ($description) {
        echo "⚡ $description...\n";
    }
    
    echo "\$ $command\n";
    $output = [];
    $returnCode = 0;
    exec($command, $output, $returnCode);
    
    echo implode("\n", $output) . "\n";
    
    if ($returnCode !== 0) {
        echo "❌ Command failed with code $returnCode\n";
        echo "NOTE: Some errors may be expected in shared hosting environments.\n";
    } else {
        echo "✅ Command completed successfully\n";
    }
    
    echo "\n";
    return $returnCode === 0;
}

// Check if we're in production environment
$envFile = $rootDir . '/.env';
$env = 'prod'; // Default to production

if (file_exists($envFile)) {
    $envContent = file_get_contents($envFile);
    if (preg_match('/APP_ENV\s*=\s*(\w+)/', $envContent, $matches)) {
        $env = $matches[1];
    }
}

echo "Current environment: $env\n\n";

// Install Composer dependencies (without dev dependencies in production)
if ($env === 'prod') {
    runCommand("composer install --no-dev --optimize-autoloader --no-interaction", "Installing production dependencies");
} else {
    runCommand("composer install --optimize-autoloader --no-interaction", "Installing dependencies");
}

// Clear cache
runCommand("php bin/console cache:clear --env=$env", "Clearing cache");

// Ensure correct directory permissions (important for shared hosting)
echo "⚡ Setting directory permissions...\n";
$dirs = ['var/cache', 'var/log'];
foreach ($dirs as $dir) {
    $fullPath = "$rootDir/$dir";
    if (!file_exists($fullPath)) {
        mkdir($fullPath, 0755, true);
        echo "Created directory: $fullPath\n";
    }
    
    chmod($fullPath, 0755);
    echo "Set permissions for $fullPath\n";
}
echo "✅ Directory permissions set\n\n";

// Run database migrations
runCommand("php bin/console doctrine:migrations:migrate --no-interaction --env=$env", "Running database migrations");

// Warm up cache
runCommand("php bin/console cache:warmup --env=$env", "Warming up cache");

// Run assets install for the public directory
runCommand("php bin/console assets:install --env=$env", "Installing assets");

// Update assets with asset-mapper
runCommand("php bin/console importmap:install", "Installing importmap assets");

echo "========================================\n";
echo "🎉 Deployment completed!\n";
echo "========================================\n\n";

echo "IMPORTANT HOSTINGER DEPLOYMENT NOTES:\n";
echo "1. On Hostinger, create a MySQL database and update your .env file\n";
echo "2. Set your document root to the 'public' directory\n";
echo "3. Make sure the 'var' directory is writable by the web server\n";
echo "4. If you have permission issues, contact Hostinger support\n\n";

echo "Run this script after each deployment by executing:\n";
echo "php deploy.php\n";
echo "========================================\n"; 