import { useResourceList } from "./useResource";

// Spread into a column to filter the list by branch from its header, as
// usePortalFilter does by portal. Only the signed-in user's branches are there.
export default function useBranchFilter() {
    const { data } = useResourceList("branch-options", {}, { staleTime: 0 });

    return {
        key: "branch_id",
        filterLabel: "Branch",
        filters: (data?.data ?? []).map(({ id, name }) => ({ text: name, value: id })),
        filterMultiple: false,
    };
}
