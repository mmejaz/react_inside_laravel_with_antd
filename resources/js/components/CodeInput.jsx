import React from "react";
import { Input } from "antd";

// The 6 digits of an authenticator app. It goes inside a Form.Item.
export default function CodeInput(props) {
    return (
        <Input.OTP
            length={6}
            inputMode="numeric"
            autoComplete="one-time-code"
            formatter={(text) => text.replace(/\D/g, "")}
            {...props}
        />
    );
}
