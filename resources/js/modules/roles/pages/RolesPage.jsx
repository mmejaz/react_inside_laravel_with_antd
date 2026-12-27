import React from "react";
import { PlusOutlined } from "@ant-design/icons";
import { Button, Tag } from "antd";
import PageHeader from "../../../components/PageHeader";
import RecordDrawers from "../../../components/RecordDrawers";
import ResourceTable from "../../../components/ResourceTable";
import TableTools from "../../../components/TableTools";
import useCan from "../../../hooks/useCan";
import useDrawerUrl from "../../../hooks/useDrawerUrl";
import usePortalFilter from "../../../hooks/usePortalFilter";
import useTable from "../../../hooks/useTable";
import RoleDrawer from "../components/RoleDrawer";

const columnsWith = (portalFilter) => [
    {
        title: "Role",
        key: "search",
        searchPlaceholder: "Search by role",
        dataIndex: "name",
        render: (name, { is_default }) => (
            <span className="inline-flex flex-wrap items-center gap-2 font-semibold">
                {name}
                {is_default && <Tag className="m-0 font-normal">Default</Tag>}
            </span>
        ),
    },
    {
        title: "Portal",
        ...portalFilter,
        dataIndex: "portal",
        copyText: (portal) => portal?.name,
        render: (portal) => (portal ? portal.name : <span className="text-muted">Every portal</span>),
    },
    {
        title: "Permissions",
        dataIndex: "permissions",
        copyText: (permissions) => permissions.join(", "),
        render: (permissions, { is_super_admin }) =>
            is_super_admin ? <Tag color="success">All, always</Tag> : <Tag>{permissions.length}</Tag>,
    },
    { title: "Users", dataIndex: "users_count" },
];

// The view screen has room for the names of the permissions.
const fieldsOf = (columns) =>
    columns.map((column) =>
        column.dataIndex !== "permissions"
            ? column
            : {
                  ...column,
                  render: (permissions, { is_super_admin }) =>
                      is_super_admin ? (
                          <Tag color="success">All, always</Tag>
                      ) : (
                          <div className="flex flex-wrap gap-1">
                              {permissions.map((name) => (
                                  <Tag key={name} className="m-0">
                                      {name}
                                  </Tag>
                              ))}
                              {!permissions.length && "None"}
                          </div>
                      ),
              }
    );

const summary = ({ portal }) => ({
    subtitle: portal ? `Role in ${portal.name}` : "Role in every portal",
});

export default function RolesPage() {
    const can = useCan();
    const { open } = useDrawerUrl();
    const columns = columnsWith(usePortalFilter());
    const table = useTable("roles", columns);

    return (
        <div className="flex flex-col gap-4">
            <PageHeader
                title="Roles"
                titleExtra={<TableTools table={table} />}
                subtitle="A role is a set of permissions in one portal. Give it to users on the Users page."
                extra={
                    can("roles.add") && (
                        <Button type="primary" icon={<PlusOutlined />} onClick={() => open("create")}>
                            Add role
                        </Button>
                    )
                }
            />
            <ResourceTable resource="roles" table={table} />
            <RecordDrawers
                resource="roles"
                title="role"
                Form={RoleDrawer}
                fields={fieldsOf(columns)}
                summary={summary}
            />
        </div>
    );
}
