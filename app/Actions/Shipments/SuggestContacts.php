<?php

namespace App\Actions\Shipments;

use App\Carriers\Data\Address;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SuggestContacts
{
    private const int SHIPMENTS_TO_SEARCH = 500;

    private const int MAX_SUGGESTIONS = 5;

    /**
     * The people and companies of the user's own shipments whose name contains this text.
     *
     * There is no address book to maintain: the shipments already are one. The search
     * is done here and not in SQL to ignore accents without a database extension.
     *
     * @return Collection<int, Address>
     */
    public function handle(User $user, string $text): Collection
    {
        $wanted = $this->plain($text);

        return $user->shipments()
            ->latest('id')
            ->limit(self::SHIPMENTS_TO_SEARCH)
            ->get(['sender', 'recipient'])
            ->flatMap(fn (Shipment $shipment) => [$shipment->recipient, $shipment->sender])
            ->filter(fn (array $address) => str_contains($this->plain((string) $address['name']), $wanted))
            // The same person at the same place only once, with the latest phone and email.
            ->unique(fn (array $address) => $this->plain("{$address['name']}|{$address['street']}|{$address['postal_code']}"))
            ->take(self::MAX_SUGGESTIONS)
            ->map(fn (array $address) => Address::fromArray($address))
            ->values();
    }

    private function plain(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }
}
