import { Skeleton } from '@/components/ui/skeleton';
import type { Destination } from '@/hooks/use-page-loading';

function Lines({ count = 3 }: { count?: number }) {
    return (
        <div className="space-y-3">
            {Array.from({ length: count }, (_, i) => (
                <Skeleton key={i} className="h-4 last:w-2/3" />
            ))}
        </div>
    );
}

function Rows({ compact = false }: { compact?: boolean }) {
    return (
        <div className="space-y-4">
            {Array.from({ length: 5 }, (_, i) => (
                <div
                    key={i}
                    className="flex items-center gap-3 rounded-xl border border-gray-100 p-3 dark:border-gray-800"
                >
                    <Skeleton
                        className={
                            compact
                                ? 'size-16 rounded-lg'
                                : 'h-[90px] w-32 rounded-lg'
                        }
                    />
                    <div className="min-w-0 flex-1">
                        <Lines count={compact ? 2 : 3} />
                    </div>
                </div>
            ))}
        </div>
    );
}

function Sidebar() {
    return (
        <aside className="space-y-4">
            <Skeleton className="h-6 w-36" />
            <Rows compact />
        </aside>
    );
}

function Cards({ tag = false }: { tag?: boolean }) {
    return (
        <div
            className={
                tag
                    ? 'grid gap-5 md:grid-cols-2 lg:grid-cols-3'
                    : 'grid gap-4 md:grid-cols-2'
            }
        >
            {Array.from({ length: tag ? 6 : 4 }, (_, i) => (
                <div className="space-y-3" key={i}>
                    <Skeleton className="aspect-video rounded-xl" />
                    <Lines />
                </div>
            ))}
        </div>
    );
}

function Home() {
    return (
        <>
            <Skeleton className="h-10 rounded-none" />
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-6">
                <div className="grid gap-6 lg:grid-cols-3">
                    <Skeleton className="h-[420px] rounded-2xl md:h-[500px] lg:col-span-2" />
                    <Sidebar />
                </div>
                <Skeleton className="h-16 rounded-xl" />
                <div className="grid gap-8 lg:grid-cols-3">
                    <div className="space-y-4 lg:col-span-2">
                        <Skeleton className="h-7 w-44" />
                        <Cards />
                    </div>
                    <Sidebar />
                </div>
                <Skeleton className="h-8 w-48" />
                <Cards />
            </div>
        </>
    );
}

function Story({ article }: { article: boolean }) {
    return (
        <div className="mx-auto grid max-w-7xl gap-10 px-4 py-8 lg:grid-cols-3">
            <div className="space-y-5 lg:col-span-2">
                <Skeleton className="h-4 w-48" />
                {article && (
                    <>
                        <Skeleton className="h-5 w-24" />
                        <Skeleton className="aspect-[2/1] rounded-xl" />
                    </>
                )}
                <div className="space-y-2">
                    <Skeleton className="h-7 md:h-10" />
                    <Skeleton className="h-7 w-3/4 md:h-10" />
                </div>
                <Skeleton className="h-5 w-4/5" />
                <div className="flex flex-wrap gap-3">
                    {Array.from({ length: 6 }, (_, i) => (
                        <Skeleton key={i} className="size-9 rounded-full" />
                    ))}
                </div>
                <Lines count={6} />
                <Lines count={5} />
                {article && (
                    <>
                        <Skeleton className="h-7 w-40" />
                        <Cards />
                        <Skeleton className="h-7 w-32" />
                        <Skeleton className="h-28 rounded-xl" />
                        <Rows compact />
                    </>
                )}
            </div>
            <Sidebar />
        </div>
    );
}

function Content({ destination }: { destination: Destination }) {
    switch (destination) {
        case 'home':
            return <Home />;
        case 'article':
        case 'page':
            return <Story article={destination === 'article'} />;
        case 'tag':
            return (
                <div className="mx-auto max-w-6xl space-y-6 px-4 py-8">
                    <Skeleton className="h-12 w-48" />
                    <Cards tag />
                </div>
            );
        case 'static':
            return (
                <div className="mx-auto max-w-4xl px-4 py-10">
                    <div className="space-y-8 rounded-2xl border p-8">
                        <Skeleton className="h-9 w-2/3" />
                        <Lines />
                        <Lines count={6} />
                    </div>
                </div>
            );
        case 'search':
            return (
                <div className="mx-auto max-w-4xl space-y-6 px-4 py-10">
                    <Skeleton className="h-9 w-48" />
                    <Skeleton className="h-12 rounded-xl" />
                    <Rows />
                </div>
            );
        default:
            return (
                <div className="mx-auto max-w-7xl space-y-8 px-4 py-5">
                    {destination === 'author' ? (
                        <div className="flex items-center gap-5 py-5">
                            <Skeleton className="size-24 rounded-full" />
                            <div className="max-w-xl flex-1">
                                <Lines />
                            </div>
                        </div>
                    ) : (
                        <>
                            <Skeleton className="h-9 w-52" />
                            <Skeleton className="h-12" />
                        </>
                    )}
                    <div className="grid gap-6 lg:grid-cols-3">
                        <div className="lg:col-span-2">
                            <Rows />
                        </div>
                        <Sidebar />
                    </div>
                </div>
            );
    }
}

export default function PageLoader({
    destination,
}: {
    destination: Destination;
}) {
    // Keep the outgoing page's dimensions and scroll position until Inertia swaps it.
    return (
        <div
            aria-hidden="true"
            data-loading={destination}
            className="pointer-events-none absolute inset-0 overflow-clip [&_[data-slot=skeleton]]:bg-gray-200 dark:[&_[data-slot=skeleton]]:bg-gray-800"
        >
            <div className="sticky top-0">
                <Content destination={destination} />
            </div>
        </div>
    );
}
