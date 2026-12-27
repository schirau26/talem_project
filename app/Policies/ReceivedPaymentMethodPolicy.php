<?php

namespace App\Policies;

use App\Models\ReceivedPaymentMethod;
use App\Models\User;

class ReceivedPaymentMethodPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ReceivedPaymentMethod $receivedPaymentMethod): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, ReceivedPaymentMethod $receivedPaymentMethod): bool
    {
        return true;
    }

    public function delete(User $user, ReceivedPaymentMethod $receivedPaymentMethod): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }

    public function restore(User $user, ReceivedPaymentMethod $receivedPaymentMethod): bool
    {
        return false;
    }

    public function forceDelete(User $user, ReceivedPaymentMethod $receivedPaymentMethod): bool
    {
        return false;
    }
}
