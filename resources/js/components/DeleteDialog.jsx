import React from "react";
import { Alert, Modal } from "antd";
import { useDeleteResource, useResourceItem } from "../hooks/useResource";
import errorMessage from "../utils/errorMessage";

// Asks before a record is deleted.
export default function DeleteDialog({ resource, title, id, open, onClose, onDeleted }) {
    const remove = useDeleteResource(resource);
    const { data, error, isPending } = useResourceItem(resource, id, {
        staleTime: 0,
        // Once it is deleted there is nothing to ask for.
        enabled: remove.isIdle || remove.isError,
    });
    const record = data?.data;
    const problem = record
        ? !record.can.delete && `You cannot delete this ${title}.`
        : error && errorMessage(error);

    return (
        <Modal
            title={record ? `Delete ${record.name}?` : `Delete ${title}`}
            open={open}
            loading={isPending}
            okText="Delete"
            okButtonProps={{ danger: true, disabled: !record || Boolean(problem) }}
            confirmLoading={remove.isPending}
            // A failure is shown by the hook.
            onOk={() => remove.mutate(id, { onSuccess: onDeleted, onSettled: onClose })}
            onCancel={() => !remove.isPending && onClose()}
        >
            {problem ? <Alert type="error" showIcon title={problem} /> : "This cannot be undone."}
        </Modal>
    );
}
