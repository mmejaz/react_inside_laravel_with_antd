import React, { useEffect, useLayoutEffect, useMemo } from "react";
import { StyleProvider } from "@ant-design/cssinjs";
import { App, ConfigProvider, theme as antdTheme } from "antd";
import { useSelector } from "react-redux";
import { buildTheme } from "../config/themes";
import useIsDark from "../hooks/useIsDark";
import { saveSettings } from "../store/slices/themeSlice";

// Antd only styles its own components, so the page behind them and the Tailwind
// colours in app.css need this.
function PageBackground({ isDark }) {
    const { token } = antdTheme.useToken();

    // A layout effect, so it is done before the theme transition takes its snapshot.
    useLayoutEffect(() => {
        const root = document.documentElement;
        root.dataset.theme = isDark ? "dark" : "light";
        root.style.colorScheme = root.dataset.theme;
        root.style.setProperty("--app-primary", token.colorPrimary);
        root.style.setProperty("--app-container", token.colorBgContainer);
        // The sidebar is the container colour with a tint of the theme colour.
        root.style.setProperty(
            "--app-sidebar",
            `color-mix(in srgb, ${token.colorPrimary} ${isDark ? 25 : 8}%, ${token.colorBgContainer})`
        );
        root.style.setProperty("--app-divider", token.colorBorderSecondary);
        root.style.setProperty("--app-radius", `${token.borderRadius}px`);
        root.style.setProperty("--app-text-lg", `${token.fontSizeLG}px`);
        root.style.setProperty("--app-ink", token.colorText);
        root.style.setProperty("--app-muted", token.colorTextSecondary);
        document.body.style.background = token.colorBgLayout;
        document.body.style.color = token.colorText;
        document.body.style.fontFamily = token.fontFamily;
    }, [isDark, token]);

    return null;
}

export default function ThemeProvider({ children }) {
    const settings = useSelector((state) => state.themeSlice);
    const isDark = useIsDark();
    const theme = useMemo(() => buildTheme(settings, isDark), [settings, isDark]);

    useEffect(() => saveSettings(settings), [settings]);

    return (
        <StyleProvider layer>
            <ConfigProvider theme={theme}>
                <PageBackground isDark={isDark} />
                {/* Gives useResource.js messages that follow the theme. */}
                <App>{children}</App>
            </ConfigProvider>
        </StyleProvider>
    );
}
