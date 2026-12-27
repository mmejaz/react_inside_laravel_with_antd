import React from "react";
import { Form, Input, Select } from "antd";
import useBranch from "../hooks/useBranch";
import FormDrawer from "./FormDrawer";
import FormSection from "./FormSection";
import PasswordFields from "./PasswordFields";
import ProfileFields from "./ProfileFields";

function BranchField({ current }) {
    const { branches } = useBranch();

    return (
        <Form.Item name="branch_id" label="Branch" rules={[{ required: true, message: "Choose the branch." }]}>
            <Select
                placeholder="Choose the branch"
                notFoundContent="You are not in a branch yet"
                showSearch={{ optionFilterProp: "label" }}
                options={branches.map(({ id, name, is_active }) => ({
                    value: id,
                    label: is_active ? name : `${name} (paused)`,
                    // Nobody new goes into a paused branch.
                    disabled: !is_active && id !== current,
                }))}
            />
        </Form.Item>
    );
}

// The form of a student or teacher: a user with a login, a branch and personal
// details. `children` are the fields only this kind of person has, under the
// heading `section` ({ title, subtitle }). PersonRequest has the same rules.
export default function PersonDrawer({ title, record, section, initialValues, children, ...drawer }) {
    const { branches, branchId } = useBranch();
    const active = branches.filter(({ is_active }) => is_active);
    // The branch of the top bar, or the only one there is.
    const startsIn = active.find(({ id }) => id === branchId || active.length === 1)?.id;

    return (
        <FormDrawer
            {...drawer}
            title={title}
            record={record}
            size={760}
            initialValues={{
                ...record,
                branch_id: record?.branch.id ?? startsIn,
                status: record?.status ?? "active",
                profile: record?.profile ?? {},
                ...initialValues,
            }}
        >
            <div className="flex flex-col gap-4">
                <FormSection number={1} title="Account" subtitle="Their name, branch and login">
                    <div className="grid gap-x-4 px-4 pt-4 sm:grid-cols-2">
                        <Form.Item name="name" label="Name" rules={[{ required: true, message: "Enter a name." }]}>
                            <Input />
                        </Form.Item>
                        <BranchField current={record?.branch.id} />
                        <Form.Item
                            name="email"
                            label="Email"
                            extra={
                                record
                                    ? "The email and password are changed on the Users page."
                                    : "They log in with it."
                            }
                            className="sm:col-span-2"
                            rules={[
                                { required: true, message: "Enter an email." },
                                { type: "email", message: "This is not an email address." },
                            ]}
                        >
                            <Input disabled={Boolean(record)} />
                        </Form.Item>
                        {!record && <PasswordFields isNew />}
                    </div>
                </FormSection>
                <FormSection number={2} {...section}>
                    <div className="grid gap-x-4 px-4 pt-4 sm:grid-cols-2">{children}</div>
                </FormSection>
                <FormSection number={3} title="Profile" subtitle="Personal details, the same as on the Users page">
                    <div className="px-4 pt-4">
                        <ProfileFields isRequired />
                    </div>
                </FormSection>
            </div>
        </FormDrawer>
    );
}
