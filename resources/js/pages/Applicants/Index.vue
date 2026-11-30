<script setup lang="ts">
import {
    show,
    store,
} from '@/actions/App/Http/Controllers/ApplicantController';
import FormError from '@/components/FormError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    buttonClass,
    inputClass,
    labelClass,
    mutedClass,
    panelClass,
} from '@/lib/ui';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{
    applicants: Array<{
        id: number;
        name: string;
        office_actions_count: number;
    }>;
}>();

const form = useForm({
    name: '',
});

function submit() {
    form.post(store.url(), {
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Applicants" />
        <div>
            <h1 class="text-2xl font-semibold">Applicants</h1>
            <p :class="mutedClass">
                Each person is stored once for the firm. An office action keeps
                the people named on it.
            </p>
        </div>

        <form
            :class="panelClass"
            class="flex flex-wrap items-end gap-3"
            @submit.prevent="submit"
        >
            <label :class="labelClass" class="min-w-56 grow">
                Name
                <input v-model="form.name" :class="inputClass" required />
            </label>
            <button
                type="submit"
                :class="buttonClass"
                :disabled="form.processing"
            >
                Add applicant
            </button>
            <FormError :message="form.errors.name" />
        </form>

        <div :class="panelClass" class="overflow-x-auto p-0">
            <p v-if="applicants.length === 0" :class="mutedClass" class="p-4">
                No applicants yet.
            </p>
            <table v-else class="w-full text-left text-sm">
                <thead :class="mutedClass">
                    <tr>
                        <th class="px-4 py-2 font-medium">Applicant</th>
                        <th class="px-4 py-2 font-medium">Office actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="applicant in applicants"
                        :key="applicant.id"
                        class="border-t border-[#e3e3e0] dark:border-[#3E3E3A]"
                    >
                        <td class="px-4 py-3">
                            <Link
                                :href="show.url(applicant.id)"
                                class="font-medium hover:underline"
                            >
                                {{ applicant.name }}
                            </Link>
                            <div :class="mutedClass">#{{ applicant.id }}</div>
                        </td>
                        <td class="px-4 py-3">
                            {{ applicant.office_actions_count }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
