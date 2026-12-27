import React, { useState } from "react";
import { KeyOutlined } from "@ant-design/icons";
import { useMutation } from "@tanstack/react-query";
import { App, Form, Input, Modal } from "antd";
import api from "../../../gateway/api";
import errorMessage from "../../../utils/errorMessage";
import showFormErrors from "../../../utils/showFormErrors";

// Laravel answers 423 when the password was not entered lately. Then this asks
// for it, and runs the step again.
//
//   const { run, isRunning, passwordDialog } = useProtectedStep();
//   run(async () => { await api.post("user/two-factor-authentication"); });
export default function useProtectedStep() {
    const [form] = Form.useForm();
    const { message } = App.useApp();
    const [waiting, setWaiting] = useState(null); // the step to run after the password

    const step = useMutation({
        mutationFn: (action) => action(),
        onError: (error, action) => {
            if (error.response?.status === 423) setWaiting({ action });
            else message.error(errorMessage(error));
        },
    });

    const confirm = useMutation({
        mutationFn: (values) => api.post("user/confirm-password", values),
        onSuccess: () => {
            setWaiting(null);
            step.mutate(waiting.action);
        },
        onError: (error) => {
            if (error.response?.status === 422) showFormErrors(form, error);
            else message.error(errorMessage(error));
        },
    });

    const passwordDialog = (
        <Modal
            title="Confirm your password"
            open={Boolean(waiting)}
            okText="Confirm"
            confirmLoading={confirm.isPending}
            onOk={form.submit}
            onCancel={() => setWaiting(null)}
            destroyOnHidden
        >
            <p className="mb-4 text-muted">For your safety, enter your password to go on.</p>
            <Form
                form={form}
                name="confirm-password"
                layout="vertical"
                preserve={false}
                onFinish={confirm.mutate}
            >
                <Form.Item
                    name="password"
                    label="Password"
                    rules={[{ required: true, message: "Enter your password." }]}
                >
                    <Input.Password prefix={<KeyOutlined />} autoComplete="current-password" autoFocus />
                </Form.Item>
            </Form>
        </Modal>
    );

    return { run: step.mutate, isRunning: step.isPending, passwordDialog };
}
