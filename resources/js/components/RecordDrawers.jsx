import React, { useState } from "react";
import useCan from "../hooks/useCan";
import useDrawerUrl from "../hooks/useDrawerUrl";
import { useResourceItem } from "../hooks/useResource";
import errorMessage from "../utils/errorMessage";
import DeleteDialog from "./DeleteDialog";
import ViewDrawer from "./ViewDrawer";

// The form with its record, asked for again so nobody edits old values.
function EditDrawer({ resource, title, id, Form, ...drawer }) {
    const { data, error, isFetchedAfterMount } = useResourceItem(resource, id, { staleTime: 0 });
    const record = isFetchedAfterMount ? data?.data : undefined;
    const notAllowed = record && !record.can.update && `You cannot edit this ${title}.`;

    return (
        <Form
            {...drawer}
            isEdit
            record={notAllowed ? undefined : record}
            problem={record ? notAllowed : error && errorMessage(error)}
        />
    );
}

// The add, edit, view and delete screens of a module, opened by the page's URL
// (see useDrawerUrl). `Form` is the module's form drawer, and `fields` is what
// the view screen shows, written like table columns. Without a `Form` the
// records can only be viewed. `summary` is the top of the view screen, see
// ViewDrawer, and `more` what comes below the fields. `hasActivity` shows the history.
export default function RecordDrawers({ resource, title, Form, fields, summary, more, hasActivity = Boolean(Form), onDeleted }) {
    const can = useCan();
    const { drawer, id, open, close } = useDrawerUrl();
    // What was open stays while it slides out. A new key each time gives a new
    // form, or the last record's values would stay in it.
    const [shown, setShown] = useState({ key: 0, isOpen: false });

    if (drawer && !(shown.isOpen && shown.drawer === drawer && shown.id === id)) {
        setShown({ key: shown.key + 1, isOpen: true, drawer, id });
    } else if (!drawer && shown.isOpen) {
        setShown({ ...shown, isOpen: false });
    }

    const props = { open: shown.isOpen, onClose: close };
    const recordProps = { ...props, resource, title, id: shown.id };

    if (!Form && shown.drawer !== "view") return null;

    switch (shown.drawer) {
        case "create":
            return (
                <Form
                    key={shown.key}
                    {...props}
                    problem={!can(`${resource}.add`) && "Your role does not allow adding here."}
                />
            );
        case "edit":
            return <EditDrawer key={shown.key} {...recordProps} Form={Form} />;
        case "view":
            return (
                <ViewDrawer
                    key={shown.key}
                    {...recordProps}
                    fields={fields}
                    summary={summary}
                    more={more}
                    hasActivity={hasActivity}
                    onOpen={open}
                />
            );
        case "delete":
            return <DeleteDialog key={shown.key} {...recordProps} onDeleted={onDeleted} />;
        default:
            return null;
    }
}
