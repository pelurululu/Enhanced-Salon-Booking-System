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
                    email,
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

    // Retrieve one stylist, or null if the ID does not exist
    public function getStylistDetails($stylistId) {

        $sql = "SELECT
                    stylist_id,
                    name,
                    email,
                    calcom_account_id,
                    event_type_id
                FROM stylists
                WHERE stylist_id = ?";

        $stmt = mysqli_prepare($this->conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $stylistId);
        mysqli_stmt_execute($stmt);

        $stylist = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        return $stylist ?: null;
    }

    // Retrieve a stylist's open slots for a date through the middleware
    public function getAvailability($stylist, $date, BookingIntegrationMiddleware $middleware) {
        return $middleware->retrieveAvailability($stylist, $date);
    }
}

?>
