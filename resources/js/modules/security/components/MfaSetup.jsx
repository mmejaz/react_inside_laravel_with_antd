import React from "react";
import { useMutation } from "@tanstack/react-query";
import { App, Button, Form, QRCode, Typography } from "antd";
import CodeInput from "../../../components/CodeInput";
import api from "../../../gateway/api";
import errorMessage from "../../../utils/errorMessage";
import showFormErrors from "../../../utils/showFormErrors";

// The first code proves that the app has the right key; only then MFA is on.
export default function MfaSetup({ url, secretKey, isCancelling, onConfirmed, onCancel }) {
    const [form] = Form.useForm();
    const { message } = App.useApp();

    const confirm = useMutation({
        mutationFn: (values) => api.post("user/confirmed-two-factor-authentication", values),
        onSuccess: onConfirmed,
        onError: (error) => {
            if (error.response?.status === 422) showFormErrors(form, error);
            else message.error(errorMessage(error));
        },
    });

    return (
        <>
            <h3 className="mb-3 text-base font-semibold">Finish setting up MFA</h3>
            <ol className="list-decimal ps-5 text-muted">
                <li>Open Google Authenticator on your phone and tap +.</li>
                <li>Scan this QR code, or type the setup key.</li>
                <li>Enter the 6-digit code that the app shows.</li>
            </ol>
            <div className="mt-5 flex flex-col gap-6 sm:flex-row">
                {/* Black on white in dark mode too, so that phones can read it. */}
                <QRCode value={url} type="svg" size={200} color="#000" bgColor="#fff" className="flex-none" />
                <div className="min-w-0">
                    <div className="mb-1 text-muted">Setup key</div>
                    <Typography.Text copyable className="font-mono wrap-anywhere">
                        {secretKey}
                    </Typography.Text>
                    <Form
                        form={form}
                        name="mfa"
                        layout="vertical"
                        requiredMark={false}
                        className="mt-5"
                        onFinish={confirm.mutate}
                    >
                        <Form.Item
                            name="code"
                            label="6-digit code"
                            rules={[{ required: true, len: 6, message: "Enter the 6 digits." }]}
                        >
                            <CodeInput />
                        </Form.Item>
                        <div className="flex flex-wrap gap-2">
                            <Button type="primary" htmlType="submit" loading={confirm.isPending}>
                                Confirm and turn on
                            </Button>
                            <Button disabled={confirm.isPending} loading={isCancelling} onClick={onCancel}>
                                Cancel
                            </Button>
                        </div>
                    </Form>
                </div>
            </div>
        </>
    );
}
