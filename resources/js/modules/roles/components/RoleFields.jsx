import React from "react";
import { CheckOutlined } from "@ant-design/icons";
import { Form, Input } from "antd";
import PortalSelect from "../../../components/PortalSelect";
import FormSection from "../../../components/FormSection";
import PermissionPicker from "./PermissionPicker";

const NEW_ROLE_HINTS = [
    "Choose the portal first. Its modules then appear in Permissions.",
    "The role works in this portal only.",
    "Give the role to people on the Users page.",
];
const OLD_ROLE_HINTS = [
    "A role stays in its portal.",
    "Changes apply to every user who has this role.",
];

export default function RoleFields({ isNew, isDefault }) {
    const form = Form.useFormInstance();
    const portalId = Form.useWatch("portal_id", form);

    return (
        <div className="grid items-start gap-4 lg:grid-cols-[18rem_minmax(0,1fr)]">
            <FormSection number={1} title="Role details" subtitle="Its portal and its name">
                <div className="p-4">
                    <Form.Item
                        name="portal_id"
                        label="Portal"
                        rules={[{ required: true, message: "Choose a portal." }]}
                    >
                        <PortalSelect
                            disabled={!isNew}
                            // Another portal has other modules.
                            onSelect={() => form.setFieldValue("permissions", [])}
                        />
                    </Form.Item>
                    <Form.Item
                        name="name"
                        label="Role"
                        extra={isDefault && "A default role keeps its name. You can change its permissions."}
                        rules={[
                            { required: true, message: "Enter a name." },
                            { min: 3, message: "Use at least 3 characters." },
                        ]}
                    >
                        <Input placeholder="Librarian, Registrar, ..." disabled={isDefault} />
                    </Form.Item>
                    <ul className="flex flex-col gap-2 rounded-app bg-primary/5 p-3 text-xs">
                        {(isNew ? NEW_ROLE_HINTS : OLD_ROLE_HINTS).map((hint) => (
                            <li key={hint} className="flex items-start gap-2">
                                <CheckOutlined className="mt-0.5 text-primary dark:text-ink" />
                                {hint}
                            </li>
                        ))}
                    </ul>
                </div>
            </FormSection>
            <Form.Item name="permissions" className="mb-0 min-w-0">
                <PermissionPicker key={portalId} portalId={portalId} />
            </Form.Item>
        </div>
    );
}
