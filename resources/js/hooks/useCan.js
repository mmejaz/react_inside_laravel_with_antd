import { useUser } from "./useAuth";

// const can = useCan();
// can("users.add") is true when the signed-in user's role allows it. Laravel
// checks every request again, so this only decides what to show.
export default function useCan() {
    const permissions = useUser()?.permissions;
    return (permission) => Boolean(permissions?.includes(permission));
}
