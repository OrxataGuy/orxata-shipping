<?php

namespace App\Actions\Shipments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SuggestAddresses
{
    /** The address search of CartoCiudad, from the Spanish National Geographic Institute. Free and without a key. */
    private const string URL = 'https://www.cartociudad.es/geocoder/api/geocoder/candidates';

    /** Everything it can find that is not a street or a door. */
    private const string LEAVE_OUT = 'municipio,poblacion,provincia,comunidad autonoma,toponimo,ngbe,codpost,refcatastral,expendeduria,punto_recarga_electrica';

    private const int MAX_SUGGESTIONS = 5;

    /** Words that are not capitalised inside a street name. */
    private const array SMALL_WORDS = ['De', 'Del', 'La', 'Las', 'Los', 'El', 'Els', 'Les', 'Y', 'I', 'E', 'En', 'A', 'Da', 'Do'];

    /**
     * Spanish addresses that look like what the user is typing.
     *
     * It is only a help to fill in the form: if the service fails there are no
     * suggestions, and the address is written by hand.
     *
     * @return Collection<int, array{street: string, postal_code: string|null, city: string, has_number: bool}>
     */
    public function handle(string $text): Collection
    {
        try {
            $found = Http::connectTimeout(2)->timeout(4)
                ->get(self::URL, ['q' => $text, 'limit' => 10, 'no_process' => self::LEAVE_OUT])
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException) {
            // Without the exception: its message has the address that was being typed.
            Log::warning('CartoCiudad did not answer.');

            return new Collection;
        }

        return collect(is_array($found) ? $found : [])
            ->filter(fn (mixed $place) => is_array($place) && filled($place['address'] ?? null) && filled($place['muni'] ?? null))
            ->map(fn (array $place) => [
                'street' => $this->street($place['address'], (string) ($place['tip_via'] ?? '')),
                'postal_code' => $this->postalCode($place['postalCode'] ?? null),
                'city' => (string) ($place['poblacion'] ?? $place['muni']),
                'has_number' => filled($place['portalNumber'] ?? null),
            ])
            ->unique()
            ->take(self::MAX_SUGGESTIONS)
            ->values();
    }

    /**
     * "CALLE COLÓN 12, València" => "Calle Colón 12".
     */
    private function street(string $address, string $type): string
    {
        // The town goes after a comma, or in brackets.
        $street = str_replace('"', "'", Str::before(Str::before($address, ', '), ' ('));

        // It repeats the type when the name already has it: "GRAN VIA GRAN VIA 27".
        if ($type !== '' && str_starts_with($street, "{$type} {$type} ")) {
            $street = Str::after($street, "{$type} ");
        }

        $words = explode(' ', Str::title($street));

        foreach ($words as $position => $word) {
            // After a number it is the letter of the door: "12 A".
            if ($position > 0 && ! is_numeric($words[$position - 1]) && in_array($word, self::SMALL_WORDS, true)) {
                $words[$position] = Str::lower($word);
            }
        }

        // "D'hebron" => "d'Hebron"
        return (string) preg_replace_callback(
            "/\b([DL])'(\p{L})/u",
            fn (array $match) => Str::lower($match[1])."'".Str::upper($match[2]),
            implode(' ', $words),
        );
    }

    /**
     * A long street has several, all in the same text. Without a number we cannot know which one it is.
     */
    private function postalCode(mixed $postalCode): ?string
    {
        return is_string($postalCode) && preg_match('/^\d{5}$/', $postalCode) ? $postalCode : null;
    }
}
