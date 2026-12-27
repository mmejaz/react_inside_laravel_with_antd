import { useMutation, useQuery } from "@tanstack/react-query";
import api from "../gateway/api";
import { logOut, sessionQuery, startSession } from "../gateway/session";

// Signing in and out, and who is signed in.
//
//   const user = useUser();
//   const login = useLogin();
//   login.mutate({ email, password });

// { data: { user, signedOut }, isPending }, pending until we know whether there is a session.
export const useSession = () => useQuery(sessionQuery);

// The signed-in user, or null.
export const useUser = () => useSession().data?.user ?? null;

// Passwords and codes are not kept after the form is gone.
const useAuthMutation = (mutationFn) => useMutation({ mutationFn, gcTime: 0 });

// Resolves to { two_factor: true } when the account still needs a code.
// `can_trust_device` tells whether the code can be skipped here from now on.
export const useLogin = () =>
    useAuthMutation(async (credentials) => {
        const { data } = await api.post("login", credentials);
        if (!data.two_factor) await startSession();
        return data;
    });

// Takes { code } from an authenticator app or { recovery_code }, and { trust_device }.
export const useConfirmTwoFactor = () =>
    useAuthMutation(async (values) => {
        await api.post("two-factor-challenge", values);
        await startSession();
    });

export const useLogout = () => useAuthMutation(logOut);

export const useSendResetLink = () =>
    useAuthMutation(async (values) => (await api.post("forgot-password", values)).data);

export const useResetPassword = () =>
    useAuthMutation(async (values) => (await api.post("reset-password", values)).data);
