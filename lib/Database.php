<?php
class Database {
    private static $pdo = null;
    public static function getConnection() {
        if (self::$pdo === null) {
            $cfg = require __DIR__ . '/../config/config.php';
            date_default_timezone_set($cfg['timezone']);
            
            $dbType = $cfg['db_type'] ?? 'mysql';
            
            if ($dbType === 'mysql') {
                // MySQL/MariaDB connection
                $host = $cfg['db_host'] ?? 'localhost';
                $dbname = $cfg['db_name'] ?? 'serviteca';
                $user = $cfg['db_user'] ?? 'root';
                $pass = $cfg['db_pass'] ?? '';
                $charset = $cfg['db_charset'] ?? 'utf8mb4';
                
                $dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ];
                
                try {
                    self::$pdo = new PDO($dsn, $user, $pass, $options);
                } catch (PDOException $e) {
                    // Si la base de datos no existe, intentar crearla
                    if ($e->getCode() == 1049) {
                        try {
                            $pdoTemp = new PDO("mysql:host={$host};charset={$charset}", $user, $pass, $options);
                            $pdoTemp->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                            self::$pdo = new PDO($dsn, $user, $pass, $options);
                            self::initialize();
                        } catch (PDOException $e2) {
                            throw new Exception("Error creating database: " . $e2->getMessage());
                        }
                    } else {
                        throw $e;
                    }
                }
            } else {
                // SQLite connection (backward compatibility)
                $dbPath = $cfg['sqlite_path'];
                $firstCreate = !file_exists($dbPath);
                self::$pdo = new PDO('sqlite:' . $dbPath);
                self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$pdo->exec('PRAGMA foreign_keys = ON;');
                if ($firstCreate) {
                    self::initialize();
                }
            }
        }
        return self::$pdo;
    }
    private static function initialize() {
        $pdo = self::$pdo;
        $cfg = require __DIR__ . '/../config/config.php';
        $dbType = $cfg['db_type'] ?? 'mysql';
        
        if ($dbType === 'mysql') {
            $schema = file_get_contents(__DIR__ . '/../db/schema_mysql.sql');
        } else {
            $schema = file_get_contents(__DIR__ . '/../db/schema.sql');
        }
        
        if ($schema) {
            $pdo->exec($schema);
        }
        
        $seed = $dbType === 'mysql' 
            ? file_get_contents(__DIR__ . '/../db/seed_mysql.sql')
            : file_get_contents(__DIR__ . '/../db/seed.sql');
            
        if (trim($seed)) { 
            $pdo->exec($seed); 
        }
    }
}
