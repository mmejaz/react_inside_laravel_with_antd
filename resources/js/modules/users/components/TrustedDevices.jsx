import React from "react";
import { DeleteOutlined } from "@ant-design/icons";
import { useResourceList } from "../../../hooks/useResource";
import formatDate, { formatDateTime } from "../../../utils/formatDate";
import useEndDevice from "../hooks/useEndDevice";
import DeviceSection, { DeviceRow } from "./DeviceSection";

// Where the user signs in without the MFA code, see TrustedDeviceService in Laravel.
export default function TrustedDevices({ user }) {
    const query = useResourceList(
        `users/${user.id}/trusted-devices`,
        {},
        { staleTime: 0, enabled: !user.is_super_admin }
    );
    const end = useEndDevice(user.id);

    return (
        <DeviceSection
            title="Trusted devices"
            subtitle="Here the password is enough, without the MFA code"
            query={query}
            empty={
                user.is_super_admin
                    ? "A Super Admin is asked for a code at every login."
                    : "None. Every login asks for a code."
            }
        >
            {query.data?.data.map((device) => (
                <DeviceRow
                    key={device.id}
                    device={device}
                    lines={[
                        `Last login ${formatDateTime(device.last_used_at)} from ${device.ip_address}`,
                        `Trusted until ${formatDate(device.expires_at)}`,
                    ]}
                    action={{
                        label: "Remove",
                        icon: <DeleteOutlined />,
                        title: "Remove this device?",
                        description: "The next login there asks for a code.",
                        onConfirm: () => end(`trusted-devices/${device.id}`),
                    }}
                />
            ))}
        </DeviceSection>
    );
}
