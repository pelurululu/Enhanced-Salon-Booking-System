<?php

require_once __DIR__ . '/BookingException.php';
require_once __DIR__ . '/../models/Booking.php';

/**
 * The booking rules: who is free, who gets assigned, and the order of steps.
 *
 * It never contacts Cal.com or Brevo directly. It asks the middleware.
 */
class BookingService
{
    private Service $serviceModel;
    private Stylist $stylistModel;
    private BookingRepository $bookingRepository;
    private BookingIntegrationMiddleware $middleware;

    public function __construct(
        Service $serviceModel,
        Stylist $stylistModel,
        BookingRepository $bookingRepository,
        BookingIntegrationMiddleware $middleware
    ) {
        $this->serviceModel = $serviceModel;
        $this->stylistModel = $stylistModel;
        $this->bookingRepository = $bookingRepository;
        $this->middleware = $middleware;
    }

    /**
     * Find which stylists are free at each time on a date.
     *
     * @return array Start time => stylist IDs, e.g. ['10:00:00' => [1, 3]]
     */
    public function getAvailableStylists(string $date): array
    {
        $stylistIdsByTime = [];
        $calendarsChecked = 0;

        foreach ($this->stylistModel->getAll() as $stylist) {
            $slots = $this->stylistModel->getAvailability($stylist, $date, $this->middleware);

            if ($slots === null) {
                continue; // This calendar failed. Still show the other stylists.
            }

            $calendarsChecked++;

            foreach ($slots as $slot) {
                $stylistIdsByTime[$slot['start']][] = (int) $stylist['stylist_id'];
            }
        }

        if ($calendarsChecked === 0) {
            throw new BookingException('We cannot check availability right now. Please try again in a few minutes.');
        }

        ksort($stylistIdsByTime); // earliest time first

        return $stylistIdsByTime;
    }

    /**
     * Choose the stylist: the customer's choice, or a random free one for "auto".
     *
     * @return array ['stylist' => stylist row, 'slot' => ['start' => ..., 'end' => ...]]
     */
    public function assignStylist(string $date, string $startTime, string $choice): array
    {
        if ($choice === 'auto') {
            $candidates = $this->stylistModel->getAll();
            shuffle($candidates); // random order, so work is shared between stylists
        } else {
            $stylist = $this->stylistModel->getStylistDetails((int) $choice);

            if ($stylist === null) {
                throw new BookingException('The selected stylist does not exist.');
            }

            $candidates = [$stylist];
        }

        foreach ($candidates as $stylist) {
            $slot = $this->middleware->verifyAvailability($stylist, $date, $startTime);

            if ($slot !== null) {
                return ['stylist' => $stylist, 'slot' => $slot];
            }
        }

        throw new BookingException('That time is no longer available. Please choose another time or stylist.');
    }

    /**
     * Run the full booking: assign, reserve in Cal.com, save in MySQL, send emails.
     *
     * @return array Details for the confirmation page
     */
    public function bookAppointment(array $request): array
    {
        $selectedServices = $this->findSelectedServices($request['service_ids']);

        $assignment = $this->assignStylist(
            $request['appointment_date'],
            $request['start_time'],
            $request['stylist_id']
        );
        $stylist = $assignment['stylist'];

        $booking = new Booking(
            $request['customer_name'],
            $request['customer_email'],
            $request['customer_phone'],
            $request['appointment_date'],
            $request['start_time'],
            $assignment['slot']['end'],
            (int) $stylist['stylist_id']
        );

        foreach ($selectedServices as $service) {
            $booking->addBookingItem((int) $service['service_id'], (float) $service['price']);
        }

        // The order matters: reserve first, save second, email last.
        $this->middleware->createAppointment($stylist, $booking);
        $bookingId = $this->middleware->saveBookingRecord($stylist, $booking);

        $details = $this->bookingRepository->findBooking($bookingId);
        $details['services'] = implode(', ', array_column($details['booking_items'], 'service_name'));
        $details['total_price'] = array_sum(array_column($details['booking_items'], 'price_at_booking'));
        $details['email_status'] = $this->middleware->triggerNotification($details);

        return $details;
    }

    /**
     * Get the selected services from the database. Prices always come from the
     * database, never from the browser, because a customer can edit the page.
     */
    private function findSelectedServices(array $serviceIds): array
    {
        $servicesById = array_column($this->serviceModel->getAll(), null, 'service_id');
        $selected = [];

        foreach (array_unique($serviceIds) as $serviceId) {
            if (!isset($servicesById[$serviceId])) {
                throw new BookingException('One or more selected services do not exist.');
            }

            $selected[] = $servicesById[$serviceId];
        }

        return $selected;
    }
}
