import queryClient from "../config/queryClient";
import api from "./api";
import { restoreBranch } from "./branch";

// Who is signed in: { user, signedOut }. `user` is null for a guest, and
// `signedOut` tells that Laravel ended the session while a page was open.
// Components read it through hooks/useAuth.js.
const SESSION_KEY = ["session"];

// Everything else in the cache belongs to the signed-in user.
const ofTheUser = { predicate: ({ queryKey }) => queryKey[0] !== SESSION_KEY[0] };

const currentSession = () => queryClient.getQueryData(SESSION_KEY);

async function fetchSession({ signal }) {
    try {
        const { data } = await api.get("api/user", { signal });
        // `branch_id` is the one chosen in the top bar, which every later request names.
        const user = { ...data, branch_id: restoreBranch(data.branches) };
        // Another tab of this browser signed in as someone else.
        const before = currentSession()?.user;
        if (before && before.id !== user.id) reloadUserData();
        return { user, signedOut: false };
    } catch (error) {
        if (error.response?.status !== 401) throw error;
        return { user: null, signedOut: currentSession()?.signedOut ?? false };
    }
}

// Asks Laravel once, and again each time the user comes back to this tab: they
// may have been signed out in the meantime.
export const sessionQuery = {
    queryKey: SESSION_KEY,
    queryFn: fetchSession,
    staleTime: Infinity,
    gcTime: Infinity,
    refetchOnWindowFocus: "always",
};

// After something the top bar or the menu shows has changed.
export const refreshSession = () => queryClient.invalidateQueries({ queryKey: SESSION_KEY });

// After signing in. An answer from before that would still say "guest".
export async function startSession() {
    await queryClient.cancelQueries({ queryKey: SESSION_KEY });
    return queryClient.fetchQuery({ ...sessionQuery, staleTime: 0 });
}

// The next user on this computer must not see this user's data.
function endSession(signedOut) {
    queryClient.setQueryData(SESSION_KEY, { user: null, signedOut });
    queryClient.removeQueries(ofTheUser);
}

export async function logOut() {
    try {
        await api.post("logout");
    } catch (error) {
        // 401 means the session had already ended, so the user is logged out.
        if (error.response?.status !== 401) throw error;
    }
    await queryClient.cancelQueries({ queryKey: SESSION_KEY });
    endSession(false);
}

// Loads what the pages show again, such as for another branch.
export function reloadUserData() {
    return queryClient.resetQueries(ofTheUser);
}

// Only through useBranch, which also tells Laravel.
export function setSessionBranch(id) {
    queryClient.setQueryData(SESSION_KEY, (session) => ({
        ...session,
        user: { ...session.user, branch_id: id },
    }));
}

// The session ran out, or the user logged in on another device or changed the
// password there: back to login.
api.interceptors.response.use(undefined, (error) => {
    if (error.response?.status === 401 && currentSession()?.user) endSession(true);
    return Promise.reject(error);
});
