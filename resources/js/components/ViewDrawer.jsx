import React, { useState } from "react";
import {
    CalendarOutlined,
    ClockCircleOutlined,
    DeleteOutlined,
    EditOutlined,
    HistoryOutlined,
    ProfileOutlined,
} from "@ant-design/icons";
import { Alert, Avatar, Button, Drawer, Segmented } from "antd";
import { useResourceItem, useResourceList } from "../hooks/useResource";
import errorMessage from "../utils/errorMessage";
import { formatDateTime } from "../utils/formatDate";
import ActivityLog from "./ActivityLog";

const isEmpty = (value) => value === null || value === undefined || value === "";

function DateCard({ icon, label, date, by }) {
    return (
        <div className="flex items-center gap-3 rounded-app border border-divider p-3">
            <span className="grid size-9 flex-none place-items-center rounded-app bg-primary/10 text-primary dark:text-ink">
                {icon}
            </span>
            <div className="min-w-0">
                <div className="text-xs text-muted">{label}</div>
                <div className="font-medium">{formatDateTime(date)}</div>
                {by && <div className="truncate text-xs text-muted">by {by}</div>}
            </div>
        </div>
    );
}

function Details({ record, fields, more, createdBy, changedBy }) {
    return (
        <div className="flex flex-col gap-4">
            <dl className="divide-y divide-divider rounded-app border border-divider">
                {fields.map(({ title, dataIndex, render = (value) => value }) => (
                    <div key={dataIndex} className="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:gap-4">
                        <dt className="flex-none text-muted sm:w-36">{title}</dt>
                        <dd className="min-w-0 flex-1 wrap-anywhere">
                            {isEmpty(record[dataIndex]) ? "—" : render(record[dataIndex], record)}
                        </dd>
                    </div>
                ))}
            </dl>
            {more?.(record)}
            {record.created_at && (
                <div className="grid gap-3 sm:grid-cols-2">
                    <DateCard
                        icon={<CalendarOutlined />}
                        label="Created"
                        date={record.created_at}
                        by={createdBy}
                    />
                    <DateCard
                        icon={<ClockCircleOutlined />}
                        label="Last changed"
                        date={record.updated_at}
                        by={changedBy}
                    />
                </div>
            )}
        </div>
    );
}

// One record, read only, with its history. `fields` are written like table
// columns; the name is shown at the top, with what `summary(record)` gives:
// { subtitle, tags, avatar }. `more(record)` can add something below the fields.
export default function ViewDrawer({
    resource,
    title,
    id,
    fields,
    summary,
    more,
    hasActivity,
    open,
    onClose,
    onOpen,
}) {
    const [tab, setTab] = useState("details");
    const [page, setPage] = useState(1);
    const { data, error, isPending } = useResourceItem(resource, id, { staleTime: 0 });
    const activitiesOf = `${resource}/${id}/activities`;
    const latest = useResourceList(activitiesOf, { page: 1 }, { staleTime: 0, enabled: hasActivity });
    const activities = useResourceList(activitiesOf, { page }, { staleTime: 0, enabled: hasActivity });

    const record = data?.data;
    const { subtitle, tags, avatar } = record ? summary(record) : {};
    const count = latest.data?.meta.total;

    return (
        <Drawer
            title={`View ${title}`}
            open={open}
            onClose={onClose}
            size={640}
            loading={isPending}
            classNames={{ wrapper: "max-w-full", body: record ? "p-0" : "" }}
            footer={
                <div className="flex justify-end gap-2">
                    {record?.can.delete && (
                        <Button danger icon={<DeleteOutlined />} onClick={() => onOpen("delete", id)}>
                            Delete
                        </Button>
                    )}
                    {record?.can.update && (
                        <Button type="primary" icon={<EditOutlined />} onClick={() => onOpen("edit", id)}>
                            Edit
                        </Button>
                    )}
                    <Button onClick={onClose}>Close</Button>
                </div>
            }
        >
            {record ? (
                <>
                    <div className="flex items-center gap-4 bg-linear-to-br from-primary/20 to-primary/5 px-6 py-6">
                        <Avatar size={64} className="flex-none bg-primary text-2xl font-semibold text-white">
                            {avatar ?? record.name.charAt(0).toUpperCase()}
                        </Avatar>
                        <div className="min-w-0">
                            <div className="text-xl font-bold wrap-anywhere">{record.name}</div>
                            {subtitle && <div className="text-muted wrap-anywhere">{subtitle}</div>}
                            {tags && <div className="mt-2 flex flex-wrap gap-1">{tags}</div>}
                        </div>
                    </div>
                    <div className="flex flex-col gap-5 p-6">
                        {hasActivity && (
                            <Segmented
                                block
                                aria-label="Details or activity"
                                value={tab}
                                onChange={setTab}
                                options={[
                                    { value: "details", label: "Details", icon: <ProfileOutlined /> },
                                    {
                                        value: "activity",
                                        label: count ? `Activity (${count})` : "Activity",
                                        icon: <HistoryOutlined />,
                                    },
                                ]}
                            />
                        )}
                        {tab === "details" ? (
                            <Details
                                record={record}
                                fields={fields.filter(({ dataIndex }) => !["name", "created_at"].includes(dataIndex))}
                                more={more}
                                createdBy={latest.data?.created_by}
                                changedBy={latest.data?.data[0]?.by.name}
                            />
                        ) : (
                            <ActivityLog query={activities} title={title} onPage={setPage} />
                        )}
                    </div>
                </>
            ) : (
                error && <Alert type="error" showIcon title={errorMessage(error)} />
            )}
        </Drawer>
    );
}
