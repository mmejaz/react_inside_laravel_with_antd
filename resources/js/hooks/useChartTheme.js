import { useMemo } from "react";
import { theme } from "antd";
import useIsDark from "./useIsDark";

// The `theme` option for every chart, so it matches the rest of the app.
export default function useChartTheme() {
    const isDark = useIsDark();
    const { token } = theme.useToken();

    return useMemo(
        () => ({
            type: isDark ? "classicDark" : "classic",
            tooltip: {
                css: {
                    ".g2-tooltip": {
                        "font-family": token.fontFamily,
                        background: token.colorBgElevated,
                        color: token.colorText,
                    },
                    ".g2-tooltip-title": { color: token.colorText },
                    ".g2-tooltip-list-item-name-label": { color: token.colorText },
                    ".g2-tooltip-list-item-value": { color: token.colorText },
                },
            },
        }),
        [isDark, token]
    );
}
