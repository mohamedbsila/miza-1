<?php

namespace App\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver\Connection as DriverConnection;
use Doctrine\DBAL\Driver\Result;
use Doctrine\DBAL\Driver\Statement;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Driver\PDO\Connection as PDOConnection;
use PDO;

/**
 * A wrapper for Doctrine connections that gracefully handles connection errors
 * during application boot.
 */
class ConnectionWrapper extends Connection
{
    /**
     * Flag to track if we've already logged a connection error
     */
    private bool $connectionErrorLogged = false;
    
    /**
     * Fallback PDO connection for emergencies
     */
    private ?PDOConnection $fallbackConnection = null;

    /**
     * {@inheritdoc}
     */
    public function connect(): bool
    {
        if ($this->isConnected()) {
            return true;
        }

        try {
            return parent::connect();
        } catch (Exception $e) {
            if (!$this->connectionErrorLogged) {
                // Log the error only once to avoid spamming the logs
                error_log('Database connection error: ' . $e->getMessage());
                $this->connectionErrorLogged = true;
            }
            
            // Return false instead of throwing an exception
            return false;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getWrappedConnection(): DriverConnection
    {
        try {
            $connection = parent::getWrappedConnection();
            if ($connection !== null) {
                return $connection;
            }
            
            // If parent returns null, we need to create a fallback connection
            if ($this->fallbackConnection === null) {
                // Try to create a connection using environment variables
                $this->fallbackConnection = $this->createFallbackConnection();
                error_log('Created fallback database connection');
            }
            
            return $this->fallbackConnection;
        } catch (Exception $e) {
            if (!$this->connectionErrorLogged) {
                // Log the error only once to avoid spamming the logs
                error_log('Database connection error: ' . $e->getMessage());
                $this->connectionErrorLogged = true;
            }
            
            // Create a fallback PDO connection in emergency situations
            try {
                if ($this->fallbackConnection === null) {
                    $this->fallbackConnection = $this->createFallbackConnection();
                    error_log('Created emergency fallback database connection after exception');
                }
                
                return $this->fallbackConnection;
            } catch (\Throwable $fallbackEx) {
                error_log('Fatal database error: ' . $fallbackEx->getMessage());
                
                // Re-throw the original exception since we can't create a fallback
            throw $e;
        }
        }
    }
    
    /**
     * Creates a fallback database connection based on environment
     */
    private function createFallbackConnection(): PDOConnection
    {
        // Check if we're in Hostinger environment
        $isHostinger = isset($_SERVER['HTTP_HOST']) && 
                      (strpos($_SERVER['HTTP_HOST'], 'hostinger') !== false || 
                       strpos($_SERVER['HTTP_HOST'], 'teal-scorpion') !== false);
        
        // Debugging: log environment detection
        error_log('Environment detection - isHostinger: ' . ($isHostinger ? 'true' : 'false'));
        error_log('HTTP_HOST: ' . ($_SERVER['HTTP_HOST'] ?? 'not set'));
        
        // Try to get database params from environment variables
        $dbUrl = $_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL') ?? null;
        
        try {
            if ($dbUrl) {
                $dbParams = parse_url($dbUrl);
                if ($dbParams && isset($dbParams['path'])) {
                    $dbName = ltrim($dbParams['path'], '/');
                    $user = $dbParams['user'] ?? '';
                    $password = isset($dbParams['pass']) ? rawurldecode($dbParams['pass']) : '';
                    $host = $dbParams['host'] ?? 'localhost';
                    
                    error_log("Attempting connection using DATABASE_URL with dbName=$dbName, user=$user, host=$host");
                    
                    // Create PDO connection
                    $pdo = new PDO("mysql:host=$host;dbname=$dbName", $user, $password);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    return new PDOConnection($pdo);
                }
            }
        } catch (\Throwable $e) {
            error_log('Error creating connection from DATABASE_URL: ' . $e->getMessage());
        }
        
        // Fallback to production settings for Hostinger
        if ($isHostinger) {
            $dbName = 'u361591711_symfony';
            $user = 'u361591711_symfony';
            
            // Multiple password versions to try
            $passwordVariations = [
                "Xx9/\$&[Kz6>u",  // Escaped $ for PHP 
                'Xx9/$&[Kz6>u',   // Raw in single quotes
                "Xx9/$&[Kz6>u",   // Raw in double quotes (may not work)
                htmlspecialchars_decode("Xx9/&#36;&amp;[Kz6&gt;u"), // HTML decoded
                urldecode("Xx9%2F%24%26%5BKz6%3Eu") // URL decoded
            ];
            
            // Try all password variations
            $lastException = null;
            foreach ($passwordVariations as $index => $password) {
                try {
                    error_log("Attempting connection variation $index with user=$user");
                    $dsn = "mysql:host=localhost;dbname=$dbName";
                    $pdo = new PDO($dsn, $user, $password);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    error_log("Connection successful with password variation $index");
                    return new PDOConnection($pdo);
                } catch (\Throwable $e) {
                    error_log("Password variation $index failed: " . $e->getMessage());
                    $lastException = $e;
                }
            }
            
            // If all variations failed
            if ($lastException) {
                error_log('All password variations failed for Hostinger database');
                throw new \RuntimeException('Could not connect to Hostinger database: ' . $lastException->getMessage());
            }
        }
        
        // Last resort: local development database (only if not on Hostinger)
        if (!$isHostinger) {
            $pdo = new PDO("mysql:host=127.0.0.1;dbname=mizaa_db", "root", "");
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return new PDOConnection($pdo);
        }
        
        // If we get here, we couldn't connect to any database
        throw new \RuntimeException('Could not connect to any database');
    }
} 