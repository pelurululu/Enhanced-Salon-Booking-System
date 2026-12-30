<?php

require_once __DIR__ . '/Booking.php';

class BookingRepository
{
    private $conn;

    // Constructor: receive the database connection
    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Save booking information into the bookings table
    public function saveBooking(Booking $booking)
    {
        $bookingData = $booking->createBooking();

        $sql = "INSERT INTO bookings
            (
                calcom_booking_uid,
                customer_name,
                customer_email,
                customer_phone,
                appointment_date,
                start_time,
                end_time,
                stylist_id
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            throw new Exception(
                "Booking INSERT preparation failed: " .
                mysqli_error($this->conn)
            );
        }

        mysqli_stmt_bind_param(
            $stmt,
            "sssssssi",
            $bookingData['calcom_booking_uid'],
            $bookingData['customer_name'],
            $bookingData['customer_email'],
            $bookingData['customer_phone'],
            $bookingData['appointment_date'],
            $bookingData['start_time'],
            $bookingData['end_time'],
            $bookingData['stylist_id']
        );

        if (!mysqli_stmt_execute($stmt)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);

            throw new Exception("Booking INSERT failed: " . $error);
        }

        $bookingId = mysqli_insert_id($this->conn);
        mysqli_stmt_close($stmt);

        foreach ($booking->getBookingItems() as $item) {

            $sql = "INSERT INTO booking_items
                (booking_id, service_id, price_at_booking)
                VALUES (?, ?, ?)";

            $stmt = mysqli_prepare($this->conn, $sql);

            if (!$stmt) {
                throw new Exception(
                    "Booking item preparation failed: " .
                    mysqli_error($this->conn)
                );
            }

            mysqli_stmt_bind_param(
                $stmt,
                "iid",
                $bookingId,
                $item['service_id'],
                $item['price_at_booking']
            );

            if (!mysqli_stmt_execute($stmt)) {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);

                throw new Exception("Booking item INSERT failed: " . $error);
            }

            mysqli_stmt_close($stmt);
        }

        return $bookingId;
    }

    // Find a booking using its booking ID
    public function findBooking($booking_id)
    {
        $sql = "SELECT
                    b.*,
                    s.name AS stylist_name
                FROM bookings b
                INNER JOIN stylists s
                    ON b.stylist_id = s.stylist_id
                WHERE b.booking_id = ?";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, "i", $booking_id);

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        // Return false if booking does not exist
        if (mysqli_num_rows($result) === 0) {
            mysqli_stmt_close($stmt);
            return false;
        }

        // Retrieve booking information
        $booking = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        // Retrieve all services associated with the booking
        $sql = "SELECT
                    bi.booking_item_id,
                    bi.service_id,
                    s.service_name,
                    bi.price_at_booking
                FROM booking_items bi
<<<<<<< HEAD
                INNER JOIN services ss
                    ON bi.service_id = ss.service_id
=======
                INNER JOIN services s
                    ON bi.service_id = s.service_id
>>>>>>> origin/main
                WHERE bi.booking_id = ?";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, "i", $booking_id);

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        // Attach selected services to booking information
        $booking['booking_items'] = mysqli_fetch_all(
            $result,
            MYSQLI_ASSOC
        );

        mysqli_stmt_close($stmt);

        return $booking;
    }
}
<<<<<<< HEAD

?>
=======
>>>>>>> origin/main
