import { AppstoreOutlined } from "@ant-design/icons";
import { Checkbox } from "antd";
import { menuPages } from "../../../config/navigation";

const ICONS = Object.fromEntries(
    menuPages.map(({ permission, icon }) => [permission.split(".")[0], icon])
);

// "users.final-approve" -> "Final approve"
const actionLabel = (name) => {
    const action = name.slice(name.indexOf(".") + 1).replace(/-/g, " ");
    return action.charAt(0).toUpperCase() + action.slice(1);
};

// One module with a checkbox for each of its permissions.
export default function ModuleCard({ module, value, can, checkAll, onChange }) {
    const { key, label, permissions } = module;
    const count = permissions.filter((name) => value.includes(name)).length;

    return (
        <div
            className={`rounded-app border transition-colors ${
                count ? "border-primary/40 bg-primary/5" : "border-ink/15"
            }`}
        >
            <label className="flex cursor-pointer items-center gap-3 px-3 py-2.5">
                <span className="grid size-8 flex-none place-items-center rounded-app bg-primary/10 text-primary">
                    {ICONS[key] ?? <AppstoreOutlined />}
                </span>
                <span className="min-w-0 flex-1">
                    <span className="block truncate font-semibold">{label}</span>
                    <span className="block text-xs text-muted">
                        {count} of {permissions.length} selected
                    </span>
                </span>
                <Checkbox aria-label={`All ${label} permissions`} {...checkAll} />
            </label>
            <div className="flex flex-wrap gap-2 border-t border-ink/15 px-3 py-2.5">
                {permissions.map((name) => (
                    <Checkbox
                        key={name}
                        className={`rounded-app border px-2 py-1 transition-colors ${
                            value.includes(name) ? "border-primary bg-primary/10" : "border-ink/15"
                        }`}
                        aria-label={`${label}: ${actionLabel(name)}`}
                        disabled={!can(name)}
                        checked={value.includes(name)}
                        onChange={({ target }) => onChange([name], target.checked)}
                    >
                        {actionLabel(name)}
                    </Checkbox>
                ))}
            </div>
        </div>
    );
}
