import React from "react";
import { CheckCircleFilled, KeyOutlined, LockOutlined, SafetyOutlined } from "@ant-design/icons";
import { useMutation } from "@tanstack/react-query";
import { Alert, App, Button, Form, Input, Progress, theme } from "antd";
import { useUser } from "../../../hooks/useAuth";
import api from "../../../gateway/api";
import errorMessage from "../../../utils/errorMessage";
import { PASSWORD_RULES, strongPassword } from "../../../utils/passwordRules";
import showFormErrors from "../../../utils/showFormErrors";
import SplitCard from "./SplitCard";

function strengthOf(password, token) {
    const met = PASSWORD_RULES.filter(({ isMet }) => isMet(password)).length;
    if (met <= 2) return { label: "Weak", percent: 25, color: token.colorError };
    if (met < PASSWORD_RULES.length) return { label: "Fair", percent: 50, color: token.colorWarning };
    if (password.length < 12) return { label: "Good", percent: 75, color: token.colorInfo };
    return { label: "Strong", percent: 100, color: token.colorSuccess };
}

function Strength({ password }) {
    const { token } = theme.useToken();
    const { label, percent, color } = strengthOf(password, token);

    return (
        <div className="mb-6 flex items-center gap-3" aria-live="polite">
            <Progress steps={4} percent={percent} strokeColor={color} showInfo={false} />
            <span>{label}</span>
        </div>
    );
}

function Requirements({ password }) {
    return (
        <>
            <h3 className="mb-1 flex items-center gap-2 font-semibold">
                <SafetyOutlined className="text-primary" />
                Password requirements
            </h3>
            <p className="text-muted">Your new password must have:</p>
            <ul className="my-4 flex flex-col gap-2.5">
                {PASSWORD_RULES.map(({ label, isMet }) => {
                    const met = isMet(password);
                    return (
                        <li key={label} className={`flex items-center gap-2.5 ${met ? "" : "text-muted"}`}>
                            {met ? (
                                <CheckCircleFilled className="text-lg text-green-600" aria-label="Done:" />
                            ) : (
                                <span className="size-4.5 rounded-full border border-current/40 bg-container" />
                            )}
                            {label}
                        </li>
                    );
                })}
            </ul>
            <Alert
                type="info"
                showIcon
                title="Tip"
                description="A short sentence that only you know is strong and easy to remember."
            />
        </>
    );
}

export default function PasswordCard() {
    const [form] = Form.useForm();
    const { message } = App.useApp();
    const { email } = useUser();
    const password = Form.useWatch("password", form) ?? "";

    const save = useMutation({
        mutationFn: (values) => api.put("user/password", values),
        onSuccess: () => {
            message.success("Password updated.");
            form.resetFields();
        },
        onError: (error) => {
            message.error(errorMessage(error));
            showFormErrors(form, error);
        },
    });

    return (
        <SplitCard icon={<KeyOutlined />} title="Update password" aside={<Requirements password={password} />}>
            <Form form={form} name="password" layout="vertical" onFinish={save.mutate}>
                {/* Tells password managers whose password this is. */}
                <input type="text" autoComplete="username" value={email} readOnly className="hidden" />
                <Form.Item
                    name="current_password"
                    label="Current password"
                    rules={[{ required: true, message: "Enter your current password." }]}
                >
                    <Input.Password prefix={<KeyOutlined />} autoComplete="current-password" />
                </Form.Item>
                <Form.Item
                    name="password"
                    label="New password"
                    dependencies={["current_password"]}
                    rules={[
                        { required: true, message: "Enter a new password." },
                        strongPassword,
                        ({ getFieldValue }) => ({
                            validator: (_, value) =>
                                value && value === getFieldValue("current_password")
                                    ? Promise.reject(new Error("Choose another password than your current one."))
                                    : Promise.resolve(),
                        }),
                    ]}
                >
                    <Input.Password prefix={<LockOutlined />} autoComplete="new-password" />
                </Form.Item>
                {password && <Strength password={password} />}
                <Form.Item
                    name="password_confirmation"
                    label="Confirm new password"
                    extra="You will be signed out on your other devices."
                    dependencies={["password"]}
                    rules={[
                        { required: true, message: "Enter the new password again." },
                        ({ getFieldValue }) => ({
                            validator: (_, value) =>
                                !value || value === getFieldValue("password")
                                    ? Promise.resolve()
                                    : Promise.reject(new Error("The passwords do not match.")),
                        }),
                    ]}
                >
                    <Input.Password prefix={<LockOutlined />} autoComplete="new-password" />
                </Form.Item>
                <div className="flex justify-end gap-2 border-t border-divider pt-4">
                    <Button htmlType="reset" disabled={save.isPending}>
                        Clear
                    </Button>
                    <Button type="primary" htmlType="submit" loading={save.isPending}>
                        Update password
                    </Button>
                </div>
            </Form>
        </SplitCard>
    );
}
