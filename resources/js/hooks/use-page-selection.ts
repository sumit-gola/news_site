import { useState } from 'react';

export function usePageSelection(rows: readonly { id: number }[]) {
    const [selected, setSelected] = useState<number[]>([]);
    const allSelected = rows.length > 0 && selected.length === rows.length;

    function toggleSelectAll() {
        setSelected(allSelected ? [] : rows.map((row) => row.id));
    }

    function toggleSelect(id: number) {
        setSelected((previous) => previous.includes(id) ? previous.filter((value) => value !== id) : [...previous, id]);
    }

    function clearSelection() {
        setSelected([]);
    }

    return { selected, allSelected, toggleSelectAll, toggleSelect, clearSelection };
}
