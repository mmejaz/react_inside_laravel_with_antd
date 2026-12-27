import React from "react";
import { CheckOutlined, KeyOutlined, LinkOutlined, ReloadOutlined } from "@ant-design/icons";
import { Button, Popconfirm, Tooltip, Typography } from "antd";
import { useResourceAction } from "../../../hooks/useResource";

const copyable = (text, label, icon) => ({
    text,
    icon: [icon, <CheckOutlined key="copied" />],
    tooltips: [label, "Copied"],
});

// The link with the key in it opens the portal during maintenance.
export default function BypassAccess({ portal }) {
    const renew = useResourceAction("portals", "regenerate-key");

    if (portal.status !== "active") return <span className="text-muted">Not while paused</span>;

    return (
        <div className="flex items-center gap-2">
            {portal.bypass_link ? (
                <Typography.Link
                    href={portal.bypass_link}
                    target="_blank"
                    rel="noopener noreferrer"
                    copyable={copyable(portal.bypass_link, "Copy key link", <LinkOutlined key="copy" />)}
                >
                    Open with key
                </Typography.Link>
            ) : (
                <span className="text-muted">Add a link first</span>
            )}
            <Typography.Text
                copyable={copyable(portal.maintenance_secret_key, "Copy key only", <KeyOutlined key="copy" />)}
            />
            <Popconfirm
                title="Make a new bypass key?"
                description="The old key and link stop working."
                okText="Make new key"
                onConfirm={() => renew.mutateAsync(portal.id).catch(() => {})}
            >
                <Tooltip title="New bypass key">
                    <Button
                        type="text"
                        size="small"
                        aria-label="New bypass key"
                        icon={<ReloadOutlined />}
                    />
                </Tooltip>
            </Popconfirm>
        </div>
    );
}
