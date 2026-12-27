import { Menu } from "antd";
import { useLocation, useNavigate } from "react-router-dom";
import useMenuPages from "../hooks/useMenuPages";
import Logo from "./Logo";

// Pages of the same group go under one heading.
function toMenuItems(pages) {
    const groups = [...new Set(pages.map(({ group }) => group))];
    return groups.map((label) => ({
        type: "group",
        key: label,
        label,
        children: pages
            .filter(({ group }) => group === label)
            .map((page) => ({ key: page.key, label: page.label, icon: page.icon })),
    }));
}

// Shared by the desktop sidebar and the phone drawer.
export default function SidebarContent({ collapsed = false, onNavigate }) {
    const navigate = useNavigate();
    const { pathname } = useLocation();
    const pages = useMenuPages();

    return (
        <div className="flex h-full flex-col">
            <Logo collapsed={collapsed} />
            <Menu
                mode="inline"
                items={toMenuItems(pages)}
                selectedKeys={[pathname]}
                onClick={({ key }) => {
                    navigate(key);
                    onNavigate?.();
                }}
                className="min-h-0 flex-1 overflow-x-hidden overflow-y-auto border-e-0 py-2 text-app-lg"
            />
        </div>
    );
}
