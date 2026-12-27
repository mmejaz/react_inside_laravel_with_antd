import React from "react";
import { Alert, Select } from "antd";
import { useResourceList } from "../../../hooks/useResource";
import errorMessage from "../../../utils/errorMessage";

// The user's branches. The form gives the rest of the props; `value` is a list
// of branch ids. A paused branch stays on those who have it, but is not given.
export default function BranchesSelect(props) {
    const { data, error, isPending } = useResourceList("branch-options", {}, { staleTime: 0 });

    if (error) return <Alert type="error" showIcon title={errorMessage(error)} />;

    return (
        <Select
            {...props}
            mode="multiple"
            placeholder="Choose branches"
            notFoundContent="No branch to give"
            loading={isPending}
            // Until the names arrive, the field would show ids.
            value={isPending ? [] : props.value}
            showSearch={{ optionFilterProp: "label" }}
            options={(data?.data ?? []).map(({ id, name, is_active }) => ({
                value: id,
                label: is_active ? name : `${name} (paused)`,
                disabled: !is_active && !props.value?.includes(id),
            }))}
        />
    );
}
