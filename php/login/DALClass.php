<?php
class DAL {

    private $host = "localhost";
    private $username = "root";
    private $pass = "";
    private $dbName = "trans_world";

    public function __construct($hostname = null, $username1 = null, $password = null, $dbName1 = null)
    {
        $this->host = $hostname ?? $this->host;
        $this->username = $username1 ?? $this->username;
        $this->pass = $password ?? $this->pass;
        $this->dbName = $dbName1 ?? $this->dbName;
    }

    private function connect()
    {
        $conn = new mysqli($this->host, $this->username, $this->pass, $this->dbName);
        if ($conn->connect_error) {
            throw new Exception("DB connection error: " . $conn->connect_error);
        }
        $conn->set_charset('utf8mb4');
        return $conn;
    }

    public function GetData($sql)
    {
        $conn = $this->connect();
        $result = $conn->query($sql);

        if ($result === false) {
            $err = $conn->error;
            $conn->close();
            throw new Exception("DB query error: " . $err);
        }

        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }

        $conn->close();
        return $data;
    }

    public function ExecuteQuery($sql)
    {
        $conn = $this->connect();
        $result = $conn->query($sql);

        if (!$result) {
            $err = $conn->error;
            $conn->close();
            throw new Exception("DB execute error: " . $err);
        }

        $conn->close();
    }

}





?>