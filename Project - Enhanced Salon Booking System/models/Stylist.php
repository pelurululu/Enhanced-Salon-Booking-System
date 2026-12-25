<?php

class Stylist {

    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // Retrieve all stylists
    public function getAll() {

        $sql = "SELECT
                    stylist_id,
                    name,
                    calcom_account_id,
                    event_type_id
                FROM stylists
                ORDER BY stylist_id ASC";

        $result = mysqli_query($this->conn, $sql);

        if (!$result) {
            die("Error retrieving stylists: " . mysqli_error($this->conn));
        }

        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }
}

?>
