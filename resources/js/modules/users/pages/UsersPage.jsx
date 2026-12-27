import React from "react";
import { PlusOutlined, UnlockOutlined } from "@ant-design/icons";
import { App, Avatar, Button, Tag } from "antd";
import { useUser } from "../../../hooks/useAuth";
import PageHeader from "../../../components/PageHeader";
import ProfileSections from "../../../components/ProfileSections";
import RecordDrawers from "../../../components/RecordDrawers";
import ResourceTable from "../../../components/ResourceTable";
import TableTools from "../../../components/TableTools";
import useBranchFilter from "../../../hooks/useBranchFilter";
import useCan from "../../../hooks/useCan";
import useDrawerUrl from "../../../hooks/useDrawerUrl";
import usePortalFilter from "../../../hooks/usePortalFilter";
import { useDeleteResource } from "../../../hooks/useResource";
import useTable from "../../../hooks/useTable";
import formatDate from "../../../utils/formatDate";
import { PROFILE_SECTIONS } from "../../../utils/profileFields";
import CurrentLogin from "../components/CurrentLogin";
import TrustedDevices from "../components/TrustedDevices";
import UserDrawer from "../components/UserDrawer";

const columnsWith = (portalFilter, branchFilter) => [
    {
        title: "User",
        key: "search",
        searchPlaceholder: "Search by name or full email",
        dataIndex: "name",
        copyText: (name, { email }) => email,
        render: (name, { email }) => (
            <div className="flex items-center gap-3">
                <Avatar className="flex-none bg-primary/10 font-semibold text-primary">
                    {name.charAt(0).toUpperCase()}
                </Avatar>
                <div>
                    <div className="font-semibold">{name}</div>
                    <div className="text-muted">{email}</div>
                </div>
            </div>
        ),
    },
    {
        title: "Roles",
        ...portalFilter,
        dataIndex: "roles",
        copyText: (roles, { is_super_admin }) =>
            is_super_admin
                ? "Super Admin"
                : roles.map(({ name, portal }) => `${portal.name}: ${name}`).join(", "),
        render: (roles, { is_super_admin }) => (
            <div className="flex flex-wrap gap-1">
                {is_super_admin && (
                    <Tag color="success" className="m-0">
                        Super Admin
                    </Tag>
                )}
                {roles.map(({ id, name, portal }) => (
                    <Tag key={id} color="processing" className="m-0">
                        {portal.name}: {name}
                    </Tag>
                ))}
                {!is_super_admin && !roles.length && <Tag className="m-0">No role</Tag>}
            </div>
        ),
    },
    {
        title: "Branches",
        ...branchFilter,
        dataIndex: "branches",
        copyText: (branches, { is_super_admin }) =>
            is_super_admin ? "Every branch" : branches.map(({ name }) => name).join(", "),
        render: (branches, { is_super_admin }) => {
            if (is_super_admin) return <span className="text-muted">Every branch</span>;
            if (!branches.length) return <Tag className="m-0">No branch</Tag>;
            return (
                <div className="flex flex-wrap gap-1">
                    {branches.map(({ id, name }) => (
                        <Tag key={id} className="m-0">
                            {name}
                        </Tag>
                    ))}
                </div>
            );
        },
    },
    {
        title: "MFA",
        dataIndex: "two_factor_enabled",
        copyText: (enabled) => (enabled ? "On" : "Off"),
        render: (enabled) => (
            <Tag color={enabled ? "success" : "default"} className="m-0">
                {enabled ? "On" : "Off"}
            </Tag>
        ),
        responsive: ["md"],
    },
    {
        title: "Added",
        dataIndex: "created_at",
        copyText: formatDate,
        render: formatDate,
        responsive: ["md"],
    },
];

const summary = ({ email, is_super_admin }) => ({
    subtitle: email,
    tags: is_super_admin && (
        <Tag color="success" className="m-0">
            Super Admin
        </Tag>
    ),
});

// Laravel sends the profile and the devices only to those who may edit the user.
const detailsOf = (user) => (
    <>
        {user.can.update && <CurrentLogin user={user} />}
        {user.can.update && user.two_factor_enabled && <TrustedDevices user={user} />}
        {user.profile && Object.values(user.profile).some(Boolean) && (
            <div className="rounded-app border border-divider p-4">
                <ProfileSections sections={PROFILE_SECTIONS} values={user.profile} />
            </div>
        )}
    </>
);

export default function UsersPage() {
    const can = useCan();
    const { open } = useDrawerUrl();
    const columns = columnsWith(usePortalFilter(), useBranchFilter());
    const table = useTable("users", columns);
    const { modal } = App.useApp();
    const me = useUser();
    const remove = useDeleteResource("users");

    // For a user who lost both their phone and their recovery codes.
    const rowActions = ({ id, name, two_factor_enabled, can: { update } }) => [
        two_factor_enabled &&
            update &&
            id !== me.id && {
                key: "turn-off-mfa",
                label: "Turn off MFA",
                icon: <UnlockOutlined />,
                onClick: () =>
                    modal.confirm({
                        title: `Turn off MFA for ${name}?`,
                        content: "They will sign in with their password only, until they set it up again.",
                        okText: "Turn off",
                        okButtonProps: { danger: true },
                        onOk: () => remove.mutateAsync(`${id}/two-factor`).catch(() => {}),
                    }),
            },
    ];

    return (
        <div className="flex flex-col gap-4">
            <PageHeader
                title="Users"
                titleExtra={<TableTools table={table} />}
                subtitle="The people who can sign in, with their role in each portal and their branches."
                extra={
                    can("users.add") && (
                        <Button type="primary" icon={<PlusOutlined />} onClick={() => open("create")}>
                            Add user
                        </Button>
                    )
                }
            />
            <ResourceTable resource="users" table={table} rowActions={rowActions} />
            <RecordDrawers
                resource="users"
                title="user"
                Form={UserDrawer}
                fields={[{ title: "Email", dataIndex: "email" }, ...columns]}
                summary={summary}
                more={detailsOf}
            />
        </div>
    );
}
