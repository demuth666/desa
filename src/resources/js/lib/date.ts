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
