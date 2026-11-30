<script setup lang="ts">
import { search } from '@/actions/App/Http/Controllers/ApplicantController';
import FormError from '@/components/FormError.vue';
import { inputClass, mutedClass } from '@/lib/ui';
import { applicantFieldError, type ApplicantChoice } from '@/types/tracker';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    modelValue: ApplicantChoice[];
    errors?: object;
}>();

const emit = defineEmits<{
    'update:modelValue': [ApplicantChoice[]];
}>();

const query = ref('');
const matches = ref<Array<{ id: number; name: string }>>([]);
const open = ref(false);
const loading = ref(false);
const root = ref<HTMLElement | null>(null);
let timer: ReturnType<typeof setTimeout> | undefined;
let controller: AbortController | undefined;

const trimmed = computed(() => query.value.trim());
const error = computed(() =>
    props.errors === undefined ? undefined : applicantFieldError(props.errors),
);
const selectedIds = computed(
    () =>
        new Set(
            props.modelValue.flatMap((item) =>
                item.id === null ? [] : [item.id],
            ),
        ),
);
const visibleMatches = computed(() =>
    matches.value.filter((match) => !selectedIds.value.has(match.id)),
);
const exactMatch = computed(() =>
    matches.value.find((match) => sameName(match.name, trimmed.value)),
);
const alreadySelected = computed(() =>
    props.modelValue.some((item) => sameName(item.name, trimmed.value)),
);
const canAdd = computed(
    () =>
        trimmed.value !== '' &&
        trimmed.value.length <= 255 &&
        exactMatch.value === undefined &&
        !alreadySelected.value,
);

watch(query, (value) => {
    if (timer !== undefined) {
        clearTimeout(timer);
    }

    controller?.abort();
    const term = value.trim();

    if (term === '') {
        matches.value = [];
        open.value = false;
        loading.value = false;

        return;
    }

    open.value = true;
    timer = setTimeout(() => {
        void lookup(term);
    }, 200);
});

onMounted(() => {
    document.addEventListener('pointerdown', onPointerDown);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onPointerDown);

    if (timer !== undefined) {
        clearTimeout(timer);
    }

    controller?.abort();
});

function sameName(left: string, right: string): boolean {
    return (
        left.localeCompare(right, undefined, { sensitivity: 'accent' }) === 0
    );
}

async function lookup(term: string): Promise<void> {
    const current = new AbortController();
    controller = current;
    loading.value = true;

    try {
        const response = await fetch(search.url({ query: { q: term } }), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            signal: current.signal,
        });

        if (!response.ok) {
            matches.value = [];

            return;
        }

        const data = (await response.json()) as {
            applicants?: Array<{ id: number; name: string }>;
        };
        matches.value = Array.isArray(data.applicants) ? data.applicants : [];
    } catch (error) {
        if (error instanceof DOMException && error.name === 'AbortError') {
            return;
        }

        matches.value = [];
    } finally {
        if (controller === current) {
            loading.value = false;
        }
    }
}

function choose(applicant: { id: number; name: string }): void {
    add({ id: applicant.id, name: applicant.name });
}

function addTyped(): void {
    const name = trimmed.value;

    if (!canAdd.value) {
        return;
    }

    add({ id: null, name });
}

function add(choice: ApplicantChoice): void {
    if (choice.id !== null && selectedIds.value.has(choice.id)) {
        return;
    }

    if (props.modelValue.some((item) => sameName(item.name, choice.name))) {
        return;
    }

    emit('update:modelValue', [...props.modelValue, choice]);
    query.value = '';
    matches.value = [];
    open.value = false;
}

function remove(index: number): void {
    emit(
        'update:modelValue',
        props.modelValue.filter((_, itemIndex) => itemIndex !== index),
    );
}

function commit(): void {
    const match = exactMatch.value;

    if (match !== undefined && !selectedIds.value.has(match.id)) {
        choose(match);

        return;
    }

    addTyped();
}

function onPointerDown(event: PointerEvent): void {
    if (event.target instanceof Node && root.value?.contains(event.target)) {
        return;
    }

    open.value = false;
}
</script>

<template>
    <div ref="root" class="flex flex-col gap-2">
        <div v-if="modelValue.length > 0" class="flex flex-wrap gap-2">
            <span
                v-for="(person, index) in modelValue"
                :key="`${person.id ?? 'new'}-${person.name}`"
                class="inline-flex items-center gap-2 rounded-full bg-[#f5f5f4] px-3 py-1 text-sm dark:bg-[#1f1f1c]"
            >
                {{ person.name }}
                <span :class="mutedClass">{{
                    person.id === null ? 'New' : `#${person.id}`
                }}</span>
                <button
                    type="button"
                    class="text-[#706f6c] hover:text-[#1b1b18] dark:hover:text-[#EDEDEC]"
                    :aria-label="`Remove ${person.name}`"
                    @click="remove(index)"
                >
                    ×
                </button>
            </span>
        </div>
        <div class="relative">
            <input
                v-model="query"
                :class="inputClass"
                type="text"
                autocomplete="off"
                placeholder="Search applicants"
                role="combobox"
                :aria-expanded="open"
                @focus="open = trimmed !== ''"
                @keydown.enter.prevent="commit"
                @keydown.escape.prevent="open = false"
            />
            <div
                v-if="open"
                class="absolute top-full z-20 mt-1 w-full overflow-hidden rounded-md border border-[#e3e3e0] bg-white shadow-sm dark:border-[#3E3E3A] dark:bg-[#161615]"
            >
                <p v-if="loading" :class="mutedClass" class="px-3 py-2">
                    Searching…
                </p>
                <button
                    v-for="match in visibleMatches"
                    :key="match.id"
                    type="button"
                    class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-[#f5f5f4] dark:hover:bg-[#1f1f1c]"
                    @mousedown.prevent="choose(match)"
                >
                    <span>{{ match.name }}</span>
                    <span :class="mutedClass">#{{ match.id }}</span>
                </button>
                <button
                    v-if="canAdd"
                    type="button"
                    class="flex w-full flex-col items-start px-3 py-2 text-left text-sm hover:bg-[#f5f5f4] dark:hover:bg-[#1f1f1c]"
                    @mousedown.prevent="addTyped"
                >
                    <span>Add {{ trimmed }}</span>
                    <span :class="mutedClass">
                        Created when you save this office action
                    </span>
                </button>
                <p
                    v-else-if="
                        !loading &&
                        visibleMatches.length === 0 &&
                        alreadySelected
                    "
                    :class="mutedClass"
                    class="px-3 py-2"
                >
                    Already added.
                </p>
            </div>
        </div>
        <span :class="mutedClass">
            Search for someone already on file. Press Enter to add a name that
            is not listed.
        </span>
        <FormError :message="error" />
    </div>
</template>
