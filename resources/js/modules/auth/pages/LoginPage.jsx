import React, { useState } from "react";
import { LockOutlined, LoginOutlined, MailOutlined } from "@ant-design/icons";
import { Button, Checkbox, Divider, Form, Input } from "antd";
import { Link, useLocation } from "react-router-dom";
import CodeInput from "../../../components/CodeInput";
import AuthForm from "../components/AuthForm";
import { useConfirmTwoFactor, useLogin, useSession } from "../../../hooks/useAuth";

const Login = () => {
    const location = useLocation();
    const { data: session } = useSession();
    const login = useLogin();
    const confirm = useConfirmTwoFactor();
    const [needsCode, setNeedsCode] = useState(false);
    const [useRecovery, setUseRecovery] = useState(false);

    // AuthForm shows what went wrong. On success the GuestOnly route redirects
    // as soon as there is a user.
    const submitPassword = (values) =>
        login.mutate(values, { onSuccess: (data) => setNeedsCode(Boolean(data.two_factor)) });

    const toggleRecovery = () => {
        confirm.reset();
        setUseRecovery(!useRecovery);
    };

    const backToPassword = () => {
        confirm.reset();
        setUseRecovery(false);
        setNeedsCode(false);
    };

    if (needsCode) {
        const field = useRecovery ? "recovery_code" : "code";
        return (
            <AuthForm
                key="two-factor"
                name="two-factor"
                title="Verify it's you"
                subtitle={
                    useRecovery
                        ? "Enter one of your saved recovery codes."
                        : "Enter the 6-digit code from Google Authenticator or your other authenticator app."
                }
                submitText="Verify"
                request={confirm}
                onFinish={(values) => confirm.mutate(values)}
                footer={
                    <>
                        <Button type="link" onClick={toggleRecovery}>
                            {useRecovery ? "Use an authenticator code" : "Lost your phone? Use a recovery code"}
                        </Button>
                        <Button type="link" onClick={backToPassword}>
                            Back to login
                        </Button>
                    </>
                }
            >
                <Form.Item
                    key={field}
                    label={useRecovery ? "Recovery code" : "Authentication code"}
                    name={field}
                    rules={[{ required: true, message: "Please enter your code!" }]}
                >
                    {useRecovery ? (
                        <Input size="large" prefix={<LockOutlined />} autoComplete="off" autoFocus />
                    ) : (
                        <CodeInput size="large" autoFocus />
                    )}
                </Form.Item>
                {login.data?.can_trust_device && (
                    <Form.Item
                        name="trust_device"
                        valuePropName="checked"
                        extra="No code is asked for here until then. Not for a shared computer."
                    >
                        <Checkbox>Trust this device for 30 days</Checkbox>
                    </Form.Item>
                )}
            </AuthForm>
        );
    }

    return (
        <AuthForm
            key="login"
            name="login"
            title="Welcome back"
            subtitle="Log in with your college account."
            submitText="Log in"
            submitIcon={<LoginOutlined />}
            success={location.state?.message}
            request={login}
            notice={
                session?.signedOut &&
                login.isIdle &&
                "You have been signed out. Your session ended, or you logged in on another device."
            }
            onFinish={submitPassword}
            footer={
                <>
                    <Divider plain>OR</Divider>
                    <Link to="/forgot-password" className="underline underline-offset-4">Forgot password?</Link>
                </>
            }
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
                label="Password"
                name="password"
                rules={[{ required: true, message: "Please input your password!" }]}
            >
                <Input.Password
                    size="large"
                    prefix={<LockOutlined />}
                    placeholder="Enter your password"
                    autoComplete="current-password"
                />
            </Form.Item>
        </AuthForm>
    );
};

export default Login;
