import React from "react";

// Read only details in titled groups, see utils/profileFields.js.
export default function ProfileSections({ sections, values }) {
    return (
        <div className="flex flex-col gap-8">
            {sections.map(({ title, fields }) => (
                <section key={title}>
                    <h2 className="mb-4 border-b border-divider pb-2 text-base font-semibold">{title}</h2>
                    <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        {fields.map(({ label, key, className, render = (value) => value }) => (
                            <div key={key} className={className}>
                                <dt className="text-xs text-muted">{label}</dt>
                                <dd className="mt-0.5 font-medium wrap-anywhere">
                                    {values[key] ? render(values[key]) : "—"}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </section>
            ))}
        </div>
    );
}
