import { describe, expect, it } from 'vitest';
import { pagePath, resolvePage } from './pages';

describe('pagePath', () => {
    it('maps app pages to resources/js/Pages', () => {
        expect(pagePath('Welcome')).toBe('../Pages/Welcome.tsx');
    });

    it('maps module pages to the module Pages folder', () => {
        expect(pagePath('Accounts::Auth/Login')).toBe('../../../Modules/Accounts/resources/js/Pages/Auth/Login.tsx');
    });
});

describe('resolvePage', () => {
    it('fails clearly for an unknown page', async () => {
        await expect(resolvePage('Missing', {})).rejects.toThrow('Inertia page not found: Missing');
    });
});
