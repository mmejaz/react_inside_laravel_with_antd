import React from "react";
import { SearchOutlined } from "@ant-design/icons";
import { Button, Input } from "antd";

// The search box that opens from a column's header. Antd gives it these props.
export default function ColumnSearch({
    placeholder,
    selectedKeys,
    setSelectedKeys,
    confirm,
    clearFilters,
}) {
    return (
        <div className="flex w-64 flex-col gap-2 p-2">
            <Input
                autoFocus
                aria-label={placeholder}
                placeholder={placeholder}
                value={selectedKeys[0]}
                onChange={({ target }) => setSelectedKeys(target.value ? [target.value] : [])}
                onPressEnter={() => confirm()}
            />
            <div className="flex justify-between gap-2">
                <Button
                    size="small"
                    type="link"
                    disabled={!selectedKeys.length}
                    onClick={() => clearFilters({ confirm: true, closeDropdown: true })}
                >
                    Reset
                </Button>
                <Button size="small" type="primary" icon={<SearchOutlined />} onClick={() => confirm()}>
                    Search
                </Button>
            </div>
        </div>
    );
}
