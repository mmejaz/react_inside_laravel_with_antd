import React from "react";
import { Select } from "antd";
import { useResourceList } from "../hooks/useResource";

// The college's portals, for forms and for the filter above a list.
export default function PortalSelect(props) {
    const { data, isFetching } = useResourceList("portal-options", {}, { staleTime: 0 });

    return (
        <Select
            showSearch={{ optionFilterProp: "name" }}
            placeholder="Choose a portal"
            aria-label="Portal"
            loading={isFetching}
            options={data?.data}
            fieldNames={{ label: "name", value: "id" }}
            {...props}
        />
    );
}
