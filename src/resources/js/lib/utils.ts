import { type ClassValue, clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function isActivePath(currentUrl: string, href: string) {
    return currentUrl === href || currentUrl.startsWith(`${href}/`);
}

export function activeHrefFor(currentUrl: string, hrefs: string[]) {
    return hrefs
        .filter((href) => isActivePath(currentUrl, href))
        .sort((a, b) => b.length - a.length)
        .at(0);
}
