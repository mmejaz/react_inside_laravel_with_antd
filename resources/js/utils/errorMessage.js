const BY_STATUS = {
    401: "You have been signed out. Log in again.",
    404: "This record no longer exists.",
    419: "This page was open for too long. Reload it and try again.",
};

// What to tell the user about a failed request: the server's own message, when
// it sent a readable one.
export default function errorMessage(error) {
    const { status, data } = error.response ?? {};
    return BY_STATUS[status] || data?.message || "Something went wrong. Please try again.";
}
