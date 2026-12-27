import React from "react";
import { Alert, Button } from "antd";
import PageHeader from "../../../components/PageHeader";
import PageLoader from "../../../components/PageLoader";
import { useResourceList } from "../../../hooks/useResource";
import { refreshSession } from "../../../gateway/session";
import errorMessage from "../../../utils/errorMessage";
import ProfileDetails from "../components/ProfileDetails";
import ProfileSummary from "../components/ProfileSummary";

// The signed-in user's own account. Everyone has it, so it is no module with
// permissions; it opens from the menu at the top right.
export default function ProfilePage() {
    const { data, error, refetch } = useResourceList("profile", {}, { staleTime: 0 });
    const profile = data?.data;

    return (
        <div className="flex flex-col gap-4">
            <PageHeader title="My Account" subtitle="You can change your picture. An administrator changes the rest." />
            {profile ? (
                <div className="grid items-start gap-4 lg:grid-cols-[20rem_minmax(0,1fr)]">
                    {/* The top bar shows the picture too. */}
                    <ProfileSummary profile={profile} onSaved={refreshSession} />
                    <ProfileDetails profile={profile} />
                </div>
            ) : error ? (
                <Alert
                    type="error"
                    showIcon
                    title={errorMessage(error)}
                    action={<Button size="small" onClick={() => refetch()}>Try again</Button>}
                />
            ) : (
                <PageLoader />
            )}
        </div>
    );
}
