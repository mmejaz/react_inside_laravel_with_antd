import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { App } from "antd";
import api from "../gateway/api";
import errorMessage from "../utils/errorMessage";
import showFormErrors from "../utils/showFormErrors";

// CRUD for every module, by resource name: "students" talks to /api/students
// and is cached under ["students", ...]. Saving or deleting refreshes all of
// that resource's lists and records.
//
//   const students = useResourceList("students", { page, search });
//   const save = useSaveResource("students", form);
//   const remove = useDeleteResource("students");
//   const renew = useResourceAction("portals", "regenerate-key");
//
//   save.mutate(values, { onSuccess: closeDrawer }); // updates if values has an id
//   remove.mutate(id);
//   renew.mutate(id); // POST /api/portals/{id}/regenerate-key

const urlOf = (resource) => `api/${resource}`;

// `params` go to the server and are part of the cache key, so each page,
// search and filter is cached separately. The old rows stay until new ones land,
// and `signal` cancels a request that is no longer needed.
export function useResourceList(resource, params = {}, options = {}) {
    return useQuery({
        queryKey: [resource, "list", params],
        queryFn: async ({ signal }) =>
            (await api.get(urlOf(resource), { params, signal })).data,
        placeholderData: keepPreviousData,
        ...options,
    });
}

// Waits until there is an id, so it can be called before a row is chosen.
export function useResourceItem(resource, id, options = {}) {
    return useQuery({
        queryKey: [resource, "item", id],
        queryFn: async ({ signal }) =>
            (await api.get(`${urlOf(resource)}/${id}`, { signal })).data,
        enabled: Boolean(id),
        ...options,
    });
}

function useResourceMutation(resource, mutationFn, successText, onError) {
    const queryClient = useQueryClient();
    const { message } = App.useApp();

    return useMutation({
        mutationFn: async (variables) => (await mutationFn(variables)).data,
        onSuccess: (data) => {
            message.success(data?.message || successText);
            // "profile/picture" is a part of "profile".
            queryClient.invalidateQueries({ queryKey: [resource.split("/")[0]] });
        },
        onError: (error) => {
            message.error(errorMessage(error));
            onError?.(error);
        },
    });
}

// Creates, or updates when there is an id. Values can be FormData, for files.
function saveRequest(url, values) {
    const isFormData = values instanceof FormData;
    const id = isFormData ? values.get("id") : values.id;
    if (!id) return api.post(url, values);
    if (!isFormData) return api.put(`${url}/${id}`, values);

    // PHP cannot read files from a real PUT, so Laravel takes a POST marked as one.
    values.set("_method", "put");
    return api.post(`${url}/${id}`, values);
}

// Pass the antd form to show Laravel's validation errors under their fields.
export function useSaveResource(resource, form) {
    return useResourceMutation(
        resource,
        (values) => saveRequest(urlOf(resource), values),
        "Saved.",
        (error) => showFormErrors(form, error)
    );
}

export function useDeleteResource(resource) {
    return useResourceMutation(
        resource,
        (id) => api.delete(`${urlOf(resource)}/${id}`),
        "Deleted."
    );
}

// For what is not plain CRUD: one action on one record.
export function useResourceAction(resource, action) {
    return useResourceMutation(
        resource,
        (id) => api.post(`${urlOf(resource)}/${id}/${action}`),
        "Done."
    );
}
