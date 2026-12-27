<?php

namespace App\Http\Controllers;

use App\Actions\Shipments\SuggestAddresses;
use App\Actions\Shipments\SuggestContacts;
use App\Carriers\Data\Address;
use App\Http\Requests\Shipments\SuggestionRequest;
use Illuminate\Http\JsonResponse;

/**
 * What the shipment form proposes while typing. They are POST requests so that the
 * names and addresses do not end up in the server's log of visited URLs.
 */
class SuggestionController extends Controller
{
    public function contacts(SuggestionRequest $request, SuggestContacts $suggest): JsonResponse
    {
        return new JsonResponse([
            'contacts' => $suggest->handle($request->user(), $request->text())->map(fn (Address $contact) => $contact->toArray()),
        ]);
    }

    public function addresses(SuggestionRequest $request, SuggestAddresses $suggest): JsonResponse
    {
        return new JsonResponse(['addresses' => $suggest->handle($request->text())]);
    }
}
