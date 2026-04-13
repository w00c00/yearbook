<?php
/**
 * SQLite数据库连接和初始化
 */

require_once __DIR__ . '/config.php';

class Database {
    private static $pdo = null;

    public static function getInstance() {
        if (self::$pdo === null) {
            self::init();
        }
        return self::$pdo;
    }

    private static function init() {
        $db_dir = dirname(DB_PATH);
        if (!is_dir($db_dir)) {
            mkdir($db_dir, 0755, true);
        }

        self::$pdo = new PDO('sqlite:' . DB_PATH);
        self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        self::createTables();
    }

    private static function createTables() {
        $pdo = self::$pdo;

        // 用户表
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password_hash TEXT NOT NULL,
                teacher_name_verify TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // 个人资料表
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS profiles (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL UNIQUE,
                birth_date TEXT,
                phone TEXT,
                wechat TEXT,
                wechat_qr TEXT,
                message TEXT,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ");

        // 管理员表
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admins (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password_hash TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // 设置表
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS settings (
                id INTEGER PRIMARY KEY,
                site_title TEXT DEFAULT '同学录',
                site_subtitle TEXT DEFAULT '2027届1班 · 同学录',
                verification_question TEXT DEFAULT '班主任姓名',
                verification_answer TEXT DEFAULT '赵鹤玲',
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // 如果没有设置，创建默认
        $stmt = $pdo->query("SELECT COUNT(*) FROM settings");
        if ($stmt->fetchColumn() == 0) {
            $pdo->prepare("INSERT INTO settings (id, site_title, site_subtitle, verification_question, verification_answer) VALUES (1, ?, ?, ?, ?)")
                ->execute([
                    '同学录 - 同仁市第三完全小学2027届1班',
                    '2027届1班 · 同学录',
                    '班主任姓名',
                    '赵鹤玲'
                ]);
        } else {
            // 迁移：添加新字段（如果不存在）
            try {
                $pdo->exec("ALTER TABLE settings ADD COLUMN site_subtitle TEXT DEFAULT '2027届1班 · 同学录'");
            } catch (Exception $e) {}
            try {
                $pdo->exec("ALTER TABLE settings ADD COLUMN verification_question TEXT DEFAULT '班主任姓名'");
            } catch (Exception $e) {}
            try {
                $pdo->exec("ALTER TABLE settings ADD COLUMN verification_answer TEXT DEFAULT '赵鹤玲'");
            } catch (Exception $e) {}
        }

        // 如果没有管理员，创建默认管理员 (admin / admin123)
        $stmt = $pdo->query("SELECT COUNT(*) FROM admins");
        if ($stmt->fetchColumn() == 0) {
            $hash = password_hash('admin123', PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)")
                ->execute(['admin', $hash]);
        }
    }
}

// 快捷函数
function db() {
    return Database::getInstance();
}
