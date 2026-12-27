<script setup lang="ts" generic="Suggestion">
import { useDebounceFn } from '@vueuse/core';
import { computed, ref, shallowRef } from 'vue';
import { Input } from '@/components/ui/input';
import { t } from '@/i18n';

/*
 * A text field that proposes things while typing, and still accepts any text.
 * It follows the "combobox" pattern of the WAI-ARIA guide: the arrows move through
 * the list, Enter chooses, Escape closes, and nothing is chosen unless you ask.
 */

defineOptions({ inheritAttrs: false });

const text = defineModel<string>({ required: true });

const props = defineProps<{
    id: string;
    /** The name of the list, for screen readers. */
    listLabel: string;
    search: (text: string) => Promise<Suggestion[]>;
}>();

const emit = defineEmits<{ choose: [suggestion: Suggestion] }>();

defineSlots<{
    suggestion(props: { suggestion: Suggestion }): unknown;
    footer?(): unknown;
}>();

const suggestions = shallowRef<Suggestion[]>([]);
const highlighted = ref(-1);
const isOpen = computed(() => suggestions.value.length > 0);
const optionId = (position: number) => `${props.id}-option-${position}`;

let latestSearch = 0;

const close = () => {
    // Also discards the answers that are still on their way.
    latestSearch++;
    suggestions.value = [];
    highlighted.value = -1;
};

const load = async (search: number) => {
    const found = await props.search(text.value.trim());

    // Another key, or leaving the field, has made this answer useless.
    if (search === latestSearch) {
        suggestions.value = found;
        highlighted.value = -1;
    }
};

const loadAfterPause = useDebounceFn(load, 250);
const onInput = () => void loadAfterPause(++latestSearch);

const choose = (suggestion: Suggestion) => {
    close();
    emit('choose', suggestion);
};

const move = (step: 1 | -1) => {
    const total = suggestions.value.length;

    highlighted.value =
        highlighted.value === -1 && step === -1
            ? total - 1
            : (highlighted.value + step + total) % total;
};

const onKeydown = (event: KeyboardEvent) => {
    if (!isOpen.value || event.isComposing) {
        return;
    }

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        move(event.key === 'ArrowDown' ? 1 : -1);
    } else if (event.key === 'Enter' && highlighted.value !== -1) {
        // Without this, Enter would send the form.
        event.preventDefault();
        choose(suggestions.value[highlighted.value]);
    } else if (event.key === 'Escape') {
        event.preventDefault();
        close();
    }
};
</script>

<template>
    <div class="relative">
        <Input
            :id="id"
            v-model="text"
            v-bind="$attrs"
            type="text"
            role="combobox"
            autocomplete="off"
            aria-autocomplete="list"
            :aria-expanded="isOpen"
            :aria-controls="`${id}-list`"
            :aria-activedescendant="
                highlighted === -1 ? undefined : optionId(highlighted)
            "
            @input="onInput"
            @keydown="onKeydown"
            @blur="close"
        />

        <!-- "mousedown.prevent" keeps the focus in the field, so that the click arrives before the list closes. -->
        <div
            v-show="isOpen"
            class="absolute inset-x-0 top-full z-20 mt-1 overflow-hidden rounded-md border bg-popover text-popover-foreground shadow-md"
            @mousedown.prevent
        >
            <ul :id="`${id}-list`" role="listbox" :aria-label="listLabel">
                <li
                    v-for="(suggestion, position) in suggestions"
                    :id="optionId(position)"
                    :key="position"
                    role="option"
                    :aria-selected="position === highlighted"
                    class="flex min-h-11 cursor-pointer flex-col justify-center px-3 py-2 text-sm aria-selected:bg-accent aria-selected:text-accent-foreground"
                    @mousemove="highlighted = position"
                    @click="choose(suggestion)"
                >
                    <slot name="suggestion" :suggestion="suggestion" />
                </li>
            </ul>
            <slot name="footer" />
        </div>

        <p class="sr-only" aria-live="polite">
            {{
                isOpen ? t('common.suggestions', { n: suggestions.length }) : ''
            }}
        </p>
    </div>
</template>
