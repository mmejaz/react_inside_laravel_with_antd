import { Card, Typography } from "antd";

// `titleExtra` sits beside the title, `extra` (buttons, filters) on the right.
export default function PageHeader({ title, subtitle, titleExtra, extra }) {
    return (
        <Card classNames={{ body: "px-4 py-2" }}>
            <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                <div className="flex min-w-0 gap-3">
                    <span aria-hidden className="w-1 flex-none rounded-full bg-primary" />
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-3">
                            <Typography.Title level={4} className="m-0">
                                {title}
                            </Typography.Title>
                            {titleExtra}
                        </div>
                        {subtitle && (
                            <Typography.Text type="secondary" className="block text-xs">
                                {subtitle}
                            </Typography.Text>
                        )}
                    </div>
                </div>
                {extra}
            </div>
        </Card>
    );
}
