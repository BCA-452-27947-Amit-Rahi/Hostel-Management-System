<?php

// Database configuration

class Database {

    private $host = "localhost";

    private $username = "root";

    private $password = "";

    private $dbname = "smart_hostel";

    private $conn;

    

    public function __construct() {

        $this->conn = new mysqli($this->host, $this->username, $this->password, $this->dbname);

        

        if ($this->conn->connect_error) {

            die("Connection failed: " . $this->conn->connect_error);

        }

    }

    

    public function getConnection() {

        return $this->conn;

    }

    

    public function query($sql) {

        return $this->conn->query($sql);

    }

    

    public function prepare($sql) {

        return $this->conn->prepare($sql);

    }

    

    public function escape($string) {

        return $this->conn->real_escape_string($string);

    }

    

    public function close() {

        $this->conn->close();

    }

}

?>

