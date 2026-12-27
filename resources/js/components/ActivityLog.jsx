import React from "react";
import { DeleteOutlined, EditOutlined, HistoryOutlined, PlusOutlined } from "@ant-design/icons";
import { Alert, Button, Pagination, Skeleton } from "antd";
import errorMessage from "../utils/errorMessage";
import { formatDateTime } from "../utils/formatDate";
import ActivityChanges from "./ActivityChanges";

const EVENTS = {
    created: { verb: "added", icon: <PlusOutlined />, color: "bg-emerald-500" },
    updated: { verb: "changed", icon: <EditOutlined />, color: "bg-primary" },
    deleted: { verb: "deleted", icon: <DeleteOutlined />, color: "bg-red-500" },
};

function Entry({ entry, title, isLast }) {
    const { verb, icon, color } = EVENTS[entry.event] ?? EVENTS.updated;

    return (
        <li className="relative flex gap-3 pb-6 last:pb-0">
            {!isLast && <span className="absolute start-4 top-9 bottom-1 w-px bg-divider" />}
            <span className={`grid size-8 flex-none place-items-center rounded-full text-white ${color}`}>
                {icon}
            </span>
            <div className="min-w-0 flex-1">
                <div>
                    <span className="font-semibold">{entry.by.name}</span> {verb} this {title}
                </div>
                <div className="text-xs text-muted wrap-anywhere">
                    {[formatDateTime(entry.at), entry.by.email].filter(Boolean).join(" · ")}
                </div>
                <ActivityChanges entry={entry} className="mt-2" />
            </div>
        </li>
    );
}

// Who changed a record, when, and what it was before. `query` asks for
// /api/{resource}/{id}/activities.
export default function ActivityLog({ query, title, onPage }) {
    const { data, error, isPending, refetch } = query;

    if (isPending) return <Skeleton active avatar />;
    if (error) {
        return (
            <Alert
                type="error"
                showIcon
                title={errorMessage(error)}
                action={<Button size="small" onClick={() => refetch()}>Try again</Button>}
            />
        );
    }

    const { data: entries, meta } = data;
    if (!entries.length) {
        return (
            <div className="flex flex-col items-center gap-2 py-12 text-center">
                <span className="grid size-12 place-items-center rounded-full bg-primary/10 text-xl text-primary dark:text-ink">
                    <HistoryOutlined />
                </span>
                <div className="font-semibold">Nothing recorded yet</div>
                <div className="max-w-xs text-muted">
                    Every change made from now on is listed here, with who made it.
                </div>
            </div>
        );
    }

    return (
        <div className="flex flex-col gap-6">
            <ol>
                {entries.map((entry, index) => (
                    <Entry
                        key={entry.id}
                        entry={entry}
                        title={title}
                        isLast={index === entries.length - 1}
                    />
                ))}
            </ol>
            <Pagination
                align="center"
                size="small"
                hideOnSinglePage
                showSizeChanger={false}
                current={meta.current_page}
                pageSize={meta.per_page}
                total={meta.total}
                onChange={onPage}
            />
        </div>
    );
}
