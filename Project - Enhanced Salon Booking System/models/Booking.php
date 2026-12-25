
<?php

class Booking
{
    // Booking properties based on the class diagram
    private $booking_id;
    private $calcom_booking_uid;
    private $customer_name;
    private $customer_email;
    private $customer_phone;
    private $appointment_date;
    private $start_time;
    private $end_time;
    private $stylist_id;

    // Store selected services belonging to this booking
    private $bookingItems = [];

    // Constructor: initialize booking details
    public function __construct(
        $customer_name = '',
        $customer_email = '',
        $customer_phone = '',
        $appointment_date = '',
        $start_time = '',
        $end_time = '',
        $stylist_id = 0
    ) {
        $this->customer_name = $customer_name;
        $this->customer_email = $customer_email;
        $this->customer_phone = $customer_phone;
        $this->appointment_date = $appointment_date;
        $this->start_time = $start_time;
        $this->end_time = $end_time;
        $this->stylist_id = $stylist_id;
    }

    // Set booking ID after the booking is saved
    public function setBookingId($booking_id)
    {
        $this->booking_id = $booking_id;
    }

    // Set Cal.com booking UID
    public function setCalcomBookingUid($uid)
    {
        $this->calcom_booking_uid = $uid;
    }

    // Add a selected salon service to the booking
    public function addBookingItem($service_id, $price)
    {
        $this->bookingItems[] = [
            'service_id' => $service_id,
            'price_at_booking' => $price
        ];
    }

    // Return all selected booking items
    public function getBookingItems()
    {
        return $this->bookingItems;
    }

    // Create booking data for database insertion
    public function createBooking()
    {
        return [
            'calcom_booking_uid' => $this->calcom_booking_uid,
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'customer_phone' => $this->customer_phone,
            'appointment_date' => $this->appointment_date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'stylist_id' => $this->stylist_id
        ];
    }

    // Retrieve complete booking details
    public function getBookingDetails()
    {
        return [
            'booking_id' => $this->booking_id,
            'calcom_booking_uid' => $this->calcom_booking_uid,
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'customer_phone' => $this->customer_phone,
            'appointment_date' => $this->appointment_date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'stylist_id' => $this->stylist_id,
            'booking_items' => $this->bookingItems
        ];
    }
}

?>
