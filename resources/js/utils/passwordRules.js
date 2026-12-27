// The rules of a new password, as Laravel checks them: AppServiceProvider.
export const PASSWORD_RULES = [
    { label: "At least 8 characters", isMet: (value) => [...value].length >= 8 },
    { label: "An uppercase letter (A–Z)", isMet: (value) => /\p{Lu}/u.test(value) },
    { label: "A lowercase letter (a–z)", isMet: (value) => /\p{Ll}/u.test(value) },
    { label: "A number (0–9)", isMet: (value) => /\p{N}/u.test(value) },
    { label: "A symbol (such as ! @ # $)", isMet: (value) => /[\p{Z}\p{S}\p{P}]/u.test(value) },
];

export const PASSWORD_HINT = "At least 8 characters, with upper and lower case letters, a number and a symbol.";

// For the `rules` of an antd password field.
export const strongPassword = {
    validator: (_, value) =>
        !value || PASSWORD_RULES.every(({ isMet }) => isMet(value))
            ? Promise.resolve()
            : Promise.reject(new Error(PASSWORD_HINT)),
};
