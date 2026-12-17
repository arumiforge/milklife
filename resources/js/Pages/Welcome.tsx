import { Head } from '@inertiajs/react';

export default function Welcome() {
    return (
        <>
            <Head title="Beranda" />
            <main className="flex min-h-screen items-center justify-center bg-white p-6 text-slate-900">
                <div className="max-w-md text-center">
                    <h1 className="text-3xl font-semibold">Lintasan</h1>
                    <p className="mt-3 text-slate-600">Platform kejuaraan atletik sedang disiapkan.</p>
                </div>
            </main>
        </>
    );
}
