const WIB_TIME_ZONE = 'Asia/Jakarta';

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: WIB_TIME_ZONE,
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

const shortDateFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: WIB_TIME_ZONE,
    day: 'numeric',
    month: 'short',
});

const shortDateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: WIB_TIME_ZONE,
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});

const monthYearFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: WIB_TIME_ZONE,
    month: 'short',
    year: 'numeric',
});

const dayFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: WIB_TIME_ZONE,
    day: 'numeric',
});

const monthLongFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: WIB_TIME_ZONE,
    month: 'long',
});

const timeFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: WIB_TIME_ZONE,
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});

const relativeFormatter = new Intl.RelativeTimeFormat('id-ID', { numeric: 'auto' });

const MINUTE_MS = 60_000;
const HOUR_MS = 3_600_000;
const DAY_MS = 86_400_000;

export function formatShortDateWib(value: string | null): string {
    if (!value) {
        return '-';
    }

    return shortDateFormatter.format(new Date(value));
}

export function formatDateWib(value: string | null): string {
    if (!value) {
        return '-';
    }

    return dateFormatter.format(new Date(value));
}

export function formatShortDateTimeWib(value: string | null): string {
    if (!value) {
        return '-';
    }

    return `${shortDateTimeFormatter.format(new Date(value))} WIB`;
}

export function formatMonthYearWib(value: string): string {
    return monthYearFormatter.format(new Date(value));
}

/**
 * Label rentang tanggal inklusif dalam Bahasa Indonesia, misalnya
 * "1–20 Maret 2026". Tanggal memakai zona waktu WIB.
 */
export function formatDateRangeWib(start: string, end: string): string {
    if (start === end) {
        return formatDateWib(start);
    }

    const startDate = new Date(start);
    const sameYear = start.slice(0, 4) === end.slice(0, 4);
    const sameMonth = sameYear && start.slice(0, 7) === end.slice(0, 7);

    if (sameMonth) {
        return `${dayFormatter.format(startDate)}–${formatDateWib(end)}`;
    }

    if (sameYear) {
        return `${dayFormatter.format(startDate)} ${monthLongFormatter.format(startDate)}–${formatDateWib(end)}`;
    }

    return `${formatDateWib(start)}–${formatDateWib(end)}`;
}

/**
 * Jumlah hari kalender inklusif antara dua tanggal YYYY-MM-DD.
 */
export function inclusiveDayCount(start: string, end: string): number {
    return Math.round((Date.parse(end) - Date.parse(start)) / DAY_MS) + 1;
}

export function formatDateTimeWib(value: string | null): string {
    if (!value) {
        return '-';
    }

    const date = new Date(value);

    return `${dateFormatter.format(date)}, ${timeFormatter.format(date)} WIB`;
}

export function formatRelativeWib(value: string | null): string {
    if (!value) {
        return '';
    }

    const difference = new Date(value).getTime() - Date.now();
    const absolute = Math.abs(difference);

    if (absolute < MINUTE_MS) {
        return 'baru saja';
    }

    if (absolute < HOUR_MS) {
        return relativeFormatter.format(Math.round(difference / MINUTE_MS), 'minute');
    }

    if (absolute < DAY_MS) {
        return relativeFormatter.format(Math.round(difference / HOUR_MS), 'hour');
    }

    return relativeFormatter.format(Math.round(difference / DAY_MS), 'day');
}
