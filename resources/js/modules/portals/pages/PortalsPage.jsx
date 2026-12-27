import React from "react";
import { PlusOutlined } from "@ant-design/icons";
import { Button, Tag, Typography } from "antd";
import PageHeader from "../../../components/PageHeader";
import RecordDrawers from "../../../components/RecordDrawers";
import ResourceTable from "../../../components/ResourceTable";
import TableTools from "../../../components/TableTools";
import useCan from "../../../hooks/useCan";
import useDrawerUrl from "../../../hooks/useDrawerUrl";
import useTable from "../../../hooks/useTable";
import formatDate from "../../../utils/formatDate";
import BypassAccess from "../components/BypassAccess";
import MaintenanceToggle from "../components/MaintenanceToggle";
import PortalDrawer from "../components/PortalDrawer";

const columns = [
    {
        title: "Portal",
        key: "search",
        searchPlaceholder: "Search by name or slug",
        dataIndex: "name",
        render: (name, { slug, is_this_app }) => (
            <div className="flex items-center gap-3">
                <span className="grid size-9 flex-none place-items-center rounded-app bg-primary/10 text-xs font-bold text-primary">
                    {slug.slice(0, 3)}
                </span>
                <div>
                    <div className="flex items-center gap-2 font-semibold">
                        {name}
                        {is_this_app && <Tag color="processing">This app</Tag>}
                    </div>
                    <div className="text-muted">{slug}</div>
                </div>
            </div>
        ),
    },
    {
        title: "Link",
        dataIndex: "portal_link",
        render: (link) =>
            link ? (
                <Typography.Link href={link} target="_blank" rel="noopener noreferrer">
                    {new URL(link).host}
                </Typography.Link>
            ) : (
                <span className="text-muted">No link</span>
            ),
    },
    {
        title: "State",
        key: "is_down",
        filters: [
            { text: "Online", value: 0 },
            { text: "Maintenance", value: 1 },
        ],
        filterMultiple: false,
        dataIndex: "is_down",
        copyText: (isDown, { status }) => (status !== "active" ? "Closed" : isDown ? "Maintenance" : "Online"),
        render: (isDown, { status, down_at }) =>
            status !== "active" ? (
                <Tag>Closed</Tag>
            ) : isDown ? (
                <>
                    <Tag color="error">Maintenance</Tag>
                    <div className="mt-1 text-xs text-muted">since {formatDate(down_at)}</div>
                </>
            ) : (
                <Tag color="success">Online</Tag>
            ),
    },
    {
        title: "Status",
        key: "status",
        filters: [
            { text: "Active", value: "active" },
            { text: "Paused", value: "inactive" },
        ],
        filterMultiple: false,
        dataIndex: "status",
        copyText: (status) => (status === "active" ? "Active" : "Paused"),
        render: (status) =>
            status === "active" ? <Tag color="success">Active</Tag> : <Tag color="warning">Paused</Tag>,
    },
];

const summary = ({ slug, is_this_app }) => ({
    subtitle: slug,
    avatar: <span className="text-base">{slug.slice(0, 3)}</span>,
    tags: is_this_app && (
        <Tag color="processing" className="m-0">
            This app
        </Tag>
    ),
});

// What the view screen shows.
const fields = [
    ...columns,
    { title: "Description", dataIndex: "description" },
    { title: "Maintenance message", dataIndex: "maintenance_message" },
];

// For those who may edit portals.
const editorColumns = [
    {
        title: "Maintenance",
        key: "maintenance",
        // This app cannot close itself: nobody could open it again.
        render: (_, portal) => !portal.is_this_app && <MaintenanceToggle portal={portal} />,
    },
    {
        title: "Key link",
        key: "bypass",
        render: (_, portal) => !portal.is_this_app && <BypassAccess portal={portal} />,
    },
];

export default function PortalsPage() {
    const can = useCan();
    const { open } = useDrawerUrl();
    const table = useTable(
        "portals",
        can("portals.edit") ? [...columns, ...editorColumns] : columns
    );

    return (
        <div className="flex flex-col gap-4">
            <PageHeader
                title="Portals"
                titleExtra={<TableTools table={table} />}
                subtitle="The college's applications, their links and maintenance mode."
                extra={
                    can("portals.add") && (
                        <Button type="primary" icon={<PlusOutlined />} onClick={() => open("create")}>
                            Add portal
                        </Button>
                    )
                }
            />
            <ResourceTable resource="portals" table={table} />
            <RecordDrawers
                resource="portals"
                title="portal"
                Form={PortalDrawer}
                fields={fields}
                summary={summary}
            />
        </div>
    );
}
