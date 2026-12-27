import { Card, Statistic } from "antd";

// `tone` is the icon's Tailwind colours, e.g. "bg-amber-500/10 text-amber-500".
export default function StatCard({ icon, tone = "bg-primary/10 text-primary", ...statistic }) {
    return (
        <Card>
            <div className="flex items-center justify-between gap-4">
                <Statistic {...statistic} />
                <span
                    className={`grid size-11 flex-none place-items-center rounded-app text-xl ${tone}`}
                >
                    {icon}
                </span>
            </div>
        </Card>
    );
}
