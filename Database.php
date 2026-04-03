<?php
/**
 * NEON-X E-Commerce - Database Connection Class
 * Using PDO for secure database operations
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'neon_x_ecommerce';
    private $user = 'root';
    private $pass = '';
    private $pdo = null;
    private $error = null;

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $this->connect();
    }

    /**
     * Connect to database using PDO
     */
    private function connect() {
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=UTF8MB4";
            
            $this->pdo = new PDO(
                $dsn,
                $this->user,
                $this->pass,
                array(
                    PDO::ATTR_PERSISTENT => false,
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES UTF8MB4"
                )
            );
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            die("Database Connection Error: " . $this->error);
        }
    }

    /**
     * Execute SELECT query
     */
    public function query($sql) {
        try {
            return $this->pdo->prepare($sql);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    /**
     * Execute prepared statement
     */
    public function execute($stmt, $params = []) {
        try {
            return $stmt->execute($params);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    /**
     * Insert data
     */
    public function insert($table, $data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        
        $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array_values($data));
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    /**
     * Update data
     */
    public function update($table, $data, $where) {
        $set = implode(', ', array_map(fn($key) => "$key = ?", array_keys($data)));
        
        // Parse where clause
        $whereConditions = [];
        foreach ($where as $key => $value) {
            $whereConditions[] = "$key = ?";
        }
        $whereClause = implode(' AND ', $whereConditions);
        
        $sql = "UPDATE $table SET $set WHERE $whereClause";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $params = array_merge(array_values($data), array_values($where));
            return $stmt->execute($params);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    /**
     * Delete data
     */
    public function delete($table, $where) {
        $whereConditions = [];
        foreach ($where as $key => $value) {
            $whereConditions[] = "$key = ?";
        }
        $whereClause = implode(' AND ', $whereConditions);
        
        $sql = "DELETE FROM $table WHERE $whereClause LIMIT 1";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute(array_values($where));
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    /**
     * Get single row
     */
    public function getRow($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    /**
     * Get all rows
     */
    public function getAll($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    /**
     * Count records
     */
    public function count($table, $where = null) {
        $sql = "SELECT COUNT(*) as count FROM $table";
        
        if ($where) {
            $whereConditions = [];
            foreach ($where as $key => $value) {
                $whereConditions[] = "$key = ?";
            }
            $sql .= " WHERE " . implode(' AND ', $whereConditions);
            return $this->getRow($sql, array_values($where))['count'];
        }
        
        return $this->getRow($sql)['count'];
    }

    /**
     * Check if record exists
     */
    public function exists($table, $where) {
        return $this->count($table, $where) > 0;
    }

    /**
     * Get last error
     */
    public function getError() {
        return $this->error;
    }

    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public function commit() {
        return $this->pdo->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback() {
        return $this->pdo->rollBack();
    }

    /**
     * Close connection
     */
    public function close() {
        $this->pdo = null;
    }

    /**
     * Get PDO instance
     */
    public function getConnection() {
        return $this->pdo;
    }
}
?>
