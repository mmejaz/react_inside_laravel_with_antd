import React from "react";
import { MailOutlined } from "@ant-design/icons";
import { Form, Input } from "antd";
import { Link } from "react-router-dom";
import AuthForm from "../components/AuthForm";
import { useSendResetLink } from "../../../hooks/useAuth";

export default function ForgotPassword() {
    const send = useSendResetLink();

    return (
        <AuthForm
            name="forgot-password"
            title="Forgot password?"
            subtitle="Enter your email and we will send you a reset link."
            submitText="Email reset link"
            request={send}
            success={send.data?.message}
            onFinish={(values) => send.mutate(values)}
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
        </AuthForm>
    );
}
