<?php

namespace App\Policies;

use App\Models\CarrierConnection;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CarrierConnectionPolicy
{
    /**
     * Somebody else's connection answers 404: a 403 would confirm that it exists.
     */
    public function view(User $user, CarrierConnection $connection): Response
    {
        return $connection->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, CarrierConnection $connection): Response
    {
        return $this->view($user, $connection);
    }
}
