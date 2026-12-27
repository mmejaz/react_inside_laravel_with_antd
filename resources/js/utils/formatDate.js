// "27 Dec 2026"
export default function formatDate(date) {
    return new Date(date).toLocaleDateString("en-GB", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
}

// "10:45 am"
export function formatTime(date) {
    return new Date(date).toLocaleTimeString("en-GB", {
        hour: "numeric",
        minute: "2-digit",
        hour12: true,
    });
}

// "27 Dec 2026, 10:45 am"
export function formatDateTime(date) {
    return `${formatDate(date)}, ${formatTime(date)}`;
}
