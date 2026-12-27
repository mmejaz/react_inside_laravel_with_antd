import React, { useMemo, useState } from "react";
import { Column } from "@ant-design/charts";
import { CheckOutlined, ClockCircleOutlined } from "@ant-design/icons";
import { Card, Segmented, Statistic, theme } from "antd";
import useChartTheme from "../../../hooks/useChartTheme";
import { monthlyFees } from "../data";

const PERIODS = [
    { label: "6 months", value: 6 },
    { label: "12 months", value: 12 },
];

const rupees = (value) => `Rs ${value.toLocaleString("en")}`;
const millions = (value) => (value ? `${value / 1000000}M` : "0");

function Total({ label, value, share, icon, tone }) {
    return (
        <div className="flex items-center gap-4">
            <span className={`grid size-11 flex-none place-items-center rounded-app text-lg ${tone}`}>
                {icon}
            </span>
            <Statistic title={`${label} (${share}%)`} value={value} prefix="Rs" />
        </div>
    );
}

export default function FeeCard() {
    const { token } = theme.useToken();
    const chartTheme = useChartTheme();
    const [period, setPeriod] = useState(6);

    const months = useMemo(() => monthlyFees.slice(-period), [period]);
    const received = months.reduce((total, month) => total + month.received, 0);
    const pending = months.reduce((total, month) => total + month.pending, 0);
    const receivedShare = Math.round((received / (received + pending)) * 100);

    const chart = useMemo(
        () => ({
            data: months.flatMap(({ month, received, pending }) => [
                { month, type: "Received", amount: received },
                { month, type: "Pending", amount: pending },
            ]),
            xField: "month",
            yField: "amount",
            colorField: "type",
            group: true,
            height: 260,
            // Grey beside the theme colour stays readable for colour-blind people.
            scale: { color: { range: [token.colorPrimary, "#a6a6a6"] } },
            style: { radiusTopLeft: 4, radiusTopRight: 4, maxWidth: 24 },
            axis: { x: { title: false }, y: { title: false, labelFormatter: millions } },
            legend: { color: { position: "bottom", layout: { justifyContent: "center" } } },
            tooltip: { items: [{ channel: "y", valueFormatter: rupees }] },
            theme: chartTheme,
        }),
        [months, token.colorPrimary, chartTheme]
    );

    return (
        <Card
            title="Monthly fee"
            extra={<Segmented options={PERIODS} value={period} onChange={setPeriod} />}
        >
            <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_280px]">
                <div className="min-w-0">
                    <Column {...chart} />
                </div>
                <div className="flex flex-wrap content-center gap-6 border-divider max-xl:border-t max-xl:pt-6 xl:flex-col xl:justify-center xl:border-s xl:ps-6">
                    <Total
                        label="Received"
                        value={received}
                        share={receivedShare}
                        icon={<CheckOutlined />}
                        tone="bg-primary text-white"
                    />
                    <Total
                        label="Pending"
                        value={pending}
                        share={100 - receivedShare}
                        icon={<ClockCircleOutlined />}
                        tone="bg-neutral-500/20 text-ink"
                    />
                </div>
            </div>
        </Card>
    );
}
