import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Fragment } from 'react';
import type { Paginated } from '@/types';

type Props = {
    only?: string[];
    data: Pick<Paginated<unknown>, 'current_page' | 'last_page' | 'links'>;
};

const button =
    'inline-flex h-10 min-w-10 items-center justify-center gap-1 rounded-xl px-2 text-sm font-semibold whitespace-nowrap';
const normal =
    button +
    ' border border-gray-200 bg-white text-gray-700 shadow-sm transition-colors hover:border-red-300 hover:bg-red-50 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-red-950';

function Direction({
    url,
    previous = false,
    only,
}: {
    url: string | null;
    previous?: boolean;
    only?: string[];
}) {
    const label = previous ? 'Previous' : 'Next';
    const content = (
        <>
            {previous && <ChevronLeft aria-hidden className="size-4" />}
            <span className="sr-only @sm:not-sr-only">{label}</span>
            {!previous && <ChevronRight aria-hidden className="size-4" />}
        </>
    );

    return url ? (
        <Link only={only} href={url} rel={previous ? 'prev' : 'next'} className={normal}>
            {content}
        </Link>
    ) : (
        <span
            aria-disabled="true"
            className={button + ' bg-gray-100 text-gray-400 dark:bg-gray-800'}
        >
            {content}
        </span>
    );
}

export default function PublicPagination({ data, only }: Props) {
    const { current_page: current, last_page: last, links } = data;

    if (last <= 1) {
        return null;
    }

    const pages = links.slice(1, -1).filter(({ label, url }) => {
        const page = Number(label);

        return (
            url &&
            (last <= 7 ||
                page === 1 ||
                page === last ||
                Math.abs(page - current) <= 1 ||
                (current <= 3 && page <= 5) ||
                (current >= last - 2 && page >= last - 4))
        );
    });

    return (
        <nav aria-label="Pagination" className="@container mt-8">
            <div className="flex items-center justify-center gap-2 tabular-nums">
                <Direction only={only} url={links[0].url} previous />
                <span className="px-2 text-sm text-gray-500 @xl:hidden dark:text-gray-400">
                    Page{' '}
                    <strong className="text-red-600 dark:text-red-400">
                        {current}
                    </strong>{' '}
                    of {last}
                </span>
                <div className="hidden items-center gap-1.5 @xl:flex">
                    {pages.map(({ label, url, active }, index) => (
                        <Fragment key={label}>
                            {index > 0 &&
                                Number(label) - Number(pages[index - 1].label) >
                                    1 && (
                                    <span
                                        aria-hidden
                                        className="px-1 text-gray-400"
                                    >
                                        &hellip;
                                    </span>
                                )}
                            {active ? (
                                <span
                                    aria-current="page"
                                    className={
                                        button +
                                        ' bg-red-600 text-white shadow-sm'
                                    }
                                >
                                    {label}
                                </span>
                            ) : (
                                <Link
                                    only={only}
                                    href={url!}
                                    aria-label={`Page ${label}`}
                                    className={normal}
                                >
                                    {label}
                                </Link>
                            )}
                        </Fragment>
                    ))}
                </div>
                <Direction only={only} url={links[links.length - 1].url} />
            </div>
        </nav>
    );
}
