const integerFormatter = new Intl.NumberFormat('id-ID');

export function formatInteger(value: number): string {
    return integerFormatter.format(value);
}

export function formatDecimal(value: number, digits = 1): string {
    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    }).format(value);
}

export function formatPercent(value: number): string {
    return `${formatDecimal(value).replace(',0', '')}%`;
}

/**
 * Sisa atau kelebihan waktu dalam satuan yang mudah dibaca.
 */
export function formatRemainingHours(hours: number): string {
    if (hours < 1) {
        return `${Math.max(1, Math.round(hours * 60))} mnt`;
    }

    if (hours >= 48) {
        return `${Math.round(hours / 24)} hari`;
    }

    return `${Math.round(hours)} jam`;
}

export function formatFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} MB`;
}
