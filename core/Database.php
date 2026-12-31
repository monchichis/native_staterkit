<?php
/**
 * Database Wrapper Class
 * Compatible with PHP 7.4 - 8.2+
 * Uses mysqli with prepared statements for security.
 */

class Database {
    private $host;
    private $username;
    private $password;
    private $database;
    private $connection;

    public function __construct($host, $username, $password, $database) {
        $this->host = $host;
        $this->username = $username;
        $this->password = $password;
        $this->database = $database;

        $this->connect();
    }

    private function connect() {
        try {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $this->connection = new mysqli($this->host, $this->username, $this->password, $this->database);
            $this->connection->set_charset("utf8mb4");
        } catch (mysqli_sql_exception $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            throw new Exception("Database connection failed.");
        }
    }

    public function getConnection() {
        return $this->connection;
    }

    /**
     * Validate and quote a SQL identifier (table or column name)
     */
    private function quoteIdentifier($identifier) {
        $clean = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$identifier);
        if ($clean === '') {
            throw new InvalidArgumentException("Invalid SQL identifier.");
        }
        return "`{$clean}`";
    }

    /**
     * Execute a query with optional parameters (Prepared Statement)
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);

            if ($stmt === false) {
                throw new Exception("Prepare failed: " . $this->connection->error);
            }

            if (!empty($params)) {
                $types = "";
                $values = [];

                foreach ($params as $param) {
                    if (is_int($param)) {
                        $types .= "i";
                    } elseif (is_float($param)) {
                        $types .= "d";
                    } else {
                        $types .= "s";
                    }
                    $values[] = $param;
                }

                $stmt->bind_param($types, ...$values);
            }

            $stmt->execute();
            return $stmt;
        } catch (Throwable $e) {
            error_log("Database Query Error: " . $e->getMessage() . " | SQL: " . $sql);
            throw new Exception("A database error occurred.");
        }
    }

    /**
     * Fetch all rows as an associative array
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        $result = $stmt->get_result();
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $result->free();
        }
        $stmt->close();
        return $data;
    }

    /**
     * Fetch a single row as an associative array
     */
    public function fetchRow($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        if ($result) {
            $result->free();
        }
        $stmt->close();
        return $row;
    }

    /**
     * Insert data and return the last inserted ID
     */
    public function insert($table, $data) {
        $quotedTable = $this->quoteIdentifier($table);
        $quotedCols = array_map([$this, 'quoteIdentifier'], array_keys($data));
        $columns = implode(", ", $quotedCols);
        $placeholders = implode(", ", array_fill(0, count($data), "?"));

        $sql = "INSERT INTO {$quotedTable} ({$columns}) VALUES ({$placeholders})";
        $params = array_values($data);

        $stmt = $this->query($sql, $params);
        $insertId = $this->connection->insert_id;
        $stmt->close();

        return $insertId;
    }

    /**
     * Update data in the database
     */
    public function update($table, $data, $where, $whereParams = []) {
        $quotedTable = $this->quoteIdentifier($table);
        $setParts = [];
        $params = [];

        foreach ($data as $col => $val) {
            $setParts[] = $this->quoteIdentifier($col) . " = ?";
            $params[] = $val;
        }
        $set = implode(", ", $setParts);

        $sql = "UPDATE {$quotedTable} SET {$set} WHERE {$where}";
        $params = array_merge($params, $whereParams);

        $stmt = $this->query($sql, $params);
        $affectedRows = $stmt->affected_rows;
        $stmt->close();

        return $affectedRows;
    }

    /**
     * Delete data from the database
     */
    public function delete($table, $where, $params = []) {
        $quotedTable = $this->quoteIdentifier($table);
        $sql = "DELETE FROM {$quotedTable} WHERE {$where}";
        $stmt = $this->query($sql, $params);
        $affectedRows = $stmt->affected_rows;
        $stmt->close();

        return $affectedRows;
    }

    /**
     * Escape string manually (Use sparingly, prefer prepared statements)
     */
    public function escape($string) {
        return $this->connection->real_escape_string((string)$string);
    }
}
