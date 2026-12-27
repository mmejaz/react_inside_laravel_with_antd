import React from "react";
import { Form, Input, Switch } from "antd";
import FormDrawer from "../../../components/FormDrawer";
import { refreshSession } from "../../../gateway/session";

export default function BranchDrawer({ record, ...drawer }) {
    return (
        <FormDrawer
            {...drawer}
            resource="branches"
            title="branch"
            record={record}
            initialValues={record ?? undefined}
            // The top bar lists the branches too.
            onSaved={refreshSession}
        >
            <Form.Item name="name" label="Name" rules={[{ required: true, message: "Enter a name." }]}>
                <Input placeholder="Lahore Campus" />
            </Form.Item>
            <Form.Item
                name="code"
                label="Code"
                normalize={(value) => value.toUpperCase()}
                extra="A short code of letters and numbers."
                rules={[
                    { required: true, message: "Enter a code." },
                    { pattern: /^[A-Z0-9]+$/, message: "Use only letters and numbers, without spaces." },
                ]}
            >
                <Input placeholder="LHR" maxLength={10} />
            </Form.Item>
            <Form.Item name="city" label="City" rules={[{ required: true, message: "Enter the city." }]}>
                <Input placeholder="Lahore" />
            </Form.Item>
            <Form.Item
                name="phone"
                label="Phone"
                rules={[
                    {
                        pattern: /^[0-9+() -]{7,20}$/,
                        message: "Enter a phone number, such as 042 1234567.",
                    },
                ]}
            >
                <Input type="tel" placeholder="042 1234567" />
            </Form.Item>
            <Form.Item name="address" label="Address">
                <Input.TextArea autoSize={{ minRows: 2 }} maxLength={500} />
            </Form.Item>
            {record && (
                <Form.Item
                    name="is_active"
                    label="Status"
                    valuePropName="checked"
                    extra="Nobody new can be put in a paused branch. Its people stay in it."
                >
                    <Switch checkedChildren="Active" unCheckedChildren="Paused" />
                </Form.Item>
            )}
        </FormDrawer>
    );
}
