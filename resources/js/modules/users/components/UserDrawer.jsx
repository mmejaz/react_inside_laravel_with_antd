import React, { useState } from "react";
import { IdcardOutlined, UserOutlined } from "@ant-design/icons";
import { Form, Input, Segmented, Select, Switch } from "antd";
import FormDrawer from "../../../components/FormDrawer";
import PasswordFields from "../../../components/PasswordFields";
import ProfileFields from "../../../components/ProfileFields";
import { refreshSession } from "../../../gateway/session";
import { useUser } from "../../../hooks/useAuth";
import useBranch from "../../../hooks/useBranch";
import BranchesSelect from "./BranchesSelect";
import RolesSelect from "./RolesSelect";

// A Super Admin needs no roles, and is in every branch, so there is nothing to choose.
function AccessFields({ isMe }) {
    const canChange = useUser().is_super_admin && !isMe;
    const isSuperAdmin = Form.useWatch("is_super_admin", { preserve: true });

    return (
        <>
            {canChange && (
                <Form.Item
                    name="is_super_admin"
                    label="Super Admin"
                    valuePropName="checked"
                    extra="Can do everything, in every portal and branch. Logs in to the Admin App only."
                >
                    <Switch />
                </Form.Item>
            )}
            {isSuperAdmin ? (
                <Form.Item label="Branches" extra="A Super Admin works in every branch.">
                    <Select disabled aria-label="Branches" placeholder="Every branch" />
                </Form.Item>
            ) : (
                <>
                    <Form.Item
                        name="roles"
                        label="Roles"
                        extra={
                            isMe
                                ? "You cannot change your own role."
                                : "One role in each portal. They can log in only to a portal where their role has a permission."
                        }
                    >
                        <RolesSelect disabled={isMe} />
                    </Form.Item>
                    <Form.Item
                        name="branches"
                        label="Branches"
                        extra={
                            isMe ? "You cannot change your own branches." : "Where they work or study. One or more."
                        }
                    >
                        <BranchesSelect disabled={isMe} />
                    </Form.Item>
                </>
            )}
        </>
    );
}

export default function UserDrawer({ record, ...drawer }) {
    const me = useUser();
    const isMe = record?.id === me.id;
    const [tab, setTab] = useState("account");
    const { branches, branchId } = useBranch();
    // A new user starts in the branch of the top bar, or in the only one there is.
    const startsIn = branches.filter(
        ({ id, is_active }) => is_active && (id === branchId || branches.length === 1)
    );

    return (
        <FormDrawer
            {...drawer}
            resource="users"
            title="user"
            record={record}
            size={560}
            initialValues={{
                name: record?.name,
                email: record?.email,
                is_super_admin: record?.is_super_admin ?? false,
                roles: record?.roles.map(({ id }) => id) ?? [],
                branches: (record?.branches ?? startsIn).map(({ id }) => id),
                profile: record?.profile ?? {},
            }}
            onInvalid={([field]) => setTab(field === "profile" ? "profile" : "account")}
            // The top bar shows this user's name too.
            onSaved={() => isMe && refreshSession()}
        >
            <Segmented
                block
                aria-label="Account or profile"
                className="mb-5"
                value={tab}
                onChange={setTab}
                options={[
                    { value: "account", label: "Account", icon: <UserOutlined /> },
                    { value: "profile", label: "Profile", icon: <IdcardOutlined /> },
                ]}
            />
            {/* Both are in the form all the time, so one Save saves both. */}
            <div className={tab === "account" ? "" : "hidden"}>
                <Form.Item name="name" label="Name" rules={[{ required: true, message: "Enter a name." }]}>
                    <Input />
                </Form.Item>
                <Form.Item
                    name="email"
                    label="Email"
                    rules={[
                        { required: true, message: "Enter an email." },
                        { type: "email", message: "This is not an email address." },
                    ]}
                >
                    <Input />
                </Form.Item>
                <AccessFields isMe={isMe} />
                {/* One's own is changed on the Password & MFA page. */}
                {!isMe && <PasswordFields isNew={!record} />}
            </div>
            <div className={tab === "profile" ? "" : "hidden"}>
                <ProfileFields />
            </div>
        </FormDrawer>
    );
}
