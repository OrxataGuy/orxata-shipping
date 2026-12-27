<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ShipmentPolicy
{
    /**
     * Somebody else's shipment answers 404: a 403 would confirm that it exists.
     */
    public function view(User $user, Shipment $shipment): Response
    {
        return $shipment->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, Shipment $shipment): Response
    {
        return $this->view($user, $shipment);
    }
}
