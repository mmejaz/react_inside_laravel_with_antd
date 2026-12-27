import React from "react";
import { PlusOutlined } from "@ant-design/icons";
import { Button, Tag } from "antd";
import PageHeader from "../../../components/PageHeader";
import RecordDrawers from "../../../components/RecordDrawers";
import ResourceTable from "../../../components/ResourceTable";
import TableTools from "../../../components/TableTools";
import useCan from "../../../hooks/useCan";
import useDrawerUrl from "../../../hooks/useDrawerUrl";
import useTable from "../../../hooks/useTable";
import { refreshSession } from "../../../gateway/session";
import BranchDrawer from "../components/BranchDrawer";

const columns = [
    {
        title: "Branch",
        key: "search",
        searchPlaceholder: "Search by name, code or city",
        dataIndex: "name",
        render: (name, { code }) => (
            <div className="flex items-center gap-3">
                <span className="grid h-9 min-w-9 flex-none place-items-center rounded-app bg-primary/10 px-2 text-xs font-bold text-primary">
                    {code}
                </span>
                <span className="font-semibold">{name}</span>
            </div>
        ),
    },
    { title: "City", dataIndex: "city" },
    { title: "Phone", dataIndex: "phone", render: (phone) => phone ?? <span className="text-muted">—</span> },
    { title: "Users", dataIndex: "users_count" },
    {
        title: "Status",
        key: "is_active",
        filters: [
            { text: "Active", value: 1 },
            { text: "Paused", value: 0 },
        ],
        filterMultiple: false,
        dataIndex: "is_active",
        copyText: (isActive) => (isActive ? "Active" : "Paused"),
        render: (isActive) =>
            isActive ? <Tag color="success">Active</Tag> : <Tag color="warning">Paused</Tag>,
    },
];

const summary = ({ code, city }) => ({ subtitle: `${code}, ${city}` });

// What the view screen shows.
const fields = [...columns, { title: "Address", dataIndex: "address" }];

export default function BranchesPage() {
    const can = useCan();
    const { open } = useDrawerUrl();
    const table = useTable("branches", columns);

    return (
        <div className="flex flex-col gap-4">
            <PageHeader
                title="Branches"
                titleExtra={<TableTools table={table} />}
                subtitle="The college's branches. Put people in a branch on the Users page."
                extra={
                    can("branches.add") && (
                        <Button type="primary" icon={<PlusOutlined />} onClick={() => open("create")}>
                            Add branch
                        </Button>
                    )
                }
            />
            <ResourceTable resource="branches" table={table} />
            <RecordDrawers
                resource="branches"
                title="branch"
                Form={BranchDrawer}
                fields={fields}
                summary={summary}
                onDeleted={refreshSession}
            />
        </div>
    );
}
