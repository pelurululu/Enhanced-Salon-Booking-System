<?php

class Admin
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public function findByUsername($username)
    {
        $stmt = mysqli_prepare(
            $this->conn,
            "SELECT admin_id, username, password_hash FROM admins WHERE username = ?"
        );
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        return $admin;
    }
}
