<script setup lang="ts">
import { inputClass, labelClass, mutedClass } from '@/lib/ui';

defineProps<{
    label: string;
    amount: number;
    unit: string;
}>();

const emit = defineEmits<{
    'update:amount': [number];
    'update:unit': [string];
}>();

const units = [
    { value: 'days', singular: 'day', plural: 'days' },
    { value: 'working_days', singular: 'working day', plural: 'working days' },
    { value: 'weeks', singular: 'week', plural: 'weeks' },
];

function setAmount(event: Event): void {
    const field = event.target;

    if (!(field instanceof HTMLInputElement)) {
        return;
    }

    const amount = Number.parseInt(field.value, 10);
    emit('update:amount', Number.isNaN(amount) ? 0 : amount);
}

function setUnit(event: Event): void {
    const field = event.target;

    if (field instanceof HTMLSelectElement) {
        emit('update:unit', field.value);
    }
}
</script>

<template>
    <fieldset class="flex flex-col gap-1">
        <legend :class="labelClass">{{ label }}</legend>
        <div class="flex flex-wrap items-center gap-2">
            <input
                :value="amount"
                type="number"
                min="1"
                max="365"
                :class="inputClass"
                class="w-20 max-w-20"
                :aria-label="label"
                @input="setAmount"
            />
            <select
                :value="unit"
                :class="inputClass"
                class="w-40 max-w-40"
                :aria-label="`${label} unit`"
                @change="setUnit"
            >
                <option
                    v-for="option in units"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ amount === 1 ? option.singular : option.plural }}
                </option>
            </select>
            <span :class="mutedClass">before the deadline</span>
        </div>
    </fieldset>
</template>
