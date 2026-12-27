import React from "react";
import { Form, Input } from "antd";
import { PASSWORD_HINT, strongPassword } from "../utils/passwordRules";

// A new password, written twice. For an old account it can stay empty.
export default function PasswordFields({ isNew }) {
    return (
        <>
            <Form.Item
                name="password"
                label={isNew ? "Password" : "New password"}
                extra={isNew ? PASSWORD_HINT : "Leave empty to keep the current password."}
                rules={[{ required: isNew, message: "Enter a password." }, strongPassword]}
            >
                <Input.Password autoComplete="new-password" />
            </Form.Item>
            <Form.Item
                name="password_confirmation"
                label="Confirm password"
                dependencies={["password"]}
                rules={[
                    ({ getFieldValue }) => ({
                        validator: (_, value) =>
                            (value || "") === (getFieldValue("password") || "")
                                ? Promise.resolve()
                                : Promise.reject(new Error("The passwords do not match.")),
                    }),
                ]}
            >
                <Input.Password autoComplete="new-password" />
            </Form.Item>
        </>
    );
}
