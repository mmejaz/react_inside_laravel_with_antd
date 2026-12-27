import React from "react";
import { Form, Input, Switch } from "antd";
import FormDrawer from "../../../components/FormDrawer";

// Only an existing portal can be paused or taken down.
function PortalSwitches({ isThisApp }) {
    return (
        <>
            <Form.Item
                name="status"
                label="Status"
                getValueProps={(status) => ({ checked: status === "active" })}
                normalize={(checked) => (checked ? "active" : "inactive")}
                extra={
                    isThisApp
                        ? "This app runs on this portal, so it stays active."
                        : "While it is paused nobody can use the portal, not even with the key link."
                }
            >
                <Switch checkedChildren="Active" unCheckedChildren="Paused" disabled={isThisApp} />
            </Form.Item>
            <Form.Item
                name="is_down"
                label="Maintenance mode"
                valuePropName="checked"
                extra={
                    isThisApp
                        ? "This app runs on this portal, so it cannot be taken down from here."
                        : "Visitors see the message above. The key link still opens the portal."
                }
            >
                <Switch checkedChildren="On" unCheckedChildren="Off" disabled={isThisApp} />
            </Form.Item>
        </>
    );
}

export default function PortalDrawer({ record, ...drawer }) {
    return (
        <FormDrawer
            {...drawer}
            resource="portals"
            title="portal"
            record={record}
            initialValues={record ?? undefined}
        >
            <Form.Item name="name" label="Name" rules={[{ required: true, message: "Enter a name." }]}>
                <Input placeholder="Human Resources" />
            </Form.Item>
            <Form.Item
                name="slug"
                label="Slug"
                normalize={(value) => value.toUpperCase()}
                extra="A short code of letters and numbers."
                rules={[
                    { required: true, message: "Enter a slug." },
                    { pattern: /^[A-Z0-9]+$/, message: "Use only letters and numbers, without spaces." },
                ]}
            >
                <Input placeholder="HR" disabled={record?.is_this_app} />
            </Form.Item>
            <Form.Item
                name="portal_link"
                label="Link"
                rules={[
                    {
                        pattern: /^https?:\/\//i,
                        message: "Enter a full link that starts with http:// or https://.",
                    },
                ]}
            >
                <Input placeholder="https://hr.example.com" />
            </Form.Item>
            <Form.Item name="description" label="Description">
                <Input.TextArea autoSize={{ minRows: 2 }} maxLength={1000} />
            </Form.Item>
            <Form.Item name="maintenance_message" label="Maintenance message">
                <Input.TextArea
                    autoSize={{ minRows: 2 }}
                    maxLength={1000}
                    placeholder="What visitors read while the portal is closed"
                />
            </Form.Item>
            {record && <PortalSwitches isThisApp={record.is_this_app} />}
        </FormDrawer>
    );
}
