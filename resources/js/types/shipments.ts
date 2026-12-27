export type ShipmentStatus =
    | 'unconfirmed'
    | 'created'
    | 'picked_up'
    | 'in_transit'
    | 'delivered'
    | 'cancelled'
    | 'failed';

export type ShipmentSummary = {
    id: string;
    carrier: string;
    reference: string | null;
    status: ShipmentStatus;
    tracking_number: string | null;
    recipient_name: string;
    recipient_city: string;
    price_cents: number | null;
    created_at: string;
};

export type Address = {
    name: string;
    street: string;
    postal_code: string;
    city: string;
    country: Country;
    phone: string;
    email: string | null;
};

export type AddressSuggestion = {
    street: string;
    /** Null when the street has several: it depends on the number. */
    postal_code: string | null;
    city: string;
    has_number: boolean;
};

export type Country = 'ES' | 'PT' | 'FR';

export type ShipmentDetail = ShipmentSummary & {
    sender: Address;
    recipient: Address;
    parcels: number;
    weight_grams: number;
    pickup: {
        date: string;
        from: string;
        until: string;
        reference: string;
    } | null;
    events: { status: ShipmentStatus; occurred_at: string }[];
};
