import { Link, usePage } from '@inertiajs/react';
import { Home, List, Search, UserCircle } from 'lucide-react';
import { useEffect } from 'react';
import type { ReactNode } from 'react';
import PageLoader from '@/components/loading/PageLoader';
import PublicHeader from '@/components/public/PublicHeader';
import { usePageLoading } from '@/hooks/use-page-loading';
import type { Auth, Category } from '@/types';

interface Props {
    children: ReactNode;
}

export default function PublicLayout({ children }: Props) {
    const { access, navCategories, navPages = [], auth } = usePage<{
        auth: Auth;
        access: string[];
        navCategories: Category[];
        navPages?: { id: number; label: string; href: string; publishedAt: string }[];
    }>().props;
    const pending = usePageLoading();
    const latestPages = [...navPages]
        .sort((a, b) => b.publishedAt.localeCompare(a.publishedAt) || b.id - a.id)
        .slice(0, 5);

    useEffect(() => {
        document.dispatchEvent(new Event('news:ready'));
    }, []);

    const accountUrl = access.length ? '/dashboard' : '/settings/profile';
    const categories: Category[] = navCategories ?? [];

    return (
        <div className="min-h-screen bg-white text-gray-900 dark:bg-gray-950 dark:text-gray-100">
            {/* ── Header ───────────────────────────────────────────────────── */}
            <PublicHeader navCategories={categories} />

            {/* ── Page Content ─────────────────────────────────────────────── */}
            <span className="sr-only" role="status">{pending ? 'Loading news…' : ''}</span>
            <main id="news-main" className="relative" aria-busy={!!pending}>
                <div inert={!!pending} className={pending ? 'invisible' : undefined}>
                    {children}
                </div>
                {pending && <PageLoader destination={pending} />}
            </main>

            {/* ── Footer ───────────────────────────────────────────────────── */}
            <footer className="mt-16 border-t border-gray-200 bg-gray-950 text-gray-400 dark:border-gray-800">
                <div className="mx-auto max-w-7xl px-4 py-10">
                    <div className="grid gap-8 md:grid-cols-3">
                        <div>
                            <div className="mb-3">
                                <picture className="contents">
                                    <source srcSet="/logo5.webp" type="image/webp" />
                                    <img src="/logo5.png" alt="logo" className="h-12 w-auto object-contain" />
                                </picture>
                            </div>
                            <p className="text-sm leading-relaxed">
                                Your trusted source for the latest news, breaking stories, and in-depth reporting.
                            </p>
                        </div>

                        <div>
                            <h4 className="mb-3 text-sm font-semibold uppercase tracking-wider text-gray-300">Categories</h4>
                            <ul className="space-y-1.5 text-sm">
                                {categories.slice(0, 5).map((cat) => (
                                    <li key={cat.id}>
                                        <Link href={`/category/${cat.slug}`} className="transition hover:text-white">
                                            {cat.name}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>

                        {latestPages.length > 0 && (
                            <div>
                                <h4 className="mb-3 text-sm font-semibold uppercase tracking-wider text-gray-300">Quick Links</h4>
                                <ul className="space-y-1.5 text-sm">
                                    {latestPages.map(({ href, label }) => (
                                        <li key={href}>
                                            <Link href={href} className="transition hover:text-white">{label}</Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </div>

                    <div className="mt-8 border-t border-gray-800 pt-6 text-center text-xs text-gray-600">
                        © {new Date().getFullYear()} NewsPortal. All rights reserved.
                    </div>
                </div>
            </footer>

            <nav className="fixed bottom-0 left-0 right-0 z-40 border-t border-gray-200 bg-white/95 backdrop-blur md:hidden dark:border-gray-800 dark:bg-gray-900/95">
                <div className="mx-auto grid max-w-md grid-cols-4">
                    <Link href="/" className="flex flex-col items-center gap-1 px-2 py-2 text-xs font-medium text-gray-600 hover:text-red-600 dark:text-gray-300 dark:hover:text-red-400">
                        <Home className="size-4" />
                        Home
                    </Link>
                    <Link href="/news" className="flex flex-col items-center gap-1 px-2 py-2 text-xs font-medium text-gray-600 hover:text-red-600 dark:text-gray-300 dark:hover:text-red-400">
                        <List className="size-4" />
                        News
                    </Link>
                    <Link href="/search" className="flex flex-col items-center gap-1 px-2 py-2 text-xs font-medium text-gray-600 hover:text-red-600 dark:text-gray-300 dark:hover:text-red-400">
                        <Search className="size-4" />
                        Search
                    </Link>
                    <Link href={auth?.user ? accountUrl : '/login'} className="flex flex-col items-center gap-1 px-2 py-2 text-xs font-medium text-gray-600 hover:text-red-600 dark:text-gray-300 dark:hover:text-red-400">
                        <UserCircle className="size-4" />
                        {auth?.user ? 'Account' : 'Login'}
                    </Link>
                </div>
            </nav>

            <div className="h-14 md:hidden" aria-hidden="true" />
        </div>
    );
}
