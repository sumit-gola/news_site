import { Check, ChevronRight, ChevronsUpDown, Folder, FolderOpen, Search, X } from 'lucide-react';
import * as React from 'react';
import { Command, CommandGroup, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { cn } from '@/lib/utils';
import type { Category } from '@/types';

function buildComboboxTree(flatCats: Category[]): { cat: Category; depth: number }[] {
    const childrenMap = new Map<number | null, Category[]>();

    for (const cat of flatCats) {
        const key = cat.parent_id ?? null;
        const arr = childrenMap.get(key) ?? [];
        arr.push(cat);
        childrenMap.set(key, arr);
    }

    const result: { cat: Category; depth: number }[] = [];

    function walk(parentId: number | null, depth: number) {
        const children = childrenMap.get(parentId) ?? [];
        for (const cat of children) {
            result.push({ cat, depth });
            walk(cat.id, depth + 1);
        }
    }

    walk(null, 0);
    return result;
}

// depth → pill style
const DEPTH_PILL: Record<number, string> = {
    0: 'bg-blue-50 text-blue-700 ring-1 ring-blue-200 dark:bg-blue-950 dark:text-blue-300 dark:ring-blue-800',
    1: 'bg-violet-50 text-violet-700 ring-1 ring-violet-200 dark:bg-violet-950 dark:text-violet-300 dark:ring-violet-800',
    2: 'bg-orange-50 text-orange-700 ring-1 ring-orange-200 dark:bg-orange-950 dark:text-orange-300 dark:ring-orange-800',
};
const DEPTH_PILL_LABELS = ['Main', 'Sub', 'Sub-Sub'];

export default function CategoryCombobox({
    options,
    value,
    onChange,
    excludeId,
    error,
}: {
    options: Category[];
    value: string;
    onChange: (val: string) => void;
    excludeId?: number;
    error?: string;
}) {
    const [open, setOpen] = React.useState(false);
    const [query, setQuery] = React.useState('');

    const treeOptions = React.useMemo(() => {
        const filtered = options.filter((c) => c.id !== excludeId);
        return buildComboboxTree(filtered);
    }, [options, excludeId]);

    const displayed = React.useMemo(() => {
        const q = query.toLowerCase();
        if (!q) return treeOptions;
        const matchedIds = new Set(
            treeOptions.filter(({ cat }) => cat.name.toLowerCase().includes(q)).map(({ cat }) => cat.id)
        );
        return treeOptions.filter(({ cat }) => matchedIds.has(cat.id));
    }, [treeOptions, query]);

    const selected = options.find((c) => String(c.id) === value);

    // Full breadcrumb for selected item
    const selectedPath = React.useMemo(() => {
        if (!selected) return [];
        const path: Category[] = [selected];
        let cur = selected;
        while (cur.parent_id) {
            const p = options.find((c) => c.id === cur.parent_id);
            if (!p) break;
            path.unshift(p);
            cur = p;
        }
        return path;
    }, [selected, options]);

    return (
        <div className="grid gap-1">
            <Popover open={open} onOpenChange={(v) => { setOpen(v); if (!v) setQuery(''); }}>
                <PopoverTrigger asChild>
                    <button
                        type="button"
                        role="combobox"
                        aria-expanded={open}
                        className={cn(
                            'group border-input bg-background flex h-10 w-full items-center justify-between rounded-lg border px-3 text-sm shadow-xs',
                            'transition-all duration-150 hover:border-ring/60 focus:outline-none focus:ring-2 focus:ring-ring/30',
                            open && 'border-ring/60 ring-2 ring-ring/20',
                            error && 'border-destructive focus:ring-destructive/20',
                        )}
                    >
                        {selected ? (
                            <span className="flex min-w-0 items-center gap-2">
                                {/* color swatch */}
                                <span
                                    className="size-3 shrink-0 rounded-sm shadow-sm ring-1 ring-black/10"
                                    style={{ backgroundColor: selected.color }}
                                />
                                {/* breadcrumb */}
                                <span className="flex min-w-0 items-center gap-1 text-xs">
                                    {selectedPath.map((c, i) => (
                                        <React.Fragment key={c.id}>
                                            {i > 0 && <ChevronRight className="text-muted-foreground/50 size-3 shrink-0" />}
                                            <span className={cn(
                                                'truncate',
                                                i === selectedPath.length - 1
                                                    ? 'font-semibold text-foreground'
                                                    : 'text-muted-foreground',
                                            )}>{c.name}</span>
                                        </React.Fragment>
                                    ))}
                                </span>
                            </span>
                        ) : (
                            <span className="text-muted-foreground flex items-center gap-1.5 text-sm">
                                <FolderOpen className="size-3.5 shrink-0 opacity-60" />
                                Top-level category
                            </span>
                        )}
                        <ChevronsUpDown className={cn(
                            'ml-2 size-3.5 shrink-0 transition-transform duration-150',
                            'text-muted-foreground/60 group-hover:text-muted-foreground',
                            open && 'rotate-180',
                        )} />
                    </button>
                </PopoverTrigger>

                <PopoverContent
                    className="overflow-hidden rounded-xl border p-0 shadow-xl"
                    style={{ width: 'var(--radix-popover-trigger-width)' }}
                    align="start"
                    sideOffset={6}
                >
                    {/* Search bar */}
                    <div className="bg-muted/30 flex items-center gap-2 border-b px-3 py-2.5">
                        <Search className="text-muted-foreground size-3.5 shrink-0" />
                        <input
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder="Search categories…"
                            className="text-foreground flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground/60"
                            autoFocus
                        />
                        {query ? (
                            <button
                                type="button"
                                onClick={() => setQuery('')}
                                className="text-muted-foreground hover:text-foreground rounded-full transition-colors"
                            >
                                <X className="size-3.5" />
                            </button>
                        ) : (
                            <span className="text-muted-foreground/40 text-xs">{displayed.length}</span>
                        )}
                    </div>

                    <Command shouldFilter={false}>
                        <CommandList className="max-h-60 overflow-y-auto py-1.5">
                            {displayed.length === 0 && (
                                <div className="text-muted-foreground px-4 py-6 text-center text-xs">
                                    No categories match "{query}"
                                </div>
                            )}

                            {/* None option */}
                            <CommandGroup>
                                <CommandItem
                                    value=""
                                    onSelect={() => { onChange(''); setOpen(false); setQuery(''); }}
                                    className={cn(
                                        'mx-1.5 flex cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm transition-colors',
                                        value === '' ? 'bg-accent' : 'hover:bg-accent/60',
                                    )}
                                >
                                    <span className={cn(
                                        'flex size-5 shrink-0 items-center justify-center rounded-md',
                                        value === '' ? 'bg-primary text-primary-foreground' : 'bg-muted',
                                    )}>
                                        {value === ''
                                            ? <Check className="size-3" />
                                            : <FolderOpen className="text-muted-foreground size-3" />
                                        }
                                    </span>
                                    <span className={cn(
                                        'flex-1 text-sm',
                                        value === '' ? 'font-medium' : 'text-muted-foreground',
                                    )}>
                                        None — top-level category
                                    </span>
                                </CommandItem>
                            </CommandGroup>

                            {/* Category items */}
                            <CommandGroup>
                                {displayed.map(({ cat, depth }) => {
                                    const isSelected = value === String(cat.id);
                                    const pillCls = DEPTH_PILL[Math.min(depth, 2)];
                                    const pillLabel = DEPTH_PILL_LABELS[Math.min(depth, 2)];
                                    return (
                                        <CommandItem
                                            key={cat.id}
                                            value={String(cat.id)}
                                            onSelect={() => { onChange(String(cat.id)); setOpen(false); setQuery(''); }}
                                            className={cn(
                                                'mx-1.5 flex cursor-pointer items-center gap-2.5 rounded-lg py-2 pr-2.5 text-sm transition-colors',
                                                isSelected ? 'bg-accent' : 'hover:bg-accent/60',
                                            )}
                                            style={{ paddingLeft: `${depth * 14 + 10}px` }}
                                        >
                                            {/* Check / connector */}
                                            <span className={cn(
                                                'flex size-5 shrink-0 items-center justify-center rounded-md transition-colors',
                                                isSelected ? 'bg-primary text-primary-foreground' : 'bg-muted',
                                            )}>
                                                {isSelected
                                                    ? <Check className="size-3" />
                                                    : depth === 0
                                                        ? <Folder className="text-muted-foreground size-3" />
                                                        : <span className="text-muted-foreground/50 font-mono text-[10px]">└</span>
                                                }
                                            </span>

                                            {/* Color dot */}
                                            <span
                                                className="size-2.5 shrink-0 rounded-full shadow-sm ring-1 ring-black/10"
                                                style={{ backgroundColor: cat.color }}
                                            />

                                            {/* Name */}
                                            <span className={cn(
                                                'flex-1 truncate',
                                                isSelected ? 'font-semibold' : 'font-medium',
                                                !cat.is_active && 'opacity-50',
                                            )}>
                                                {cat.name}
                                            </span>

                                            {/* Depth pill */}
                                            <span className={cn(
                                                'shrink-0 rounded-full px-1.5 py-0.5 text-[10px] font-semibold leading-none',
                                                pillCls,
                                            )}>
                                                {pillLabel}
                                            </span>

                                            {!cat.is_active && (
                                                <span className="text-muted-foreground bg-muted shrink-0 rounded-full px-1.5 py-0.5 text-[10px] font-medium leading-none">
                                                    Off
                                                </span>
                                            )}
                                        </CommandItem>
                                    );
                                })}
                            </CommandGroup>
                        </CommandList>
                    </Command>
                </PopoverContent>
            </Popover>
            {error && <p className="text-destructive text-xs">{error}</p>}
        </div>
    );
}
