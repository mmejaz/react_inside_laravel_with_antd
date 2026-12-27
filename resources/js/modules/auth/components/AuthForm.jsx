import React from "react";
import { Alert, Button, Form } from "antd";
import { LogoMark } from "../../../components/Logo";
import { BRAND_NAME } from "../../../config/brand";
import errorMessage from "../../../utils/errorMessage";

// Shared shell for the auth pages: coloured area, heading, server error, form.
// `request` is the mutation from hooks/useAuth.js that the form sends.
export default function AuthForm({
    title,
    subtitle,
    submitText,
    request,
    success,
    notice,
    footer,
    children,
    ...formProps
}) {
    return (
        <div className="grid min-h-screen grid-rows-[auto_1fr] bg-container md:grid-cols-[minmax(0,1.15fr)_minmax(400px,1fr)] md:grid-rows-[auto]">
            {/* The college image goes here. */}
            <div className="h-40 bg-primary md:sticky md:top-0 md:h-screen" />
            <main className="flex flex-col px-6 pt-7 pb-8 md:justify-center md:px-8 md:py-12">
                <div className="mx-auto w-full max-w-[380px] text-ink">
                    <div className="mb-6 flex items-center gap-3 text-[17px] font-semibold md:mb-10">
                        <LogoMark />
                        {BRAND_NAME}
                    </div>
                    <h1 className="mb-2 font-serif text-3xl md:text-4xl">{title}</h1>
                    <p className="mb-6 text-base text-muted md:mb-8">{subtitle}</p>
                    <Form layout="vertical" size="large" requiredMark={false} {...formProps}>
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
                            <Button type="primary" htmlType="submit" loading={request.isPending} block>
                                {submitText}
                            </Button>
                        </Form.Item>
                        <div className="text-center">{footer}</div>
                    </Form>
                </div>
            </main>
        </div>
    );
}
