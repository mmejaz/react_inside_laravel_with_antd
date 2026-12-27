import React from "react";
import { Tag } from "antd";
import { Link } from "react-router-dom";
import ActivityChanges from "../../../components/ActivityChanges";
import PageHeader from "../../../components/PageHeader";
import RecordDrawers from "../../../components/RecordDrawers";
import ResourceTable from "../../../components/ResourceTable";
import TableTools from "../../../components/TableTools";
import useBranchFilter from "../../../hooks/useBranchFilter";
import useCan from "../../../hooks/useCan";
import usePortalFilter from "../../../hooks/usePortalFilter";
import useTable from "../../../hooks/useTable";
import formatDate, { formatDateTime, formatTime } from "../../../utils/formatDate";
import labelOf from "../../../utils/labelOf";

const MODULES = {
    users: "Users",
    roles: "Roles",
    portals: "Portals",
    modules: "Module Lookups",
    branches: "Branches",
    students: "Students",
    teachers: "Teachers",
};

const EVENTS = {
    created: { label: "Added", color: "success" },
    updated: { label: "Changed", color: "processing" },
    deleted: { label: "Deleted", color: "error" },
};

const summaryOf = ({ changes, notes }) =>
    [...changes.map(({ field }) => labelOf(field)), ...notes].join(", ");

const who = {
    title: "By",
    dataIndex: "by",
    copyText: ({ email }) => email,
    render: ({ name, email }) => (
        <>
            <div className="font-semibold">{name}</div>
            <div className="text-muted">{email}</div>
        </>
    ),
};
const when = { title: "When", dataIndex: "at", copyText: formatDateTime, render: formatDateTime };
const event = {
    title: "Action",
    key: "event",
    filters: Object.entries(EVENTS).map(([value, { label }]) => ({ text: label, value })),
    filterMultiple: false,
    dataIndex: "event",
    copyText: (name) => EVENTS[name].label,
    render: (name) => (
        <Tag color={EVENTS[name].color} className="m-0">
            {EVENTS[name].label}
        </Tag>
    ),
};
const module = {
    title: "Module",
    key: "module",
    filters: Object.entries(MODULES).map(([value, text]) => ({ text, value })),
    filterMultiple: false,
    dataIndex: "module",
    copyText: (name) => MODULES[name],
    render: (name) => MODULES[name],
};

const namesColumn = (title, dataIndex, none) => ({
    title,
    dataIndex,
    copyText: (names) => names.join(", "),
    render: (names) =>
        names.length ? (
            <div className="flex flex-wrap gap-1">
                {names.map((name) => (
                    <Tag key={name} className="m-0">
                        {name}
                    </Tag>
                ))}
            </div>
        ) : (
            <span className="text-muted">{none}</span>
        ),
});
const portal = namesColumn("Portal", "portals", "No portal");
// Roles, portals and modules are the same in every branch.
const branch = namesColumn("Branch", "branches", "No branch");

const columnsWith = (portalFilter, branchFilter) => [
    {
        title: "Record",
        key: "search",
        searchPlaceholder: "Search by record or person",
        dataIndex: "name",
        render: (name) => <span className="font-semibold">{name}</span>,
    },
    module,
    { ...portal, ...portalFilter },
    { ...branch, ...branchFilter },
    event,
    {
        title: "What changed",
        dataIndex: "changes",
        copyText: (_, entry) => summaryOf(entry),
        render: (_, entry) => <div className="max-w-80 truncate">{summaryOf(entry)}</div>,
    },
    who,
    {
        ...when,
        render: (at) => (
            <>
                <div>{formatDate(at)}</div>
                <div className="text-muted">{formatTime(at)}</div>
            </>
        ),
    },
];

function RecordLink({ entry }) {
    const can = useCan();

    if (!entry.record_exists) return "Deleted, or now in a branch you are not looking at";
    if (!can(`${entry.module}.view`)) return "Your role does not allow opening it";
    return <Link to={`/${entry.module}?drawer=view&id=${entry.record_id}`}>Open {entry.name}</Link>;
}

const fields = [
    portal,
    branch,
    event,
    who,
    when,
    { title: "Record", dataIndex: "record_id", render: (_, entry) => <RecordLink entry={entry} /> },
    {
        title: "What changed",
        dataIndex: "changes",
        render: (_, entry) => <ActivityChanges entry={entry} />,
    },
];

const summary = (entry) => ({ subtitle: MODULES[entry.module] });

// Only for viewing: ActivityService writes an entry with every change.
export default function ActivityLogsPage() {
    const table = useTable("activity-logs", columnsWith(usePortalFilter(), useBranchFilter()));

    return (
        <div className="flex flex-col gap-4">
            <PageHeader
                title="Activity Logs"
                titleExtra={<TableTools table={table} />}
                subtitle="Who added, changed or deleted what, and when."
            />
            <ResourceTable resource="activity-logs" table={table} />
            <RecordDrawers
                resource="activity-logs"
                title="activity"
                fields={fields}
                summary={summary}
            />
        </div>
    );
}
