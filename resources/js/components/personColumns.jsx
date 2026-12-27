import React from "react";
import { Avatar, Tag } from "antd";
import { PROFILE_SECTIONS } from "../utils/profileFields";
import ProfileSections from "./ProfileSections";

// The parts of a table and view screen that students and teachers share.

export const personColumn = (title, searchPlaceholder) => ({
    title,
    key: "search",
    searchPlaceholder,
    dataIndex: "name",
    render: (name, { email }) => (
        <div className="flex items-center gap-3">
            <Avatar className="flex-none bg-primary/10 font-semibold text-primary">
                {name.charAt(0).toUpperCase()}
            </Avatar>
            <div>
                <div className="font-semibold">{name}</div>
                <div className="text-muted">{email}</div>
            </div>
        </div>
    ),
});

export const branchColumn = (branchFilter) => ({
    title: "Branch",
    ...branchFilter,
    dataIndex: "branch",
    copyText: ({ name }) => name,
    render: ({ name }) => <Tag className="m-0">{name}</Tag>,
});

// `statuses` is { active: { label: "Active", color: "success" }, ... }.
export const statusColumn = (statuses) => ({
    title: "Status",
    key: "status",
    filters: Object.entries(statuses).map(([value, { label }]) => ({ text: label, value })),
    filterMultiple: false,
    dataIndex: "status",
    copyText: (status) => statuses[status].label,
    render: (status) => (
        <Tag color={statuses[status].color} className="m-0">
            {statuses[status].label}
        </Tag>
    ),
});

export const statusOptions = (statuses) =>
    Object.entries(statuses).map(([value, { label }]) => ({ value, label }));

// Laravel sends the profile only to those who may edit the person.
export const profileOf = ({ profile }) =>
    profile && (
        <div className="rounded-app border border-divider p-4">
            <ProfileSections sections={PROFILE_SECTIONS} values={profile} />
        </div>
    );
