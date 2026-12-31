import { Link, usePage } from '@inertiajs/react';
import { Home, List, Search, UserCircle } from 'lucide-react';
import { useEffect } from 'react';
import type { ReactNode } from 'react';
import PageLoader from '@/components/loading/PageLoader';
import PublicHeader from '@/components/public/PublicHeader';
import SeoHead from '@/components/public/SeoHead';
import { usePageLoading } from '@/hooks/use-page-loading';
import type { Auth, Category } from '@/types';

interface Props {
    children: ReactNode;
}

export default function PublicLayout({ children }: Props) {
    const { access, navCategories, auth, policies } = usePage<{
        policies: { slug: string; title: string }[];
        auth: Auth;
        access: string[];
        navCategories: Category[];
    }>().props;
    const pending = usePageLoading();

    useEffect(() => {
        document.dispatchEvent(new Event('news:ready'));
    }, []);

    const accountUrl = access.length ? '/dashboard' : '/settings/profile';
    const categories: Category[] = navCategories ?? [];

    return (
        <div className="min-h-screen bg-white text-gray-900 dark:bg-gray-950 dark:text-gray-100">
            {/* ── Header ───────────────────────────────────────────────────── */}
            <SeoHead />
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
                                    <img src="/logo5.png" alt="Tejyug News" className="h-12 w-auto object-contain" />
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

                        <div>
                            <h4 className="mb-3 text-sm font-semibold uppercase tracking-wider text-gray-300">Quick Links</h4>
                            <ul className="space-y-1.5 text-sm">
                                <li><Link href="/" className="transition hover:text-white">Home</Link></li>
                                <li><Link href="/news" className="transition hover:text-white">News</Link></li>
                                <li><Link href="/search" className="transition hover:text-white">Search</Link></li>
                                <li><Link href="/about-us" className="transition hover:text-white">About Us</Link></li>
                                <li><Link href="/contact-us" className="transition hover:text-white">Contact Us</Link></li>
                                <li><Link href="/privacy-policy" className="transition hover:text-white">Privacy Policy</Link></li>
                                <li><Link href="/terms-and-conditions" className="transition hover:text-white">Terms and Conditions</Link></li>
                                {policies.map((policy) => (
                                    <li key={policy.slug}><Link href={'/page/' + policy.slug} className="transition hover:text-white">{policy.title}</Link></li>
                                ))}
                                {auth?.user ? (
                                    <li><Link href={accountUrl} className="transition hover:text-white">{access.length ? 'Dashboard' : 'My account'}</Link></li>
                                ) : (
                                    <li><Link href="/login" className="transition hover:text-white">Sign in</Link></li>
                                )}
                            </ul>
                        </div>
                    </div>

                    <div className="mt-8 border-t border-gray-800 pt-6 text-center text-xs text-gray-400">
                        © {new Date().getFullYear()} Tejyug News. All rights reserved.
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
