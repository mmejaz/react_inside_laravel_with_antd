import React from "react";
import formatDate from "./formatDate";

export const GENDERS = { male: "Male", female: "Female", other: "Other" };

const link = (url) =>
    /^https?:\/\//i.test(url) ? (
        <a href={url} target="_blank" rel="noreferrer">
            {url}
        </a>
    ) : (
        url
    );

// The details in a user's profile, for ProfileSections.
export const PROFILE_SECTIONS = [
    {
        title: "Personal details",
        fields: [
            { label: "Date of birth", key: "date_of_birth", render: formatDate },
            { label: "Gender", key: "gender", render: (gender) => GENDERS[gender] },
            { label: "Own contact", key: "phone" },
            { label: "Father's name", key: "father_name" },
            { label: "Father's contact", key: "father_phone" },
        ],
    },
    {
        title: "Address",
        fields: [
            { label: "Country", key: "country" },
            { label: "State", key: "state" },
            { label: "City", key: "city" },
            { label: "Postal code", key: "postal_code" },
            { label: "Address", key: "address", className: "sm:col-span-2" },
        ],
    },
    {
        title: "Links",
        fields: [
            { label: "LinkedIn", key: "linkedin", render: link },
            { label: "GitHub", key: "github", render: link },
        ],
    },
];
