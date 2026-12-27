// Shows Laravel's validation errors under the fields of an antd form.
export default function showFormErrors(form, error) {
    const errors = error.response?.data?.errors;
    if (!form || !errors) return;

    form.setFields(
        Object.entries(errors).map(([field, messages]) => ({
            // Laravel writes nested fields as "guardians.0.name".
            name: field.split(".").map((key) => (/^\d+$/.test(key) ? Number(key) : key)),
            errors: messages,
        }))
    );
}
