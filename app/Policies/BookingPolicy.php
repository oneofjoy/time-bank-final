<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $this->teach($user, $booking) || $this->confirm($user, $booking);
    }

    public function teach(User $user, Booking $booking): bool
    {
        return $user->id === $booking->tutor_id;
    }

    public function confirm(User $user, Booking $booking): bool
    {
        return $user->id === $booking->learner_id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    public function viewMaterials(User $user, Booking $booking): bool
    {
        return $booking->status === BookingStatus::Cancelled
            ? $this->teach($user, $booking)
            : $this->view($user, $booking);
    }

    public function manageMaterials(User $user, Booking $booking): bool
    {
        return $this->teach($user, $booking) && in_array($booking->status, Booking::blockingStatuses(), true);
    }

    public function deleteMaterials(User $user, Booking $booking): bool
    {
        return $this->manageMaterials($user, $booking)
            || ($booking->status === BookingStatus::Cancelled && $this->teach($user, $booking));
    }
}
