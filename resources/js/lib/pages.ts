import type { ComponentType } from 'react';

type PageModule = { default: ComponentType };
type PageLoader = () => Promise<PageModule>;

const appPages = import.meta.glob<PageModule>('../Pages/**/*.tsx');
const modulePages = import.meta.glob<PageModule>('../../../Modules/*/resources/js/Pages/**/*.tsx');

/**
 * Maps an Inertia page name to its file.
 *
 * - `Welcome` → `resources/js/Pages/Welcome.tsx`
 * - `Accounts::Login` → `Modules/Accounts/resources/js/Pages/Login.tsx`
 */
export function pagePath(name: string): string {
    const separator = name.indexOf('::');
    if (separator === -1) {
        return `../Pages/${name}.tsx`;
    }
    const module = name.slice(0, separator);
    const page = name.slice(separator + 2);
    return `../../../Modules/${module}/resources/js/Pages/${page}.tsx`;
}

export async function resolvePage(
    name: string,
    pages: Record<string, PageLoader> = { ...appPages, ...modulePages },
): Promise<PageModule> {
    const loader = pages[pagePath(name)];
    if (loader === undefined) {
        throw new Error(`Inertia page not found: ${name}`);
    }
    return loader();
}
