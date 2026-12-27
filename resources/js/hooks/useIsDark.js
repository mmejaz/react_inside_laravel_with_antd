import { useSyncExternalStore } from "react";
import { useSelector } from "react-redux";

const query = window.matchMedia("(prefers-color-scheme: dark)");

const subscribe = (callback) => {
    query.addEventListener("change", callback);
    return () => query.removeEventListener("change", callback);
};

export const isDarkMode = (mode) => (mode === "system" ? query.matches : mode === "dark");

export default function useIsDark() {
    const mode = useSelector((state) => state.themeSlice.mode);
    return useSyncExternalStore(subscribe, () => isDarkMode(mode));
}
