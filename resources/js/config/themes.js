import { theme as antdTheme } from "antd";

const MONO = "'Cascadia Code', Consolas, 'Courier New', monospace";

// Picking a preset fills in every setting; `token` holds extras that the
// drawer has no control for.
export const PRESETS = [
    { key: "lucy", label: "Lucy", colorPrimary: "#dc143c", borderRadius: 6 },
    { key: "antd", label: "Ant Design", colorPrimary: "#1677ff", borderRadius: 6 },
    {
        key: "material",
        label: "Material",
        colorPrimary: "#1976d2",
        borderRadius: 4,
        token: { fontFamily: "Roboto, 'Segoe UI', Arial, sans-serif" },
    },
    { key: "mono", label: "Mono", colorPrimary: "#595959", borderRadius: 8 },
    { key: "violet", label: "Violet", colorPrimary: "#6f42c1", borderRadius: 12 },
    {
        key: "cartoon",
        label: "Cartoon",
        colorPrimary: "#d4570f",
        borderRadius: 16,
        token: { lineWidth: 2 },
    },
    {
        key: "geek",
        label: "Geek",
        colorPrimary: "#2f9e5b",
        borderRadius: 0,
        mode: "dark",
        token: { fontFamily: MONO },
    },
];

export const LIMITS = {
    borderRadius: { min: 0, max: 16 },
    fontSize: { min: 12, max: 18 },
};

export const DEFAULT_SETTINGS = {
    preset: "lucy",
    mode: "light", // light | dark | system
    compact: false,
    colorPrimary: "#dc143c",
    borderRadius: 6,
    fontSize: 14,
};

export const findPreset = (key) => PRESETS.find((preset) => preset.key === key);

export function buildTheme({ preset, compact, colorPrimary, borderRadius, fontSize }, isDark) {
    const algorithm = [isDark ? antdTheme.darkAlgorithm : antdTheme.defaultAlgorithm];
    if (compact) algorithm.push(antdTheme.compactAlgorithm);

    return {
        algorithm,
        token: {
            ...findPreset(preset)?.token,
            colorPrimary,
            colorLink: colorPrimary,
            borderRadius,
            fontSize,
        },
        components: {
            // Transparent, so the sidebar's tint shows through.
            Menu: {
                itemBg: "transparent",
                subMenuItemBg: "transparent",
                itemSelectedBg: colorPrimary,
                itemSelectedColor: "#fff",
            },
        },
    };
}
