import React from "react";
import { BankOutlined, DownOutlined } from "@ant-design/icons";
import { Button, Dropdown } from "antd";
import { useUser } from "../../hooks/useAuth";
import useBranch from "../../hooks/useBranch";

const ALL = "all";

// Whose data the pages show: one branch, or all of the user's. Someone with a
// single branch has nothing to choose.
export default function BranchSwitcher() {
    const { branches, branchId, choose } = useBranch();
    const { is_super_admin: isSuperAdmin } = useUser();

    if (branches.length < 2) return null;

    const allLabel = isSuperAdmin ? "All branches" : "All my branches";
    const label = branches.find(({ id }) => id === branchId)?.name ?? allLabel;

    return (
        <Dropdown
            trigger={["click"]}
            placement="bottom"
            menu={{
                className: "max-h-80 overflow-y-auto",
                selectable: true,
                selectedKeys: [String(branchId ?? ALL)],
                items: [
                    { key: ALL, label: allLabel },
                    { type: "divider" },
                    ...branches.map(({ id, name, is_active }) => ({
                        key: String(id),
                        label: is_active ? name : `${name} (paused)`,
                    })),
                ],
                onClick: ({ key }) => choose(key === ALL ? null : Number(key)),
            }}
        >
            <Button
                type="text"
                size="large"
                aria-label={`Branch: ${label}`}
                icon={<BankOutlined />}
                className={`flex-none px-3 text-sm hover:bg-primary/10 hover:text-primary ${
                    branchId ? "bg-primary/10 text-primary dark:text-ink" : "text-muted"
                }`}
            >
                <span className="hidden max-w-40 truncate sm:inline">{label}</span>
                <DownOutlined className="hidden text-xs sm:inline" />
            </Button>
        </Dropdown>
    );
}
