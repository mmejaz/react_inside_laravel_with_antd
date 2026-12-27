import React, { useMemo } from "react";
import { Pie } from "@ant-design/charts";
import { Card, theme } from "antd";
import useChartTheme from "../../../hooks/useChartTheme";
import { shades } from "../../../utils/color";
import { programs } from "../data";

export default function ProgramShareCard({ className }) {
    const { token } = theme.useToken();
    const chartTheme = useChartTheme();

    const chart = useMemo(
        () => ({
            data: programs,
            angleField: "students",
            colorField: "name",
            innerRadius: 0.6,
            height: 290,
            scale: { color: { range: shades(token.colorPrimary, programs.length) } },
            style: { stroke: token.colorBgContainer, lineWidth: 2 },
            legend: {
                color: {
                    position: "bottom",
                    layout: { justifyContent: "center" },
                    itemLabelFontSize: 13,
                    labelFormatter: (name) =>
                        `${name}: ${programs.find((program) => program.name === name).students}`,
                },
            },
            tooltip: { title: "name", items: [{ field: "students", name: "Students" }] },
            theme: chartTheme,
        }),
        [token, chartTheme]
    );

    return (
        <Card title="Students by program" className={className}>
            <Pie {...chart} />
        </Card>
    );
}
