import React from "react";
import { ArrowRightOutlined, LockOutlined } from "@ant-design/icons";
import labelOf from "../utils/labelOf";

const OLD = "bg-red-500/10 text-red-700 dark:text-red-300";
const NEW = "bg-emerald-500/10 text-emerald-700 dark:text-emerald-300";

function Value({ color, children }) {
    return <span className={`rounded-app px-2 py-0.5 wrap-anywhere ${color}`}>{children}</span>;
}

// Roles and permissions: only what was given or taken away, not the whole list.
function ListChange({ old, now, isOneSided }) {
    const added = now.filter((name) => !old.includes(name));
    const removed = old.filter((name) => !now.includes(name));
    const kept = now.length - added.length;

    return (
        <div className="flex flex-col gap-1.5">
            {[
                [!isOneSided && "Added", added, NEW],
                [!isOneSided && "Removed", removed, OLD],
            ].map(
                ([label, names, color]) =>
                    names.length > 0 && (
                        <div key={color} className="flex flex-wrap items-center gap-1">
                            {label && <span className="me-1 text-muted">{label}</span>}
                            {names.map((name) => (
                                <Value key={name} color={color}>
                                    {name}
                                </Value>
                            ))}
                        </div>
                    )
            )}
            {kept > 0 && <span className="text-muted">{kept} not changed</span>}
        </div>
    );
}

function Change({ field, old, new: now, event }) {
    const hasOld = event !== "created";
    const hasNew = event !== "deleted";

    return (
        <div className="flex flex-col gap-1 px-3 py-2">
            <span className="text-xs font-semibold text-muted">{labelOf(field)}</span>
            {Array.isArray(old ?? now) ? (
                <ListChange old={old ?? []} now={now ?? []} isOneSided={!hasOld || !hasNew} />
            ) : (
                <div className="flex flex-wrap items-center gap-2">
                    {hasOld && (
                        <>
                            <span className="sr-only">Before:</span>
                            <Value color={OLD}>{old || "Empty"}</Value>
                        </>
                    )}
                    {hasOld && hasNew && <ArrowRightOutlined className="text-xs text-muted" />}
                    {hasNew && (
                        <>
                            <span className="sr-only">Now:</span>
                            <Value color={NEW}>{now || "Empty"}</Value>
                        </>
                    )}
                </div>
            )}
        </div>
    );
}

// What one entry of the history changed, field by field: before and now.
export default function ActivityChanges({ entry, className = "" }) {
    const { changes, notes, event } = entry;
    if (!changes.length && !notes.length) return null;

    return (
        <div className={`divide-y divide-divider rounded-app border border-divider ${className}`}>
            {changes.map((change) => (
                <Change key={change.field} {...change} event={event} />
            ))}
            {notes.map((note) => (
                <div key={note} className="flex items-center gap-2 px-3 py-2">
                    <LockOutlined className="text-muted" />
                    {note}
                </div>
            ))}
        </div>
    );
}
