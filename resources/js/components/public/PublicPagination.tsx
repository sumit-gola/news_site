import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import type { Paginated } from '@/types';

interface Props {
    data: Pick<Paginated<unknown>, 'last_page' | 'links'>;
    roundedDisabled?: boolean;
}

export default function PublicPagination({ data, roundedDisabled = true }: Props) {
    if (data.last_page <= 1) {
        return null;
    }

    const disabledClass = roundedDisabled
        ? 'flex size-8 items-center justify-center rounded-lg text-sm text-gray-400'
        : 'flex size-8 items-center justify-center text-sm text-gray-400';

    return (
        <div className="mt-6 flex items-center justify-center gap-1.5">
            {data.links.map((link, i) => {
                const isFirst = i === 0;
                const isLast = i === data.links.length - 1;

                if (!link.url) {
                    return (
                        <span key={i} className={disabledClass}>
                            {isFirst ? <ChevronLeft className="size-4" /> : isLast ? <ChevronRight className="size-4" /> : '…'}
                        </span>
                    );
                }

                return (
                    <Link key={i} href={link.url}
                        className={`flex size-8 items-center justify-center rounded-lg text-sm font-medium transition ${
                            link.active ? 'bg-red-600 text-white shadow-sm'
                                : 'border border-gray-200 text-gray-600 hover:border-red-400 hover:text-red-600 dark:border-gray-700 dark:text-gray-400'
                        }`}
                        dangerouslySetInnerHTML={{ __html: link.label }} />
                );
            })}
        </div>
    );
}
