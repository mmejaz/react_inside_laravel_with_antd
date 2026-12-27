import React from "react";
import { CloseOutlined } from "@ant-design/icons";
import { Button, Tag } from "antd";
import ColumnSettings from "./ColumnSettings";

// Beside a page's title: the column settings, and a badge for the search and
// each filter in use, which removes it. `table` comes from useTable.
export default function TableTools({ table }) {
    const { settings, activeFilters, removeFilters } = table;

    return (
        <div className="flex flex-wrap items-center gap-2">
            <ColumnSettings {...settings} />
            {activeFilters.map(({ key, label, text }) => (
                <Tag
                    key={key}
                    className="m-0 max-w-60 truncate rounded-app border-primary/30 bg-primary/10 text-primary dark:border-primary dark:bg-primary/40 dark:text-ink"
                    closable={{
                        "aria-label": `Remove ${label}: ${text}`,
                        closeIcon: <CloseOutlined className="text-primary dark:text-ink" />,
                    }}
                    onClose={(event) => {
                        // The table's state decides when the badge goes.
                        event.preventDefault();
                        removeFilters([key]);
                    }}
                >
                    {label}: {text}
                </Tag>
            ))}
            {activeFilters.length > 1 && (
                <Button
                    type="link"
                    size="small"
                    className="px-0"
                    onClick={() => removeFilters(activeFilters.map(({ key }) => key))}
                >
                    Clear all
                </Button>
            )}
        </div>
    );
}
