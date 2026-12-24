<?php

class Database {
    private string $host = 'localhost';
    private string $db_name = 'globetrek_db';
    private string $username = 'root';
    private string $password = '';
    private ?PDO $conn = null;

    /**
     * Get the database connection using PDO.
     *
     * @return PDO|null
     * @throws PDOException
     */
    public function getConnection(): ?PDO {
        if ($this->conn !== null) {
            return $this->conn;
        }

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $exception) {
            throw new PDOException("Database connection error: " . $exception->getMessage(), (int)$exception->getCode());
        }

        return $this->conn;
    }
}
