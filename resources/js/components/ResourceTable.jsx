import React, { useEffect } from "react";
import { DeleteOutlined, EditOutlined, EyeOutlined, MoreOutlined, SearchOutlined } from "@ant-design/icons";
import { Alert, Button, Card, Dropdown, Table } from "antd";
import useDrawerUrl from "../hooks/useDrawerUrl";
import { useResourceList } from "../hooks/useResource";
import errorMessage from "../utils/errorMessage";
import ColumnSearch from "./ColumnSearch";

// These open their screen through the URL; RecordDrawers shows it.
const SCREENS = ["view", "edit", "delete"];

function RowActions({ row, extra }) {
    const { open } = useDrawerUrl();

    const items = [
        { key: "view", label: "View", icon: <EyeOutlined /> },
        row.can.update && { key: "edit", label: "Edit", icon: <EditOutlined /> },
        row.can.delete && { key: "delete", label: "Delete", icon: <DeleteOutlined />, danger: true },
        ...(extra?.(row) ?? []),
    ].filter(Boolean);

    return (
        <Dropdown
            menu={{ items, onClick: ({ key }) => SCREENS.includes(key) && open(key, row.id) }}
            trigger={["click"]}
            placement="bottomRight"
        >
            <Button type="text" size="small" aria-label={`Actions for ${row.name}`} icon={<MoreOutlined />} />
        </Dropdown>
    );
}

// Search and filters sit in the column headers. A column's `key` is the name of
// the request parameter it sets, so { key: "status", filters: [...] } asks for
// ?status=, and { key: "search", searchPlaceholder: "..." } has a search box.
function withFilter(column, params) {
    const { searchPlaceholder, ...rest } = column;
    if (!searchPlaceholder && !column.filters) return column;

    const value = params[column.key];
    return {
        ...rest,
        filteredValue: value === undefined ? null : [value],
        ...(searchPlaceholder && {
            filterIcon: <SearchOutlined />,
            filterDropdown: (props) => <ColumnSearch placeholder={searchPlaceholder} {...props} />,
            filterDropdownProps: { destroyOnHidden: true },
        }),
    };
}

// A module's list with paging, view, edit and delete. Each row says in `can` what the
// signed-in user may do with it. `table` comes from useTable. `rowActions(row)`
// gives more items for the menu of a row, each with its own onClick.
export default function ResourceTable({ resource, table, rowActions }) {
    const { columns, params, setPaging, setFilters } = table;
    const { page, per_page } = params;
    // Another user may have changed the list, so opening the page asks again.
    const { data, error, isFetching, refetch } = useResourceList(resource, params, { staleTime: 0 });

    const rows = data?.data ?? [];
    const lastPage = data?.meta.last_page;

    // Deleting the only row of the last page leaves that page empty.
    useEffect(() => {
        if (lastPage && page > lastPage) setPaging({ page: lastPage, per_page });
    }, [lastPage, page, per_page, setPaging]);

    // Antd goes back to the first page itself when a filter changes.
    const change = ({ current, pageSize }, values) => {
        setPaging({ page: current, per_page: pageSize });
        setFilters(
            Object.fromEntries(Object.entries(values).map(([key, value]) => [key, value?.[0] ?? undefined]))
        );
    };

    const actions = {
        key: "actions",
        width: 64,
        align: "end",
        fixed: "end",
        render: (_, row) => <RowActions row={row} extra={rowActions} />,
    };
    const filterable = columns.map((column) => withFilter(column, params));

    return (
        <Card classNames={{ body: "p-0" }}>
            {error && (
                <Alert
                    type="error"
                    showIcon
                    className="m-4"
                    title={errorMessage(error)}
                    action={<Button size="small" onClick={() => refetch()}>Try again</Button>}
                />
            )}
            <Table
                rowKey="id"
                columns={[...filterable, actions]}
                dataSource={rows}
                loading={isFetching}
                onChange={change}
                scroll={{ x: "max-content" }}
                pagination={{
                    current: data?.meta.current_page ?? 1,
                    pageSize: per_page,
                    total: data?.meta.total ?? 0,
                    showSizeChanger: true,
                    showTotal: (total, [from, to]) => `${from}–${to} of ${total}`,
                    className: "px-4",
                }}
            />
        </Card>
    );
}
