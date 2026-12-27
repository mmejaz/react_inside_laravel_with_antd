import React from "react";
import { Tag } from "antd";
import PageHeader from "../../../components/PageHeader";
import RecordDrawers from "../../../components/RecordDrawers";
import ResourceTable from "../../../components/ResourceTable";
import TableTools from "../../../components/TableTools";
import usePortalFilter from "../../../hooks/usePortalFilter";
import useTable from "../../../hooks/useTable";
import MenuSwitch from "../components/MenuSwitch";

const columnsWith = (portalFilter) => [
    {
        title: "Module",
        key: "search",
        searchPlaceholder: "Search by module",
        dataIndex: "name",
        render: (name, { key }) => (
            <>
                <div className="font-semibold">{name}</div>
                <div className="text-muted">{key}</div>
            </>
        ),
    },
    {
        title: "Portal",
        ...portalFilter,
        dataIndex: "portal",
        render: (portal) => <Tag className="m-0">{portal}</Tag>,
    },
    { title: "Menu group", dataIndex: "group" },
    {
        title: "In the menu",
        key: "is_hidden",
        filters: [
            { text: "Shown", value: 0 },
            { text: "Hidden", value: 1 },
        ],
        filterMultiple: false,
        dataIndex: "is_hidden",
        copyText: (isHidden) => (isHidden ? "Hidden" : "Shown"),
        render: (_, module) => <MenuSwitch module={module} />,
    },
];

const permissions = {
    title: "Permissions",
    dataIndex: "permissions",
    render: (names) => (
        <div className="flex flex-wrap gap-1">
            {names.map((name) => (
                <Tag key={name} className="m-0">
                    {name}
                </Tag>
            ))}
        </div>
    ),
};

const summary = ({ key }) => ({ subtitle: key });

// Modules are written in each module.json and saved by php artisan modules:sync.
// Here they are only shown or hidden, portal by portal.
export default function ModulesPage() {
    const columns = columnsWith(usePortalFilter());
    const table = useTable("modules", columns);

    return (
        <div className="flex flex-col gap-4">
            <PageHeader
                title="Module Lookups"
                titleExtra={<TableTools table={table} />}
                subtitle="Show or hide the modules of each portal. A hidden module leaves the menu and its page does not open."
            />
            <ResourceTable resource="modules" table={table} />
            <RecordDrawers
                resource="modules"
                title="module"
                fields={[...columns, permissions]}
                summary={summary}
                hasActivity
            />
        </div>
    );
}
