<?php

return new class(app(\Cms\Database\Connection::class)) extends \Cms\Database\Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE IF NOT EXISTS step_requests (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            type VARCHAR(40) NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NULL,
            email VARCHAR(190) NULL,
            phone VARCHAR(50) NULL,
            follow_up TINYINT(1) NULL,
            options TEXT NULL,
            message TEXT NULL,
            locale VARCHAR(5) NOT NULL DEFAULT 'es',
            status VARCHAR(20) NOT NULL DEFAULT 'nueva',
            created_at DATETIME NOT NULL,
            contacted_at DATETIME NULL,
            KEY step_requests_type_status (type, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function down(): void
    {
        $this->exec('DROP TABLE IF EXISTS step_requests');
    }
};
