import React from "react";
import FormDrawer from "../../../components/FormDrawer";
import RoleFields from "./RoleFields";

export default function RoleDrawer({ record, ...drawer }) {
    return (
        <FormDrawer
            {...drawer}
            resource="roles"
            title="role"
            record={record}
            size={1200}
            initialValues={{
                portal_id: record?.portal?.id,
                name: record?.name,
                permissions: record?.permissions ?? [],
            }}
        >
            <RoleFields isNew={!record} isDefault={record?.is_default} />
        </FormDrawer>
    );
}
