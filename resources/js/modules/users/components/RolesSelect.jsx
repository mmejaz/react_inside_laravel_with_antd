import React from "react";
import { Alert, Select } from "antd";
import { useResourceList } from "../../../hooks/useResource";
import errorMessage from "../../../utils/errorMessage";

// The user's roles, listed under their portals. The form gives the rest of the
// props; `value` is a list of role ids. A role already says which portal it opens.
export default function RolesSelect({ onChange, ...props }) {
    const { data, error, isPending } = useResourceList("role-options", {}, { staleTime: 0 });

    if (error) return <Alert type="error" showIcon title={errorMessage(error)} />;

    const portals = (data?.data ?? []).filter(({ roles }) => roles.length);
    const portalOf = Object.fromEntries(
        portals.flatMap((portal) => portal.roles.map((role) => [role.id, portal]))
    );

    // One role in each portal: the last one picked takes the place of the other.
    const change = (ids) =>
        onChange(ids.filter((id, index) => !ids.slice(index + 1).some((later) => portalOf[later] === portalOf[id])));

    return (
        <Select
            {...props}
            mode="multiple"
            placeholder="Choose roles"
            notFoundContent="No role to give"
            loading={isPending}
            // Until the names arrive, the field would show ids.
            value={isPending ? [] : props.value}
            onChange={change}
            showSearch={{ optionFilterProp: "search" }}
            options={portals.map((portal) => ({
                label: portal.name,
                options: portal.roles.map((role) => ({
                    value: role.id,
                    label: role.name,
                    search: `${portal.name} ${role.name}`,
                })),
            }))}
            // "Administrator" may be a role of several portals.
            labelRender={({ label, value }) =>
                portalOf[value] ? `${portalOf[value].name}: ${label}` : label
            }
        />
    );
}
