import React from "react";
import { Alert, Button, Drawer, Form } from "antd";
import { useSaveResource } from "../hooks/useResource";

// The add and edit form of a module. When editing, `record` comes once it has
// loaded, and `problem` says why there is no form to show. Laravel's validation
// errors appear under the fields. `onInvalid` gets the name of the first wrong
// field, for a form with tabs.
export default function FormDrawer({
    resource,
    title,
    open,
    isEdit = false,
    record,
    problem,
    initialValues,
    size = 440,
    onClose,
    onSaved,
    onInvalid,
    children,
}) {
    const [form] = Form.useForm();
    const save = useSaveResource(resource, form);

    const submit = (values) => {
        // Enter pressed twice, or Save clicked while the drawer slides out.
        if (save.isPending || save.isSuccess) return;

        save.mutate(
            { ...values, id: record?.id },
            {
                onSuccess: () => {
                    onClose();
                    onSaved?.();
                },
                onError: (error) => {
                    const [field] = Object.keys(error.response?.data?.errors ?? {});
                    if (!field) return;
                    onInvalid?.(field.split("."));
                    form.scrollToField(field.split("."), { block: "center" });
                },
            }
        );
    };

    // Closing while saving would hide a validation error.
    const close = () => !save.isPending && onClose();

    return (
        <Drawer
            title={`${isEdit ? "Edit" : "Add"} ${title}`}
            open={open}
            onClose={close}
            size={size}
            destroyOnHidden
            loading={isEdit && !record && !problem}
            classNames={{ wrapper: "max-w-full" }}
            footer={
                <div className="flex justify-end gap-2">
                    <Button onClick={close}>Cancel</Button>
                    <Button
                        type="primary"
                        loading={save.isPending}
                        disabled={Boolean(problem) || (isEdit && !record)}
                        onClick={() => form.submit()}
                    >
                        Save
                    </Button>
                </div>
            }
        >
            {problem ? (
                <Alert type="error" showIcon title={problem} />
            ) : (
                <Form
                    form={form}
                    layout="vertical"
                    autoComplete="off"
                    scrollToFirstError={{ block: "center" }}
                    initialValues={initialValues}
                    onFinish={submit}
                    onFinishFailed={({ errorFields }) => onInvalid?.(errorFields[0].name)}
                >
                    {children}
                    {/* Lets Enter save the form; the Save button is outside it. */}
                    <button type="submit" className="hidden" />
                </Form>
            )}
        </Drawer>
    );
}
