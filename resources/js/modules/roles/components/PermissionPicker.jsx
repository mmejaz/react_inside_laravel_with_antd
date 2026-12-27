import React, { useState } from "react";
import { SearchOutlined } from "@ant-design/icons";
import { Alert, Button, Checkbox, Collapse, Empty, Input, Spin, Switch } from "antd";
import { useResourceList } from "../../../hooks/useResource";
import errorMessage from "../../../utils/errorMessage";
import FormSection from "../../../components/FormSection";
import ModuleCard from "./ModuleCard";

const SECTION = { number: 2, title: "Permissions" };

const moduleOf = (name) => name.split(".")[0];

// The portal's modules and their permissions, by menu group. The form gives `value` and
// `onChange`, a list of names like "users.view".
export default function PermissionPicker({ portalId, value = [], onChange }) {
    const { data, error, isPending } = useResourceList(
        "permission-modules",
        { portal_id: portalId },
        { staleTime: 0, enabled: Boolean(portalId) }
    );
    const [search, setSearch] = useState("");
    const [group, setGroup] = useState("All");
    const [onlySelected, setOnlySelected] = useState(false);

    const modules = data?.data.filter(({ permissions }) => permissions.length) ?? [];

    if (!modules.length) {
        return (
            <FormSection {...SECTION} subtitle="What people with this role may do">
                <div className="px-4 py-10">
                    {error ? (
                        <Alert type="error" showIcon title={errorMessage(error)} />
                    ) : portalId && isPending ? (
                        <Spin className="block" />
                    ) : (
                        <Empty
                            image={Empty.PRESENTED_IMAGE_SIMPLE}
                            description={
                                portalId
                                    ? "This portal has no modules yet. Run php artisan modules:sync in its app."
                                    : "Choose a portal to see its modules."
                            }
                        />
                    )}
                </div>
            </FormSection>
        );
    }

    // Only what the signed-in user has in this portal can be given.
    const giveable = modules.flatMap(({ can_give }) => can_give);
    const can = (name) => giveable.includes(name);
    const groups = [...new Set(modules.map((module) => module.group))];
    const everyName = modules.flatMap(({ permissions }) => permissions);

    const text = search.trim().toLowerCase();
    const shown = modules.filter(
        (module) =>
            (group === "All" || module.group === group) &&
            module.label.toLowerCase().includes(text) &&
            (!onlySelected || module.permissions.some((name) => value.includes(name)))
    );

    // Working in a module needs seeing it, so "view" comes with any other tick
    // and the others go with it.
    const change = (names, checked) => {
        const next = new Set(value);
        names.filter(can).forEach((name) => {
            const view = `${moduleOf(name)}.view`;
            if (checked) {
                next.add(name);
                if (everyName.includes(view) && can(view)) next.add(view);
            } else {
                next.delete(name);
                if (name === view) {
                    everyName
                        .filter((other) => moduleOf(other) === moduleOf(name))
                        .forEach((other) => next.delete(other));
                }
            }
        });
        onChange([...next]);
    };

    // A checkbox for many permissions: ticked, empty, or a dash for some.
    const checkAll = (names) => {
        const allowed = names.filter(can);
        const count = allowed.filter((name) => value.includes(name)).length;
        return {
            disabled: !allowed.length,
            checked: allowed.length > 0 && count === allowed.length,
            indeterminate: count > 0 && count < allowed.length,
            onChange: ({ target }) => change(names, target.checked),
        };
    };

    const selectedIn = (names) => names.filter((name) => value.includes(name)).length;
    const tabs = [
        ["All", modules.length],
        ...groups.map((name) => [name, modules.filter((module) => module.group === name).length]),
    ];

    return (
        <FormSection
            {...SECTION}
            subtitle={`${selectedIn(everyName)} of ${everyName.length} selected in ${modules.length} modules`}
            tools={
                <>
                    <Input
                        allowClear
                        className="w-full sm:w-48"
                        aria-label="Find a module"
                        placeholder="Find a module"
                        prefix={<SearchOutlined className="me-1 text-muted" />}
                        onChange={(event) => setSearch(event.target.value)}
                        // Enter would save the role.
                        onPressEnter={(event) => event.preventDefault()}
                    />
                    <Checkbox {...checkAll(everyName)}>Select all</Checkbox>
                </>
            }
        >
            <div className="flex flex-wrap items-center gap-2 border-b border-ink/15 px-4 py-3">
                {tabs.map(([name, count]) => (
                    <Button
                        key={name}
                        size="small"
                        shape="round"
                        type={name === group ? "primary" : "default"}
                        aria-pressed={name === group}
                        onClick={() => setGroup(name)}
                    >
                        {name} <span className="opacity-75">{count}</span>
                    </Button>
                ))}
                <span className="flex items-center gap-2 sm:ms-auto">
                    <Switch
                        size="small"
                        aria-label="Selected only"
                        checked={onlySelected}
                        onChange={setOnlySelected}
                    />
                    Selected only
                </span>
            </div>
            {shown.length ? (
                <Collapse
                    ghost
                    collapsible="icon"
                    defaultActiveKey={groups}
                    className="px-4 py-2"
                    classNames={{ header: "px-0", body: "px-0 pt-1" }}
                    items={groups
                        .map((name) => [name, shown.filter((module) => module.group === name)])
                        .filter(([, inGroup]) => inGroup.length)
                        .map(([name, inGroup]) => {
                            const names = inGroup.flatMap(({ permissions }) => permissions);
                            return {
                                key: name,
                                label: (
                                    <div className="flex items-center gap-3">
                                        <Checkbox className="font-semibold" {...checkAll(names)}>
                                            {name}
                                        </Checkbox>
                                        <span className="h-px flex-1 bg-ink/15" />
                                        <span className="text-xs text-muted">
                                            {selectedIn(names)} / {names.length}
                                        </span>
                                    </div>
                                ),
                                children: (
                                    <div className="grid items-start gap-3 md:grid-cols-2">
                                        {inGroup.map((module) => (
                                            <ModuleCard
                                                key={module.key}
                                                module={module}
                                                value={value}
                                                can={can}
                                                checkAll={checkAll(module.permissions)}
                                                onChange={change}
                                            />
                                        ))}
                                    </div>
                                ),
                            };
                        })}
                />
            ) : (
                <Empty
                    className="py-10"
                    image={Empty.PRESENTED_IMAGE_SIMPLE}
                    description={onlySelected && !text ? "Nothing is selected here yet." : "No module found."}
                />
            )}
        </FormSection>
    );
}
