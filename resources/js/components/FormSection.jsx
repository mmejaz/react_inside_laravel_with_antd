import React from "react";

// A numbered part of a long form, with a line under its heading. `tools` sit
// at the end of the heading.
export default function FormSection({ number, title, subtitle, tools, children }) {
    return (
        <section className="min-w-0 rounded-app border border-ink/15">
            <header className="flex flex-wrap items-center gap-3 border-b border-ink/15 px-4 py-3">
                <span className="grid size-8 flex-none place-items-center rounded-app bg-primary/10 font-bold text-primary dark:text-ink">
                    {number}
                </span>
                <div className="me-auto min-w-0">
                    <h3 className="font-semibold">{title}</h3>
                    <p className="text-xs text-muted">{subtitle}</p>
                </div>
                {tools}
            </header>
            {children}
        </section>
    );
}
