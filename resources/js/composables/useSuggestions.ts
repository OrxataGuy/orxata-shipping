import { useHttp } from '@inertiajs/vue3';
import { addresses, contacts } from '@/routes/suggestions';
import type { Address, AddressSuggestion } from '@/types';

/**
 * What the server proposes for a text. A suggestion is only a help, so any
 * failure (no network, too many requests...) is the same as having none.
 */
export function useSuggestions() {
    const http = useHttp<
        { text: string },
        { contacts?: Address[]; addresses?: AddressSuggestion[] }
    >({ text: '' });

    const ask = async (
        route: ReturnType<typeof contacts> | ReturnType<typeof addresses>,
        text: string,
    ) => {
        http.text = text;

        try {
            return await http.submit(route);
        } catch {
            return undefined;
        }
    };

    return {
        searchContacts: async (text: string) =>
            text === '' ? [] : ((await ask(contacts(), text))?.contacts ?? []),

        // With fewer letters the answers are streets chosen at random.
        searchAddresses: async (text: string) =>
            text.length < 5
                ? []
                : ((await ask(addresses(), text))?.addresses ?? []),
    };
}
