import React from "react";
import { Switch, Tag } from "antd";
import { useResourceAction } from "../../../hooks/useResource";
import { refreshSession } from "../../../gateway/session";

// Shows the module in its portal's menu, or takes it out.
export default function MenuSwitch({ module }) {
    const { id, name, portal, is_hidden, can } = module;
    const toggle = useResourceAction("modules", is_hidden ? "show" : "hide");

    if (!can.hide) {
        return is_hidden ? <Tag color="warning">Hidden</Tag> : <Tag color="success">Shown</Tag>;
    }

    return (
        <Switch
            checked={!is_hidden}
            loading={toggle.isPending}
            checkedChildren="Shown"
            unCheckedChildren="Hidden"
            aria-label={`Show ${name} in ${portal}`}
            // This app's own menu comes with the signed-in user.
            onChange={() => toggle.mutate(id, { onSuccess: refreshSession })}
        />
    );
}
