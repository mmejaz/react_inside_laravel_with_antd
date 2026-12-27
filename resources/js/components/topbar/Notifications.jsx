import React, { useState } from "react";
import { BellOutlined, CheckCircleOutlined, UserAddOutlined, WalletOutlined } from "@ant-design/icons";
import { Badge, Button, Popover, Tag } from "antd";
import TopbarButton from "./TopbarButton";

// Sample messages until Laravel sends real ones.
const SAMPLE = [
    {
        id: 1,
        title: "New admission",
        text: "Ayesha Khan applied for ICS.",
        time: "5 min ago",
        icon: <UserAddOutlined />,
        tone: "bg-primary/10 text-primary",
        unread: true,
    },
    {
        id: 2,
        title: "Fee received",
        text: "Bilal Ahmed paid the December fee.",
        time: "1 hour ago",
        icon: <WalletOutlined />,
        tone: "bg-green-500/10 text-green-500",
        unread: true,
    },
    {
        id: 3,
        title: "Attendance marked",
        text: "FSc attendance is complete for today.",
        time: "3 hours ago",
        icon: <CheckCircleOutlined />,
        tone: "bg-purple-500/10 text-purple-500",
        unread: false,
    },
];

export default function Notifications() {
    const [items, setItems] = useState(SAMPLE);
    const unread = items.filter((item) => item.unread).length;

    // Without an id, marks all of them.
    const markRead = (id) =>
        setItems(items.map((item) => (!id || item.id === id ? { ...item, unread: false } : item)));

    const panel = (
        <div className="w-96 max-w-[calc(100vw-5rem)]">
            <div className="flex flex-wrap items-center gap-x-2 border-b border-divider px-4 py-3">
                <span className="text-base font-semibold">Notifications</span>
                <Tag color="warning">Sample data</Tag>
                <Button
                    type="link"
                    size="small"
                    className="ms-auto px-0"
                    disabled={!unread}
                    onClick={() => markRead()}
                >
                    Mark all as read
                </Button>
            </div>
            <div className="max-h-96 overflow-y-auto p-2">
                {items.map((item) => (
                    <button
                        key={item.id}
                        type="button"
                        onClick={() => markRead(item.id)}
                        className="flex w-full cursor-pointer items-start gap-3 rounded-app border-0 bg-transparent p-2 text-start text-ink transition-colors hover:bg-primary/5"
                    >
                        <span
                            className={`grid size-10 flex-none place-items-center rounded-full text-base ${item.tone}`}
                        >
                            {item.icon}
                        </span>
                        <span className="min-w-0 flex-1">
                            <span className={`block ${item.unread ? "font-semibold" : ""}`}>
                                {item.title}
                            </span>
                            <span className="block text-muted">{item.text}</span>
                            <span className="block text-xs text-muted">{item.time}</span>
                        </span>
                        {item.unread && (
                            <span
                                role="img"
                                aria-label="Unread"
                                className="mt-1.5 size-2 flex-none rounded-full bg-primary"
                            />
                        )}
                    </button>
                ))}
            </div>
        </div>
    );

    return (
        <Popover
            trigger="click"
            placement="bottomRight"
            arrow={false}
            // Below the search window, which Ctrl+K can open over it.
            zIndex={900}
            content={panel}
            classNames={{ container: "p-0" }}
        >
            <Badge count={unread} size="small" offset={[-8, 8]}>
                <TopbarButton label="Notifications" icon={<BellOutlined />} />
            </Badge>
        </Popover>
    );
}
