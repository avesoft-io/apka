export function addMonths(value: string, months: number): string {
    const [year, month, day] = value.split('-').map(Number);

    if (!year || !month || !day || !Number.isInteger(months)) {
        return value;
    }

    const date = new Date(Date.UTC(year, month - 1 + months, day));
    const nextMonth = String(date.getUTCMonth() + 1).padStart(2, '0');
    const nextDay = String(date.getUTCDate()).padStart(2, '0');

    return `${date.getUTCFullYear()}-${nextMonth}-${nextDay}`;
}

export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    const [year, month, day] = value.split('-').map(Number);

    if (!year || !month || !day) {
        return value;
    }

    return new Intl.DateTimeFormat('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(year, month - 1, day)));
}
