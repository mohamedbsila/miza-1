<?php
/**
 * This script ensures the correct environment variables are set for the Hostinger environment.
 * It creates a .env.local file with the correct database settings.
 * 
 * This is a temporary script and can be deleted after the initial setup.
 */

// Check if .env.local doesn't exist, or force recreate it if requested
if (!file_exists(__DIR__ . '/.env.local') || isset($_GET['force'])) {
    // Create the .env.local file with Hostinger database credentials
    $envContent = <<<EOT
APP_ENV=prod
APP_DEBUG=0
DB_PASSWORD=Xx9/\$&[Kz6>u
DATABASE_URL=mysql://u498181704_symfony:Xx9%2F%24%26%5BKz6%3Eu@localhost:3306/u498181704_symfony?serverVersion=8.0.32&charset=utf8mb4
EOT;

    file_put_contents(__DIR__ . '/.env.local', $envContent);
    echo "Created .env.local file with Hostinger database settings.<br>";
    
    // Clear the cache if possible
    if (file_exists(__DIR__ . '/bin/console')) {
        try {
            exec('php ' . __DIR__ . '/bin/console cache:clear --env=prod 2>&1', $output, $returnCode);
            if ($returnCode === 0) {
                echo "Successfully cleared the cache.<br>";
            } else {
                echo "Warning: Failed to clear the cache. Please run 'php bin/console cache:clear --env=prod' manually.<br>";
            }
        } catch (Exception $e) {
            echo "Warning: Failed to clear the cache: " . $e->getMessage() . "<br>";
        }
    }
    
    echo "<p>Environment setup complete. You can now delete this file.</p>";
} else {
    echo ".env.local file already exists. Add ?force=1 to the URL to force recreate it.";
}

// Check if the database connection works
echo "<h2>Database Connection Test:</h2>";

// Try multiple password formats
$passwordVariations = [
    "Xx9/\$&[Kz6>u",  // Escaped $ for PHP 
    'Xx9/$&[Kz6>u',   // Raw in single quotes
    "Xx9/$&[Kz6>u",   // Raw in double quotes (may not work)
    htmlspecialchars_decode("Xx9/&#36;&amp;[Kz6&gt;u"), // HTML decoded
    urldecode("Xx9%2F%24%26%5BKz6%3Eu") // URL decoded
];

$successfulVariation = null;
$lastError = null;

foreach ($passwordVariations as $index => $password) {
    try {
        echo "<p>Testing password variation $index...</p>";
        $pdo = new PDO("mysql:host=localhost;dbname=u498181704_symfony", "u498181704_symfony", $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Try a simple query
        $stmt = $pdo->query("SELECT COUNT(*) FROM home_content");
        $count = $stmt->fetchColumn();
        
        echo "<p style='color:green;'>SUCCESS with variation $index! Found $count records in home_content table.</p>";
        $successfulVariation = $index;
        break;
    } catch (PDOException $e) {
        echo "<p style='color:red;'>Error with variation $index: " . $e->getMessage() . "</p>";
        $lastError = $e->getMessage();
    }
}

if ($successfulVariation !== null) {
    echo "<p><strong>Successful password variation found:</strong> $successfulVariation</p>";
    echo "<p>Use this format in your .env.local and ConnectionWrapper.php</p>";
} else {
    echo "<p><strong>All password variations failed. Last error:</strong> $lastError</p>";
}

// Create a simple tool to check environment variables
echo "<h2>Environment Variables:</h2>";
echo "<pre>";
$envVars = [
    'APP_ENV' => $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?? 'not set',
    'DATABASE_URL' => $_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL') ?? 'not set',
    'HTTP_HOST' => $_SERVER['HTTP_HOST'] ?? 'not set',
    'SCRIPT_FILENAME' => $_SERVER['SCRIPT_FILENAME'] ?? 'not set',
    'DOCUMENT_ROOT' => $_SERVER['DOCUMENT_ROOT'] ?? 'not set'
];
foreach ($envVars as $key => $value) {
    echo htmlspecialchars("$key: $value") . "\n";
}
echo "</pre>";

// Show useful information
echo "<p>Script path: " . __DIR__ . "</p>";
echo "<p>PHP version: " . phpversion() . "</p>";
echo "<p>Current date/time: " . date('Y-m-d H:i:s') . "</p>";

echo "<p><a href='/'><strong>Go to homepage</strong></a></p>"; 

// Show database connection details for debugging
echo "<h2>Database Connection Details:</h2>";
echo "<pre>";
// Get password from env - hide sensitive parts
$dbPassword = $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?? "Xx9/$&[Kz6>u";
$maskedPassword = substr($dbPassword, 0, 3) . '******' . substr($dbPassword, -3);

echo "Database: u498181704_symfony\n";
echo "Username: u498181704_symfony\n";
echo "Password: " . $maskedPassword . "\n";
echo "Password Type: " . gettype($dbPassword) . "\n";
echo "Password Length: " . strlen($dbPassword) . "\n";
echo "Password Characters (ASCII codes): ";
for ($i = 0; $i < strlen($dbPassword); $i++) {
    echo ord($dbPassword[$i]) . " ";
}
echo "\n";

// Database URL
$dbUrl = $_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL') ?? 'not set';
$maskedDbUrl = preg_replace('/(mysql:\/\/[^:]+:)([^@]+)(@.*)/', '$1*****$3', $dbUrl);
echo "DATABASE_URL: " . $maskedDbUrl . "\n";

echo "</pre>";

// Add a link to clear cache
echo "<p><a href='?force=1'><strong>Recreate .env.local and clear cache</strong></a></p>"; 