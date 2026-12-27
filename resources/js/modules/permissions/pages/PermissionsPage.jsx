import React from "react";
import { Tag } from "antd";
import PageHeader from "../../../components/PageHeader";
import RecordDrawers from "../../../components/RecordDrawers";
import ResourceTable from "../../../components/ResourceTable";
import TableTools from "../../../components/TableTools";
import usePortalFilter from "../../../hooks/usePortalFilter";
import useTable from "../../../hooks/useTable";

const columnsWith = (portalFilter) => [
    {
        title: "Permission",
        key: "search",
        searchPlaceholder: "Search by permission",
        dataIndex: "name",
        render: (name) => <span className="font-semibold">{name}</span>,
    },
    { title: "Module", dataIndex: "module" },
    {
        title: "Portals",
        ...portalFilter,
        dataIndex: "portals",
        copyText: (portals) => portals.join(", "),
        render: (portals) => (
            <div className="flex flex-wrap gap-1">
                {portals.map((name) => (
                    <Tag key={name} className="m-0">
                        {name}
                    </Tag>
                ))}
            </div>
        ),
    },
    { title: "Roles", dataIndex: "roles_count" },
];

const summary = ({ module }) => ({ subtitle: `Permission of ${module}` });

// Only for viewing: permissions are written in each module.json and saved by
// php artisan modules:sync.
export default function PermissionsPage() {
    const columns = columnsWith(usePortalFilter());
    const table = useTable("permissions", columns);

    return (
        <div className="flex flex-col gap-4">
            <PageHeader
                title="Permissions"
                titleExtra={<TableTools table={table} />}
                subtitle="What a role can allow, module by module."
            />
            <ResourceTable resource="permissions" table={table} />
            <RecordDrawers
                resource="permissions"
                title="permission"
                fields={columns}
                summary={summary}
            />
        </div>
    );
}
