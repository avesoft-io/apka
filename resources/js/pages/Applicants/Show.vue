<script setup lang="ts">
import { update } from '@/actions/App/Http/Controllers/ApplicantController';
import { show as showOfficeAction } from '@/actions/App/Http/Controllers/OfficeActionController';
import FormError from '@/components/FormError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    buttonClass,
    inputClass,
    labelClass,
    mutedClass,
    panelClass,
} from '@/lib/ui';
import type { HistoryItem, OfficeActionSummary } from '@/types/tracker';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    applicant: {
        id: number;
        name: string;
    };
    officeActions: OfficeActionSummary[];
    history: HistoryItem[];
}>();

const details = useForm({
    name: props.applicant.name,
});

function saveApplicant() {
    details.patch(update.url(props.applicant.id));
}
</script>

<template>
    <AppLayout>
        <Head :title="applicant.name" />
        <div>
            <h1 class="text-2xl font-semibold">{{ applicant.name }}</h1>
            <p :class="mutedClass">Applicant #{{ applicant.id }}</p>
        </div>

        <form
            :class="panelClass"
            class="flex max-w-xl flex-col gap-3"
            @submit.prevent="saveApplicant"
        >
            <h2 class="font-medium">Applicant details</h2>
            <label :class="labelClass">
                Name
                <input v-model="details.name" :class="inputClass" required />
            </label>
            <FormError :message="details.errors.name" />
            <button
                type="submit"
                :class="buttonClass"
                class="self-start"
                :disabled="details.processing"
            >
                Save applicant
            </button>
        </form>

        <section class="flex flex-col gap-3">
            <h2 class="font-medium">Office actions</h2>
            <p v-if="officeActions.length === 0" :class="mutedClass">
                No office actions name this applicant yet.
            </p>
            <ul v-else class="flex flex-col gap-2">
                <li v-for="item in officeActions" :key="item.id">
                    <Link
                        :href="showOfficeAction.url(item.id)"
                        class="font-medium hover:underline"
                    >
                        {{ item.reference }}
                    </Link>
                    <span :class="mutedClass">
                        · {{ item.client_name }} · {{ item.status }}
                    </span>
                </li>
            </ul>
        </section>

        <section :class="panelClass" class="flex flex-col gap-3">
            <h2 class="font-medium">History</h2>
            <p v-if="history.length === 0" :class="mutedClass">
                No changes have been recorded.
            </p>
            <ol v-else class="flex flex-col gap-4">
                <li
                    v-for="item in history"
                    :key="item.id"
                    class="flex flex-col gap-1"
                >
                    <div class="text-sm">
                        <span class="font-medium">{{ item.user }}</span>
                        {{ item.event }}
                        <span :class="mutedClass">· {{ item.when }}</span>
                    </div>
                    <ul class="flex flex-col gap-1 text-sm">
                        <li
                            v-for="(entry, index) in item.entries"
                            :key="`${item.id}-${index}`"
                        >
                            <span class="font-medium">{{ entry.field }}</span>
                            {{ entry.before }} → {{ entry.after }}
                        </li>
                    </ul>
                </li>
            </ol>
        </section>
    </AppLayout>
</template>
