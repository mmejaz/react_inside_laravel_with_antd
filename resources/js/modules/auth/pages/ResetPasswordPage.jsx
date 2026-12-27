import React from "react";
import { LockOutlined, MailOutlined } from "@ant-design/icons";
import { Form, Input } from "antd";
import { Link, useNavigate, useParams, useSearchParams } from "react-router-dom";
import AuthForm from "../components/AuthForm";
import { useResetPassword } from "../../../hooks/useAuth";
import { PASSWORD_HINT, strongPassword } from "../../../utils/passwordRules";

export default function ResetPassword() {
    const reset = useResetPassword();
    const navigate = useNavigate();
    const { token } = useParams();
    const [params] = useSearchParams();

    const onFinish = (values) =>
        reset.mutate(
            { ...values, token },
            { onSuccess: ({ message }) => navigate("/login", { state: { message } }) }
        );

    return (
        <AuthForm
            name="reset-password"
            title="Set a new password"
            subtitle={PASSWORD_HINT}
            submitText="Reset password"
            request={reset}
            initialValues={{ email: params.get("email") }}
            onFinish={onFinish}
            footer={<Link to="/login">Back to login</Link>}
        >
            <Form.Item
                label="Email"
                name="email"
                rules={[{ required: true, type: "email", message: "Please enter a valid email!" }]}
            >
                <Input
                    size="large"
                    prefix={<MailOutlined />}
                    placeholder="you@example.com"
                    autoComplete="username"
                />
            </Form.Item>
            <Form.Item
                label="New password"
                name="password"
                rules={[{ required: true, message: "Please enter a new password!" }, strongPassword]}
            >
                <Input.Password size="large" prefix={<LockOutlined />} autoComplete="new-password" />
            </Form.Item>
            <Form.Item
                label="Confirm password"
                name="password_confirmation"
                dependencies={["password"]}
                rules={[
                    { required: true, message: "Please confirm your password!" },
                    ({ getFieldValue }) => ({
                        validator: (_, value) =>
                            !value || value === getFieldValue("password")
                                ? Promise.resolve()
                                : Promise.reject(new Error("Passwords do not match!")),
                    }),
                ]}
            >
                <Input.Password size="large" prefix={<LockOutlined />} autoComplete="new-password" />
            </Form.Item>
        </AuthForm>
    );
}
