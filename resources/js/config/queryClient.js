import { focusManager, QueryClient } from "@tanstack/react-query";

const MINUTE = 60 * 1000;

// Asking again does not help when the server refused the request (4xx).
const retry = (failureCount, error) => {
    const status = error.response?.status;
    return !(status >= 400 && status < 500) && failureCount < 2;
};

// Coming back to the page means switching to its tab, or to its window when it
// was beside another one. TanStack Query looks only at the first by itself.
focusManager.setEventListener((onFocus) => {
    const listener = () => onFocus();
    window.addEventListener("visibilitychange", listener);
    window.addEventListener("focus", listener);
    return () => {
        window.removeEventListener("visibilitychange", listener);
        window.removeEventListener("focus", listener);
    };
});

// Server data lives here, the signed-in user too; the theme settings live in the Redux store.
const queryClient = new QueryClient({
    defaultOptions: {
        queries: { staleTime: MINUTE, retry },
    },
});

export default queryClient;
