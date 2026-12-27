import React from "react";
import { Card } from "antd";

// The work on the left, what to know about it on the right.
export default function SplitCard({ icon, title, extra, aside, children }) {
    return (
        <Card
            title={
                <span className="flex items-center gap-2">
                    <span className="text-primary">{icon}</span>
                    {title}
                </span>
            }
            extra={extra}
            classNames={{ body: "p-0" }}
        >
            <div className="grid lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div className="p-5 sm:p-6">{children}</div>
                <aside className="border-t border-divider bg-primary/5 p-5 sm:p-6 lg:border-s lg:border-t-0">
                    {aside}
                </aside>
            </div>
        </Card>
    );
}
