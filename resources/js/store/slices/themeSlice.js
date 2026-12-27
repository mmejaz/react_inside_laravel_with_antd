import { createSlice } from "@reduxjs/toolkit";
import { DEFAULT_SETTINGS, LIMITS, findPreset } from "../../config/themes";

const STORAGE_KEY = "themeSettings";

const inRange = (value, { min, max }) => Number.isFinite(value) && value >= min && value <= max;

const isValid = {
    preset: (value) => Boolean(findPreset(value)),
    mode: (value) => ["light", "dark", "system"].includes(value),
    compact: (value) => typeof value === "boolean",
    colorPrimary: (value) => /^#[0-9a-f]{6}$/i.test(value),
    borderRadius: (value) => inRange(value, LIMITS.borderRadius),
    fontSize: (value) => inRange(value, LIMITS.fontSize),
};

// Ignores anything missing or malformed, so old saved data cannot break the UI.
function loadSettings() {
    try {
        const saved = JSON.parse(localStorage.getItem(STORAGE_KEY)) ?? {};
        const valid = Object.keys(DEFAULT_SETTINGS).filter(
            (key) => key in saved && isValid[key](saved[key])
        );
        return { ...DEFAULT_SETTINGS, ...Object.fromEntries(valid.map((key) => [key, saved[key]])) };
    } catch {
        return DEFAULT_SETTINGS;
    }
}

export function saveSettings(settings) {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(settings));
    } catch {
        // Storage can be full or blocked; the theme still works for this visit.
    }
}

const themeSlice = createSlice({
    name: "theme",
    initialState: loadSettings,
    reducers: {
        updateTheme: (state, action) => ({ ...state, ...action.payload }),
        applyPreset(state, action) {
            const { key, colorPrimary, borderRadius, mode } = findPreset(action.payload);
            return { ...state, preset: key, colorPrimary, borderRadius, mode: mode ?? state.mode };
        },
        resetTheme: () => DEFAULT_SETTINGS,
    },
});

export const { updateTheme, applyPreset, resetTheme } = themeSlice.actions;
export default themeSlice.reducer;
