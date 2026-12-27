import { useSearchParams } from "react-router-dom";

// A page's drawers are in its URL, so each can be linked to, reloaded and
// closed with the Back button:
//
//   /users?drawer=create
//   /users?drawer=view&id=5     (also edit and delete)
//   /users?drawer=theme         (the Theme Settings, on every page)
//
//   const { drawer, id, open, close } = useDrawerUrl();
//   open("edit", 5);
//
// `ownDrawer` is the one that needs no record. A page ignores the drawers of others.
const FOR_A_RECORD = ["view", "edit", "delete"];

export default function useDrawerUrl(ownDrawer = "create") {
    const [params, setParams] = useSearchParams();

    const drawer = params.get("drawer");
    const id = params.get("id");
    const isRecord = FOR_A_RECORD.includes(drawer) && /^\d+$/.test(id ?? "");
    const isOpen = isRecord || drawer === ownDrawer;

    const change = (values, options) =>
        setParams((old) => {
            const next = new URLSearchParams(old);
            next.delete("drawer");
            next.delete("id");
            Object.entries(values).forEach(([key, value]) => next.set(key, value));
            return next;
        }, options);

    return {
        drawer: isOpen ? drawer : null,
        id: isRecord ? Number(id) : null,
        // From one drawer to another, Back still leads to the list.
        open: (name, recordId) =>
            change({ drawer: name, ...(recordId && { id: recordId }) }, { replace: isOpen }),
        close: () => change({}, { replace: true }),
    };
}
