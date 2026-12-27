import React, { useState } from "react";
import CopyCell from "../components/CopyCell";

const DEFAULTS = { hidden: [], notCopied: [], sticky: [] };

const idOf = ({ dataIndex, key }) => dataIndex ?? key;

// Ignores anything missing or malformed, so old saved data cannot break a table.
function load(storageKey) {
    try {
        const saved = JSON.parse(localStorage.getItem(storageKey)) ?? {};
        return Object.fromEntries(
            Object.keys(DEFAULTS).map((name) => [name, Array.isArray(saved[name]) ? saved[name] : []])
        );
    } catch {
        return DEFAULTS;
    }
}

function save(storageKey, settings) {
    try {
        localStorage.setItem(storageKey, JSON.stringify(settings));
    } catch {
        // Storage can be full or blocked; the settings still work for this visit.
    }
}

// A module's table: its page, search and filters, and the columns the user hides,
// copies from and pins, which are remembered in this browser:
//
//   const table = useTable("roles", columns);
//   <PageHeader titleExtra={<TableTools table={table} />} />
//   <ResourceTable resource="roles" table={table} />
//
// Every column with a `dataIndex` can be copied. Give it `copyText(value, row)`
// when its value is not already the text to copy.
export default function useTable(name, columns) {
    const storageKey = `tableColumns.${name}`;
    const [saved, setSaved] = useState(() => load(storageKey));
    const [paging, setPaging] = useState({ page: 1, per_page: 10 });
    const [filters, setFilters] = useState({});

    const update = (changes) => {
        const next = { ...saved, ...changes };
        setSaved(next);
        save(storageKey, next);
    };

    const shown = columns.filter((column) => !saved.hidden.includes(idOf(column)));

    // A hidden column must not keep filtering the list out of sight.
    const active = shown.filter(({ key }) => key && filters[key] !== undefined);

    return {
        params: { ...paging, ...Object.fromEntries(active.map(({ key }) => [key, filters[key]])) },
        setPaging,
        setFilters,
        // What narrows the list now, in words.
        activeFilters: active.map(({ key, title, filterLabel = title, filters: options }) => ({
            key,
            label: options ? filterLabel : "Search",
            text: options?.find(({ value }) => value === filters[key])?.text ?? filters[key],
        })),
        removeFilters: (keys) => {
            setPaging({ ...paging, page: 1 });
            setFilters({ ...filters, ...Object.fromEntries(keys.map((key) => [key, undefined])) });
        },
        columns: shown.map(({ copyText = (value) => value, ...column }) => {
            const id = idOf(column);
            const canCopy = column.dataIndex && !saved.notCopied.includes(id);
            const { render = (value) => value } = column;

            return {
                ...column,
                ...(saved.sticky.includes(id) && { fixed: "start" }),
                ...(canCopy && {
                    onCell: () => ({ className: "group" }),
                    render: (value, row, index) => (
                        <CopyCell text={copyText(value, row)}>{render(value, row, index)}</CopyCell>
                    ),
                }),
            };
        }),
        settings: {
            columns: columns.map((column) => ({
                value: idOf(column),
                label: column.title,
                copyable: Boolean(column.dataIndex),
            })),
            saved,
            onChange: update,
        },
    };
}
