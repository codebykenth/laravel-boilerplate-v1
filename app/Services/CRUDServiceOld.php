<?php

namespace App\Services;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CRUDServiceOld
{
    // This class is a placeholder for the old CRUDService implementation.

    // Whitelisted tables for all CRUD operations
    private const ALLOWED_TABLES = ['users', 'posts'];
    // Whitelisted columns for each table
    private const ALLOWED_COLUMNS = [
        'users' => ['name', 'email', 'password', 'created_at', 'updated_at', 'profile_picture_url'],
        'posts' => ['title', 'content', 'user_id', 'created_at', 'updated_at']
    ];

    // Instance properties for allowed tables and columns
    private $allowedTables, $allowedColumns;

    // Initialize allowed tables and columns from constants
    public function __construct()
    {
        $this->allowedTables = self::ALLOWED_TABLES;
        $this->allowedColumns = self::ALLOWED_COLUMNS;
    }

    /**
     * Get all records from database
     * @param string $tableName - Table name inside database
     * @throws \InvalidArgumentException
     * @return array|null - Return all records from table
     */
    public function getAllRecord(string $tableName)
    {
        // Validate table name
        if (!in_array($tableName, $this->allowedTables))
            throw new InvalidArgumentException('Invalid table name');
        // Select all records from the table
        $users = DB::select("SELECT * FROM {$tableName}");
        return $users ?? null;
    }

    /**
     * Summary of getRecordById
     * @param string $tableName - Table name inside database
     * @param int $id - Id of resource
     * @throws \InvalidArgumentException
     * @return object|null - Return the record found in table
     */
    public function getRecordById(string $tableName, int $id)
    {
        // Validate table name
        if (!in_array($tableName, $this->allowedTables))
            throw new InvalidArgumentException('Invalid table name');
        // Select record by id using parameter binding
        $user = DB::select(
            "SELECT * FROM {$tableName} WHERE id = :id",
            ['id' => $id]
        );
        return $user[0] ?? null;
    }

    /**
     * Create new record in database
     * @param string $tableName - Table name inside database
     * @param array $data - Data from request
     * @throws \InvalidArgumentException
     */
    public function createRecord(string $tableName, array $data)
    {
        // Validate table name
        if (!in_array($tableName, $this->allowedTables)) {
            throw new InvalidArgumentException('Invalid table name');
        }
        // Filter only allowed columns for this table
        $allowedColumns = $this->allowedColumns[$tableName];
        $data = array_intersect_key($data, array_flip($allowedColumns));
        // Prepare columns and placeholders for SQL
        $columns = array_keys($data);
        $placeholders = array_map(fn($col) => ":$col", $columns);
        // Build and execute insert query
        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $tableName,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );
        DB::insert($sql, $data);
        // Get last inserted id
        $id = DB::getPdo()->lastInsertId();
        // Return the newly created record
        return $this->getRecordById($tableName, $id);
    }

    /**
     * Update record from database
     * @param string $tableName - Table name inside database
     * @param int $id - Id of resource
     * @param array $data - Data from request
     * @throws \InvalidArgumentException
     */
    public function updateRecord(string $tableName, int $id, array $data)
    {
        // Validate table name
        if (!in_array($tableName, $this->allowedTables)) {
            throw new InvalidArgumentException('Invalid table name');
        }
        // Filter only allowed columns for this table
        $allowedColumns = $this->allowedColumns[$tableName];
        $data = array_intersect_key($data, array_flip($allowedColumns));
        // If no valid data, return false
        if (empty($data)) {
            return false; // Nothing to update
        }
        // Build set clauses and bindings for SQL
        $setClauses = [];
        $bindings = [];
        foreach ($data as $column => $value) {
            $setClauses[] = "{$column} = :{$column}";
            $bindings[$column] = $value;
        }
        $bindings['id'] = $id;
        // Build and execute update query
        $sql = sprintf(
            "UPDATE %s SET %s WHERE id = :id",
            $tableName,
            implode(', ', $setClauses)
        );
        $affected = DB::update($sql, $bindings);
        // Return updated record if successful
        if ($affected) {
            return $this->getRecordById($tableName, $id);
        }
        return null;
    }

    /**
     * Delete record in database
     * @param string $tableName - Table name inside database
     * @param int $id - Id of resource
     * @return void
     */
    public function deleteRecord(string $tableName, int $id)
    {
        // Validate table name
        if (!in_array($tableName, $this->allowedTables)) {
            throw new InvalidArgumentException('Invalid table name');
        }
        // Delete record by id using parameter binding
        DB::delete("DELETE FROM {$tableName} WHERE id = :id", [
            'id' => $id
        ]);
    }

     // Other methods
    // public function getAllRecord($tableName) {
    //     $users = DB::select("SELECT * FROM {$tableName}");
    // }

    // public function getRecordById($tableName, $id) {
    //     DB::select("SELECT * FROM {$tableName} WHERE id = :id", ['id' => $id]);
    // }

    // public function createRecord() {
    // DB::insert(
    //     'INSERT INTO users (name, email, password, created_at, updated_at) VALUES (:name, :email, :password, :created_at, :updated_at)',
    //     [
    //         'name' => $data['name'],
    //         'email' => $data['email'],
    //         'password' => bcrypt($data['password']),
    //         'created_at' => now(),
    //         'updated_at' => now()
    //     ]
    // );
    // $id = DB::getPdo()->lastInsertId();
    // $user = DB::select('SELECT * FROM users WHERE id = :id', ['id' => $id]);
    // }

    // public function deleteRecord(int $id) {
    //     DB::delete('DELETE FROM users WHERE id = :id', ['id' => $id]);
    // }
}