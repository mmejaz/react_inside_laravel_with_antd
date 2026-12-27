import React from "react";
import { SettingOutlined } from "@ant-design/icons";
import { Button, Checkbox, Popover, Tabs } from "antd";

function ColumnList({ options, value, onChange, onReset }) {
    return (
        <>
            <Checkbox.Group
                className="flex max-h-64 flex-col flex-nowrap gap-2 overflow-y-auto"
                options={options}
                value={value}
                onChange={onChange}
            />
            <Button size="small" type="link" className="mt-3 px-0" onClick={onReset}>
                Reset
            </Button>
        </>
    );
}

// The cog beside a page's title. Its props come from useTable.
export default function ColumnSettings({ columns, saved, onChange }) {
    const without = (list, ids) => list.map(({ value }) => value).filter((id) => !ids.includes(id));

    const copyable = columns.filter((column) => column.copyable);
    const shown = without(columns, saved.hidden);
    // A table needs one column, so the last one cannot be hidden.
    const showOptions = columns.map(({ value, label }) => ({
        value,
        label,
        disabled: shown.length === 1 && shown[0] === value,
    }));

    const tabs = [
        {
            key: "columns",
            label: "Columns",
            children: (
                <ColumnList
                    options={showOptions}
                    value={shown}
                    onChange={(ids) => onChange({ hidden: without(columns, ids) })}
                    onReset={() => onChange({ hidden: [] })}
                />
            ),
        },
        {
            key: "copy",
            label: "Copy",
            children: (
                <ColumnList
                    options={copyable.map(({ value, label }) => ({ value, label }))}
                    value={without(copyable, saved.notCopied)}
                    onChange={(ids) => onChange({ notCopied: without(copyable, ids) })}
                    onReset={() => onChange({ notCopied: [] })}
                />
            ),
        },
        {
            key: "sticky",
            label: "Sticky",
            children: (
                <ColumnList
                    options={columns.map(({ value, label }) => ({ value, label }))}
                    value={saved.sticky}
                    onChange={(sticky) => onChange({ sticky })}
                    onReset={() => onChange({ sticky: [] })}
                />
            ),
        },
    ];

    return (
        <Popover
            trigger="click"
            placement="bottomLeft"
            content={<Tabs size="small" className="w-56" items={tabs} />}
        >
            <Button type="text" size="small" aria-label="Column settings" icon={<SettingOutlined />} />
        </Popover>
    );
}
