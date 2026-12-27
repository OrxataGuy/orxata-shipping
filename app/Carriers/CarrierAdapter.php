<?php

namespace App\Carriers;

use App\Carriers\Data\CreatedShipment;
use App\Carriers\Data\CredentialField;
use App\Carriers\Data\PickupWindow;
use App\Carriers\Data\ShipmentDetails;
use App\Carriers\Data\TrackingEvent;
use App\Carriers\Exceptions\CarrierRejected;
use App\Carriers\Exceptions\CarrierUnavailable;
use App\Carriers\Exceptions\InvalidCredentials;
use App\Enums\ShipmentStatus;

/**
 * What the app needs from a carrier. Each adapter translates to and from its
 * carrier's formats, and turns its errors into the three common exceptions.
 *
 * Every method that talks to the carrier can throw InvalidCredentials (it does not
 * accept the credentials), CarrierRejected (it said no) or CarrierUnavailable (it
 * did not answer, so nobody knows whether it did what was asked).
 */
interface CarrierAdapter
{
    /**
     * @param  array<string, string>  $credentials  One value for each of credentialFields()
     */
    public function __construct(#[\SensitiveParameter] array $credentials);

    /**
     * What the user has to fill in to activate this carrier.
     *
     * @return list<CredentialField>
     */
    public static function credentialFields(): array;

    /**
     * Whether the carrier lets you cancel a shipment that is in this status.
     */
    public static function canCancel(ShipmentStatus $status): bool;

    /**
     * Try the credentials against the carrier, without creating anything.
     *
     * @throws InvalidCredentials|CarrierUnavailable
     */
    public function verifyCredentials(): void;

    /**
     * The price in cents, or null if the carrier does not say it in advance.
     *
     * @throws InvalidCredentials|CarrierRejected|CarrierUnavailable
     */
    public function quote(ShipmentDetails $details): ?int;

    /**
     * Register the shipment. It can cost the user money, so it must never be retried blindly.
     *
     * @param  string  $reference  Our id, to look the shipment up later with find()
     *
     * @throws InvalidCredentials|CarrierRejected|CarrierUnavailable
     */
    public function create(string $reference, ShipmentDetails $details): CreatedShipment;

    /**
     * Look up a shipment by our id: this is how we learn what happened after a create() without answer.
     * The price is null if the carrier does not say it here.
     *
     * @throws InvalidCredentials|CarrierUnavailable
     */
    public function find(string $reference): ?CreatedShipment;

    /**
     * The label to stick on the parcels, as a PDF.
     *
     * A carrier that only gives it when creating the shipment returns it in create()
     * and answers here with CarrierRejected.
     *
     * @throws InvalidCredentials|CarrierRejected|CarrierUnavailable
     */
    public function label(string $trackingNumber, ShipmentDetails $details): string;

    /**
     * Everything that has happened to the shipment, oldest first.
     *
     * @return list<TrackingEvent>
     *
     * @throws InvalidCredentials|CarrierRejected|CarrierUnavailable
     */
    public function track(string $trackingNumber): array;

    /**
     * @throws InvalidCredentials|CarrierRejected|CarrierUnavailable
     */
    public function cancel(string $trackingNumber): void;

    /**
     * Ask the carrier to collect the shipment at the sender's address.
     *
     * @return string The carrier's reference for the pickup
     *
     * @throws InvalidCredentials|CarrierRejected|CarrierUnavailable
     */
    public function requestPickup(string $trackingNumber, ShipmentDetails $details, PickupWindow $window): string;
}
