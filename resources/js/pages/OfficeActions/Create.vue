<script setup lang="ts">
import { store } from '@/actions/App/Http/Controllers/OfficeActionController';
import ApplicantSearch from '@/components/ApplicantSearch.vue';
import FormError from '@/components/FormError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { addMonths } from '@/lib/dates';
import { buttonClass, inputClass, labelClass, mutedClass } from '@/lib/ui';
import type { ApplicantChoice, NamedOption, TypeOption } from '@/types/tracker';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps<{
    clients: NamedOption[];
    staff: NamedOption[];
    types: TypeOption[];
    canAssign: boolean;
}>();

const page = usePage();
const newClient = ref(props.clients.length === 0);

const form = useForm({
    client_id: '' as string,
    new_client_name: '',
    client_reference: '',
    application_number: '',
    application_name: '',
    hci_reference: '',
    applicants: [] as ApplicantChoice[],
    paper_number: '',
    type: props.types[0]?.value ?? 'SER',
    mailing_date: page.props.today,
    response_period_months: 2,
    original_deadline: addMonths(page.props.today, 2),
    internal_response_date: '',
    assignee_id: '',
});

let suggestedDeadline = form.original_deadline;

watch(
    () => [form.mailing_date, form.response_period_months] as const,
    () => {
        const next = addMonths(
            form.mailing_date,
            Number(form.response_period_months) || 2,
        );

        if (
            form.original_deadline === '' ||
            form.original_deadline === suggestedDeadline
        ) {
            form.original_deadline = next;
        }

        suggestedDeadline = next;
    },
);

function submit() {
    form.transform((data) => ({
        ...data,
        client_id: newClient.value ? null : data.client_id || null,
        new_client_name: newClient.value ? data.new_client_name : null,
        client_reference: data.client_reference || null,
        application_number: data.application_number || null,
        application_name: data.application_name || null,
        hci_reference: data.hci_reference || null,
        assignee_id: props.canAssign ? data.assignee_id || null : null,
        original_deadline: data.original_deadline || null,
        internal_response_date: data.internal_response_date || null,
    })).post(store.url());
}
</script>

<template>
    <AppLayout>
        <Head title="Log an office action" />
        <div>
            <h1 class="text-2xl font-semibold">Log an office action</h1>
            <p :class="mutedClass">
                One task per office action. The official deadline is the mailing
                date plus the response period. Change it when this office action
                has a different date.
            </p>
        </div>

        <form class="flex max-w-2xl flex-col gap-4" @submit.prevent="submit">
            <div class="flex flex-col gap-3">
                <label
                    v-if="clients.length > 0"
                    class="flex items-center gap-2 text-sm"
                >
                    <input v-model="newClient" type="checkbox" />
                    New client
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label
                        v-if="clients.length > 0 && !newClient"
                        :class="labelClass"
                    >
                        Client name
                        <select v-model="form.client_id" :class="inputClass">
                            <option value="">Choose a client</option>
                            <option
                                v-for="client in clients"
                                :key="client.id"
                                :value="String(client.id)"
                            >
                                {{ client.name }}
                            </option>
                        </select>
                    </label>
                    <label v-else :class="labelClass">
                        Client name
                        <input
                            v-model="form.new_client_name"
                            :class="inputClass"
                            required
                        />
                    </label>
                    <label :class="labelClass">
                        Client reference number
                        <input
                            v-model="form.client_reference"
                            :class="inputClass"
                        />
                    </label>
                </div>
                <FormError :message="form.errors.client_id" />
                <FormError :message="form.errors.new_client_name" />
                <FormError :message="form.errors.client_reference" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label :class="labelClass">
                    Application number
                    <input
                        v-model="form.application_number"
                        :class="inputClass"
                    />
                </label>
                <label :class="labelClass">
                    Application name
                    <input
                        v-model="form.application_name"
                        :class="inputClass"
                    />
                </label>
                <label :class="labelClass">
                    HCI reference
                    <input v-model="form.hci_reference" :class="inputClass" />
                </label>
            </div>
            <FormError :message="form.errors.application_number" />
            <FormError :message="form.errors.application_name" />
            <FormError :message="form.errors.hci_reference" />

            <div class="flex flex-col gap-1 text-sm">
                <span>Applicant name(s)</span>
                <ApplicantSearch
                    v-model="form.applicants"
                    :errors="form.errors"
                />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label :class="labelClass">
                    Paper number
                    <input
                        v-model="form.paper_number"
                        :class="inputClass"
                        required
                    />
                </label>
                <label :class="labelClass">
                    OA type
                    <select v-model="form.type" :class="inputClass" required>
                        <option
                            v-for="type in types"
                            :key="type.value"
                            :value="type.value"
                        >
                            {{ type.label }}
                        </option>
                    </select>
                </label>
            </div>
            <FormError :message="form.errors.paper_number" />
            <FormError :message="form.errors.type" />

            <div class="grid gap-4 sm:grid-cols-2">
                <label :class="labelClass">
                    Mailing date
                    <input
                        v-model="form.mailing_date"
                        type="date"
                        :class="inputClass"
                        required
                    />
                </label>
                <label :class="labelClass">
                    Response period (months)
                    <input
                        v-model.number="form.response_period_months"
                        type="number"
                        min="1"
                        max="12"
                        :class="inputClass"
                        required
                    />
                </label>
                <label :class="labelClass">
                    Official deadline
                    <input
                        v-model="form.original_deadline"
                        type="date"
                        :class="inputClass"
                    />
                </label>
                <p :class="mutedClass">
                    Reminders are counted from this deadline using the client's
                    reminder rules.
                </p>
                <label :class="labelClass">
                    Internal response date
                    <input
                        v-model="form.internal_response_date"
                        type="date"
                        :class="inputClass"
                    />
                </label>
                <label v-if="canAssign" :class="labelClass">
                    Assign to
                    <select v-model="form.assignee_id" :class="inputClass">
                        <option value="">Leave unassigned</option>
                        <option
                            v-for="person in staff"
                            :key="person.id"
                            :value="String(person.id)"
                        >
                            {{ person.name }}
                        </option>
                    </select>
                </label>
            </div>
            <FormError :message="form.errors.mailing_date" />
            <FormError :message="form.errors.response_period_months" />
            <FormError :message="form.errors.original_deadline" />
            <FormError :message="form.errors.assignee_id" />

            <button
                type="submit"
                :class="buttonClass"
                class="self-start"
                :disabled="form.processing"
            >
                Log office action
            </button>
        </form>
    </AppLayout>
</template>
