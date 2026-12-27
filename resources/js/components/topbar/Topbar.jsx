import React from "react";
import { MenuOutlined } from "@ant-design/icons";
import { Divider, Layout } from "antd";
import ThemeSettings from "../ThemeSettings";
import BranchSwitcher from "./BranchSwitcher";
import Notifications from "./Notifications";
import PageSearch from "./PageSearch";
import TopbarButton from "./TopbarButton";
import UserMenu from "./UserMenu";

export default function Topbar({ onOpenMenu }) {
    return (
        <Layout.Header className="sticky top-0 z-10 flex items-center gap-3 border-b border-neutral-300 dark:border-divider bg-container/80 px-4 leading-normal backdrop-blur-md">
            <div className="flex min-w-0 flex-1 items-center gap-2">
                <TopbarButton
                    label="Open menu"
                    className="lg:hidden"
                    icon={<MenuOutlined />}
                    onClick={onOpenMenu}
                />
                <PageSearch />
            </div>
            {/* Both sides grow alike, which keeps this in the middle. */}
            <BranchSwitcher />
            <div className="flex flex-none items-center justify-end gap-1 sm:flex-1">
                <ThemeSettings />
                <Notifications />
                <Divider orientation="vertical" className="mx-2 hidden h-6 sm:block" />
                <UserMenu />
            </div>
        </Layout.Header>
    );
}
