import type { InertiaLinkProps } from '@inertiajs/react';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { extendTailwindMerge } from 'tailwind-merge';

/*
 * Tokens tipográficos Foku (`text-action`, `text-control`, `text-section`...).
 * Sin declararlos, tailwind-merge los confunde con colores y los elimina al
 * combinarlos con `text-white`, `text-ink`, etc.
 */
const twMerge = extendTailwindMerge({
    extend: {
        classGroups: {
            'font-size': [
                {
                    text: [
                        'title',
                        'metric',
                        'section',
                        'subtitle',
                        'body',
                        'control',
                        'action',
                        'meta',
                        'label',
                    ],
                },
            ],
        },
    },
});

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(url: NonNullable<InertiaLinkProps['href']>): string {
    return typeof url === 'string' ? url : url.url;
}
