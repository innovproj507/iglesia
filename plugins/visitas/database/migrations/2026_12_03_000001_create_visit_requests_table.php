<?php

return new class(app(\Cms\Database\Connection::class)) extends \Cms\Database\Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE IF NOT EXISTS visit_requests (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            phone VARCHAR(50) NOT NULL,
            email VARCHAR(190) NULL,
            visit_date DATE NULL,
            adults TINYINT UNSIGNED NOT NULL DEFAULT 1,
            children TINYINT UNSIGNED NOT NULL DEFAULT 0,
            message TEXT NULL,
            locale VARCHAR(5) NOT NULL DEFAULT 'es',
            status VARCHAR(20) NOT NULL DEFAULT 'nueva',
            created_at DATETIME NOT NULL,
            contacted_at DATETIME NULL,
            KEY visit_requests_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function down(): void
    {
        $this->exec('DROP TABLE IF EXISTS visit_requests');
    }
};
