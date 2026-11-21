<?php
declare(strict_types=1);
final class Database {
    private static ?PDO $pdo = null;
    public static function connection(): PDO {
        if (self::$pdo === null) { $cfg=require __DIR__.'/../config/database.php'; self::$pdo=new PDO($cfg['dsn'],$cfg['username'],$cfg['password'],$cfg['options']); }
        return self::$pdo;
    }
    private function __construct() {}
}
