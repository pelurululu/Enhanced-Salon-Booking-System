<?php

require_once __DIR__ . '/../config/db_connect.php';

class Service
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Retrieve all services
    public function getAll()
    {
        $sql = "SELECT * FROM salon_services ORDER BY service_id ASC";
        $result = mysqli_query($this->conn, $sql);

        if (!$result) {
            die("Error retrieving services: " . mysqli_error($this->conn));
        }

        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }

    // Add a new service
    public function create($service_name, $description, $price)
    {
        $sql = "INSERT INTO salon_services
                (service_name, description, price)
                VALUES (?, ?, ?)";

        $stmt = mysqli_prepare($this->conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "ssd",
            $service_name,
            $description,
            $price
        );

        return mysqli_stmt_execute($stmt);
    }

    // Update an existing service
    public function update($service_id, $service_name, $description, $price)
    {
        $sql = "UPDATE salon_services
                SET service_name = ?, description = ?, price = ?
                WHERE service_id = ?";

        $stmt = mysqli_prepare($this->conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "ssdi",
            $service_name,
            $description,
            $price,
            $service_id
        );

        return mysqli_stmt_execute($stmt);
    }

    // Delete a service
    public function delete($service_id)
    {
        $sql = "DELETE FROM salon_services WHERE service_id = ?";

        $stmt = mysqli_prepare($this->conn, $sql);

        mysqli_stmt_bind_param($stmt, "i", $service_id);

        return mysqli_stmt_execute($stmt);
    }
}

?>

