<?php
namespace Controller\Config;

use Exception;
use PDO;
use PDOException;

class Database
{
    private ?PDO $connection = null;
    
    private function getConnection()
    {
        if($this->connection === null) {
            $connectionString = 
                "odbc:Driver={SQL Anywhere 17};" .
                "HOST={$_ENV["HOST"]}:{$_ENV["PORT"]};" .
                "DBN={$_ENV["DBN"]};" .
                "UID={$_ENV["UID"]};" .
                "PWD={$_ENV["PWD"]};" .
                "ServerName={$_ENV["SERVER"]};" .
                "CharSet={$_ENV["CHARSET"]};" .
                "ConnectionPool=NO;" .
                "IDLE=1";

            try {
                $this->connection = new PDO(
                    dsn: $connectionString,
                    options: [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]);

            } catch (Exception) {
                throw new Exception("Falha de conexão com o banco de dados.");
            }
        }

        return $this->connection;
    }

    private function closeConnection()
    {
        $this->connection = null;
    }

    private function prepareStatement(string $query, array $bindParams)
    {
        $stmt = $this->getConnection()->prepare($query);
        $stmt->execute($bindParams);

        return $stmt;
    }

    public function fetchAssoc(string $query): array
    {
        return ($this->getConnection()->query($query))->fetchAll();
        
    }

    public function fetchPreparedAssoc(string $query, array $bindParams): array
    {
        try {
            return ($this->prepareStatement($query, $bindParams))->fetchAll();

        } catch (\Throwable $th) {
            throw $th;

        } finally {
            $this->closeConnection();
        }
    }

    public function updateOrInsertPrepared(string $query, array $bindParams): bool
    {
        try {
            return ($this->prepareStatement($query, $bindParams))->rowCount() > 0;

        } catch (\Throwable $th) {
            throw $th;

        } finally {
            $this->closeConnection();
        }
    }
}