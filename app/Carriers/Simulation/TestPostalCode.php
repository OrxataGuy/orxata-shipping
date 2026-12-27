<?php

namespace App\Carriers\Simulation;

/**
 * Recipient postal codes that make a fictional carrier fail, like a payment
 * gateway's test cards. No real Spanish postal code starts with 99.
 */
enum TestPostalCode: string
{
    /** The carrier does not answer and has registered nothing. */
    case ServiceDown = '99901';

    /** The carrier registers the shipment, but its answer never arrives. */
    case AnswerLost = '99902';

    /** The shipment ends up not being delivered. */
    case DeliveryFails = '99903';
}
