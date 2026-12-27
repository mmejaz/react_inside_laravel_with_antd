import { saveBranch } from "../gateway/branch";
import { reloadUserData, setSessionBranch } from "../gateway/session";
import { useUser } from "./useAuth";

// The signed-in user's branches, and the one chosen in the top bar (null for all).
export default function useBranch() {
    const { branches, branch_id: branchId } = useUser();

    return {
        branches,
        branchId,
        choose: (id) => {
            saveBranch(id);
            setSessionBranch(id);
            // What is cached came from the other branch.
            reloadUserData();
        },
    };
}
