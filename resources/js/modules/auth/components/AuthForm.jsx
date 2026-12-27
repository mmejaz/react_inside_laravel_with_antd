import React from "react";
import { Alert, Button, Form } from "antd";
import errorMessage from "../../../utils/errorMessage";
import AuthLayout from "./AuthLayout";

// Shared shell for the auth pages: heading, server messages, form.
// The fields inside are size="large" one by one: on the Form it would also make
// the labels as high as the fields.
// `request` is the mutation from hooks/useAuth.js that the form sends.
export default function AuthForm({
    title,
    subtitle,
    submitText,
    submitIcon,
    request,
    success,
    notice,
    footer,
    children,
    ...formProps
}) {
    return (
        <AuthLayout>
            <h1 className="mt-7 text-center text-3xl font-bold sm:text-4xl">{title}</h1>
            <p className="mt-2 mb-8 text-center text-app-lg text-muted">{subtitle}</p>
            <Form layout="vertical" requiredMark={false} {...formProps}>
                {request.error && (
                    <Form.Item>
                        <Alert type="error" title={errorMessage(request.error)} showIcon />
                    </Form.Item>
                )}
                {notice && (
                    <Form.Item>
                        <Alert type="warning" title={notice} showIcon />
                    </Form.Item>
                )}
                {success && (
                    <Form.Item>
                        <Alert type="success" title={success} showIcon />
                    </Form.Item>
                )}
                {children}
                <Form.Item>
                    <Button
                        type="primary"
                        htmlType="submit"
                        size="large"
                        icon={submitIcon}
                        loading={request.isPending}
                        block
                        className="font-semibold"
                    >
                        {submitText}
                    </Button>
                </Form.Item>
                {/* A dark theme colour would be hard to read on the dark side. */}
                <div className="text-center dark:[&_a]:text-[color-mix(in_srgb,var(--app-primary),white_40%)] dark:[&_button]:text-[color-mix(in_srgb,var(--app-primary),white_40%)]">
                    {footer}
                </div>
            </Form>
        </AuthLayout>
    );
}
