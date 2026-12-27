import React from "react";
import { DesktopOutlined, MobileOutlined } from "@ant-design/icons";
import { Alert, Button, Popconfirm, Skeleton, Tag } from "antd";
import errorMessage from "../../../utils/errorMessage";

// A device of a user, with the button that ends what it may do. `device` has
// { name, is_mobile, is_current }, `lines` are shown under the name, and
// `action` is { label, icon, title, description, onConfirm }.
export function DeviceRow({ device: { name, is_mobile, is_current }, lines, action }) {
    return (
        <li className="flex flex-wrap items-center gap-3 px-4 py-3">
            <span className="grid size-9 flex-none place-items-center rounded-app bg-primary/10 text-primary dark:text-ink">
                {is_mobile ? <MobileOutlined /> : <DesktopOutlined />}
            </span>
            <div className="min-w-0 flex-1 basis-48">
                <div className="flex flex-wrap items-center gap-2 font-medium">
                    {name}
                    {is_current && (
                        <Tag color="success" className="m-0">
                            This device
                        </Tag>
                    )}
                </div>
                {lines.map((line) => (
                    <div key={line} className="text-xs text-muted">
                        {line}
                    </div>
                ))}
            </div>
            {action && (
                <Popconfirm
                    title={action.title}
                    description={action.description}
                    okText={action.label}
                    okButtonProps={{ danger: true }}
                    onConfirm={action.onConfirm}
                >
                    <Button danger size="small" icon={action.icon} aria-label={`${action.label} ${name}`}>
                        {action.label}
                    </Button>
                </Popconfirm>
            )}
        </li>
    );
}

// A titled box on the user's view screen. `query` is what the rows come from,
// and `empty` the text without any.
export default function DeviceSection({ title, subtitle, query, empty, children }) {
    const content = () => {
        if (query.error) return <Alert type="error" showIcon title={errorMessage(query.error)} className="m-4" />;
        if (query.isLoading) return <Skeleton active className="p-4" paragraph={{ rows: 1 }} />;
        if (!React.Children.count(children)) return <p className="p-4 text-muted">{empty}</p>;
        return <ul className="divide-y divide-divider">{children}</ul>;
    };

    return (
        <section className="rounded-app border border-divider">
            <header className="border-b border-divider px-4 py-3">
                <h2 className="text-base font-semibold">{title}</h2>
                <p className="text-xs text-muted">{subtitle}</p>
            </header>
            {content()}
        </section>
    );
}
