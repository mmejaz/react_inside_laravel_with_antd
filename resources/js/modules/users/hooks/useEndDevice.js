import { useQueryClient } from "@tanstack/react-query";
import { useDeleteResource } from "../../../hooks/useResource";

// Deletes one device of a user, under /api/users/{id}. The promise is for
// Popconfirm, which waits for it; the user has already seen any error.
//
//   const end = useEndDevice(user.id);
//   end("session");
//   end("trusted-devices/3");
export default function useEndDevice(userId) {
    const queryClient = useQueryClient();
    const { mutateAsync } = useDeleteResource("users");

    return (device) =>
        mutateAsync(`${userId}/${device}`)
            .catch(() => {})
            .then(() =>
                // The devices and the history of this user are both old now.
                queryClient.invalidateQueries({
                    predicate: ({ queryKey }) => queryKey[0].startsWith(`users/${userId}/`),
                })
            );
}
