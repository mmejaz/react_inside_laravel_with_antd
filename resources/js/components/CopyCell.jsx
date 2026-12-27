import React from "react";
import { Typography } from "antd";

// A table cell's content with a copy icon. The icon shows while the pointer is over
// the cell (its `group` class is set in useTable), and always on touch screens.
export default function CopyCell({ text, children }) {
    if (text === null || text === undefined || text === "") return children;

    return (
        <div className="flex items-center gap-1">
            <div className="min-w-0">{children}</div>
            <Typography.Text
                copyable={{ text: String(text), tooltips: [`Copy "${text}"`, "Copied"] }}
                className="flex-none opacity-0 transition-opacity focus-within:opacity-100 group-hover:opacity-100 pointer-coarse:opacity-100"
            />
        </div>
    );
}
