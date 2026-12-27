import React from "react";
import { DownOutlined, KeyOutlined, LogoutOutlined, UserOutlined } from "@ant-design/icons";
import { App, Avatar, Button, Dropdown } from "antd";
import { useNavigate } from "react-router-dom";
import { useLogout, useUser } from "../../hooks/useAuth";
import errorMessage from "../../utils/errorMessage";

export default function UserMenu() {
    const navigate = useNavigate();
    const { message } = App.useApp();
    const user = useUser();
    const logout = useLogout();

    const avatar = (size) => (
        <Avatar size={size} src={user?.picture_url} alt="" className="flex-none bg-primary font-semibold">
            {user?.name?.charAt(0).toUpperCase()}
        </Avatar>
    );

    const items = [
        {
            key: "profile",
            type: "group",
            label: (
                <div className="flex items-center gap-3 py-1 text-ink">
                    {avatar(44)}
                    <div className="min-w-0">
                        <div className="truncate text-base font-semibold">{user?.name}</div>
                        <div className="truncate text-muted">{user?.email}</div>
                    </div>
                </div>
            ),
        },
        { type: "divider" },
        { key: "account", icon: <UserOutlined />, label: "My Account", onClick: () => navigate("/profile") },
        { key: "password", icon: <KeyOutlined />, label: "Password & MFA", onClick: () => navigate("/security") },
        { type: "divider" },
        {
            key: "logout",
            icon: <LogoutOutlined />,
            label: "Log out",
            danger: true,
            onClick: () => logout.mutate(undefined, { onError: (error) => message.error(errorMessage(error)) }),
        },
    ];

    return (
        <Dropdown
            menu={{ items, className: "w-64" }}
            trigger={["click"]}
            placement="bottomRight"
        >
            <Button
                type="text"
                size="large"
                aria-label="Account"
                className="h-11 gap-2.5 px-1.5 hover:bg-primary/10 sm:pe-3"
            >
                {avatar(36)}
                <span className="hidden max-w-32 truncate font-semibold sm:block">{user?.name}</span>
                <DownOutlined className="hidden text-xs text-muted sm:inline-flex" />
            </Button>
        </Dropdown>
    );
}
