import React from "react";
import { LogoutOutlined } from "@ant-design/icons";
import { useUser } from "../../../hooks/useAuth";
import { useResourceList } from "../../../hooks/useResource";
import { formatDateTime } from "../../../utils/formatDate";
import useEndDevice from "../hooks/useEndDevice";
import DeviceSection, { DeviceRow } from "./DeviceSection";

// Where the user is signed in now: one device at most, see LoginSessionService in Laravel.
export default function CurrentLogin({ user }) {
    const query = useResourceList(`users/${user.id}/session`, {}, { staleTime: 0 });
    const end = useEndDevice(user.id);
    // One's own is ended in the top bar.
    const isMe = useUser().id === user.id;
    const session = query.data?.data;

    return (
        <DeviceSection
            title="Signed in now"
            subtitle="A user is signed in on one device at a time"
            query={query}
            empty="Not signed in."
        >
            {session && (
                <DeviceRow
                    device={session}
                    lines={[`Last active ${formatDateTime(session.last_active_at)} from ${session.ip_address}`]}
                    action={
                        !isMe && {
                            label: "Log out",
                            icon: <LogoutOutlined />,
                            title: `Log out ${user.name}?`,
                            description: "Work they have not saved is lost. They can log in again.",
                            onConfirm: () => end("session"),
                        }
                    }
                />
            )}
        </DeviceSection>
    );
}
