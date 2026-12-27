import { useResourceList } from "./useResource";

// Spread into a column to filter the list by portal from its header:
//
//   { title: "Portal", dataIndex: "portal", ...usePortalFilter() }
export default function usePortalFilter() {
    const { data } = useResourceList("portal-options", {}, { staleTime: 0 });

    return {
        key: "portal_id",
        filterLabel: "Portal",
        filters: (data?.data ?? []).map(({ id, name }) => ({ text: name, value: id })),
        filterMultiple: false,
    };
}
