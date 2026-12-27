import React from "react";
import { Button, Popconfirm } from "antd";
import { useResourceAction } from "../../../hooks/useResource";

// Closes the portal to visitors, or opens it again.
export default function MaintenanceToggle({ portal }) {
    const { id, name, is_down } = portal;
    const toggle = useResourceAction("portals", is_down ? "bring-up" : "take-down");

    // Ending it would not open a paused portal.
    if (portal.status !== "active") return <span className="text-muted">Not while paused</span>;

    return (
        <Popconfirm
            title={is_down ? `Open ${name} again?` : `Put ${name} in maintenance?`}
            description={
                is_down
                    ? "Everyone can use it again."
                    : "Visitors see the maintenance message. Only people with the key link can get in."
            }
            okText={is_down ? "Open portal" : "Start maintenance"}
            okButtonProps={{ danger: !is_down }}
            onConfirm={() => toggle.mutateAsync(id).catch(() => {})}
        >
            <Button size="small" danger={!is_down}>
                {is_down ? "End maintenance" : "Start maintenance"}
            </Button>
        </Popconfirm>
    );
}
