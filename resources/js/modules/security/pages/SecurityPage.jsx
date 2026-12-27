import React from "react";
import PageHeader from "../../../components/PageHeader";
import MfaCard from "../components/MfaCard";
import PasswordCard from "../components/PasswordCard";

// How the signed-in user signs in. Like My Account, everyone has it.
export default function SecurityPage() {
    return (
        <div className="flex flex-col gap-4">
            <PageHeader title="Password & MFA" subtitle="Keep your account safe." />
            <PasswordCard />
            <MfaCard />
        </div>
    );
}
