import React from "react";
import { Card } from "antd";
import ProfileSections from "../../../components/ProfileSections";
import { PROFILE_SECTIONS } from "../../../utils/profileFields";

const ACCOUNT = {
    title: "Account",
    fields: [
        { label: "Name", key: "name" },
        { label: "Email", key: "email" },
    ],
};

// Read only: the user can change just their picture, in ProfileSummary.
export default function ProfileDetails({ profile }) {
    return (
        <Card>
            <ProfileSections sections={[ACCOUNT, ...PROFILE_SECTIONS]} values={profile} />
        </Card>
    );
}
