import React, { useState } from "react";
import {
    CheckCircleFilled,
    EyeInvisibleOutlined,
    EyeOutlined,
    MobileOutlined,
    QrcodeOutlined,
    ReloadOutlined,
    SafetyCertificateOutlined,
    UnlockOutlined,
} from "@ant-design/icons";
import { useQueryClient } from "@tanstack/react-query";
import { Alert, App, Button, Popconfirm, Skeleton, Tag, Typography } from "antd";
import api from "../../../gateway/api";
import { useResourceList } from "../../../hooks/useResource";
import errorMessage from "../../../utils/errorMessage";
import useProtectedStep from "../hooks/useProtectedStep";
import MfaSetup from "./MfaSetup";
import SplitCard from "./SplitCard";

const TWO_FACTOR = "user/two-factor-authentication";
const RECOVERY_CODES = "user/two-factor-recovery-codes";

const AboutApps = () => (
    <>
        <h3 className="mb-3 flex items-center gap-2 font-semibold">
            <MobileOutlined className="text-primary" />
            Google Authenticator
        </h3>
        <div className="flex flex-col gap-3 text-muted">
            <p>Install it on your phone from the Play Store or the App Store. It is free and works without internet.</p>
            <p>Microsoft Authenticator, Authy and other such apps work too.</p>
            <p>Lost your phone and your recovery codes? An administrator can turn MFA off for you on the Users page.</p>
        </div>
    </>
);

function RecoveryCodes({ codes }) {
    return (
        <div className="mt-5 rounded-app border border-divider p-4">
            <Typography.Text strong copyable={{ text: codes.join("\n") }}>
                Recovery codes
            </Typography.Text>
            <ul className="mt-3 grid gap-x-6 gap-y-1.5 font-mono wrap-anywhere sm:grid-cols-2">
                {codes.map((code) => (
                    <li key={code}>{code}</li>
                ))}
            </ul>
        </div>
    );
}

// Two-factor sign-in with an authenticator app. The changes are Fortify's own
// /user/two-factor-* routes.
export default function MfaCard() {
    const { message } = App.useApp();
    const queryClient = useQueryClient();
    const { run, isRunning, passwordDialog } = useProtectedStep();
    const { data, error, refetch } = useResourceList("two-factor", {}, { staleTime: 0 });
    // The secrets stay only in this page, not in the query cache.
    const [setup, setSetup] = useState(null); // { url, secretKey }
    const [codes, setCodes] = useState([]);
    const status = data?.data;

    const refresh = () => queryClient.invalidateQueries({ queryKey: ["two-factor"] });

    const loadSetup = async () => {
        const [qr, key] = await Promise.all([
            api.get("user/two-factor-qr-code"),
            api.get("user/two-factor-secret-key"),
        ]);
        setSetup({ url: qr.data.url, secretKey: key.data.secretKey });
    };

    const loadCodes = async () => setCodes((await api.get(RECOVERY_CODES)).data);

    const turnOn = async () => {
        await api.post(TWO_FACTOR);
        await loadSetup();
        await refresh();
    };

    const turnOff = async () => {
        await api.delete(TWO_FACTOR);
        setSetup(null);
        setCodes([]);
        await refresh();
    };

    const confirmed = async () => {
        message.success("MFA is on. Save your recovery codes.");
        setSetup(null);
        await refresh();
        run(loadCodes);
    };

    const newCodes = async () => {
        await api.post(RECOVERY_CODES);
        await loadCodes();
        message.success("The old recovery codes no longer work.");
    };

    const content = () => {
        if (error) {
            return (
                <Alert
                    type="error"
                    showIcon
                    title={errorMessage(error)}
                    action={<Button size="small" onClick={() => refetch()}>Try again</Button>}
                />
            );
        }
        if (!status) return <Skeleton active />;

        if (status.enabled) {
            return (
                <>
                    <h3 className="mb-1.5 flex items-center gap-2 text-base font-semibold">
                        <CheckCircleFilled className="text-green-600" />
                        MFA is on
                    </h3>
                    <p className="max-w-xl text-muted">
                        Each sign-in asks for a code from your authenticator app. Keep your recovery codes somewhere
                        safe: each one signs you in once if you lose your phone.
                    </p>
                    {codes.length > 0 && <RecoveryCodes codes={codes} />}
                    <div className="mt-5 flex flex-wrap gap-2">
                        <Button
                            icon={codes.length ? <EyeInvisibleOutlined /> : <EyeOutlined />}
                            disabled={isRunning}
                            onClick={() => (codes.length ? setCodes([]) : run(loadCodes))}
                        >
                            {codes.length ? "Hide recovery codes" : "Show recovery codes"}
                        </Button>
                        <Popconfirm
                            title="Make new recovery codes?"
                            description="The old ones will stop working."
                            okText="Make new codes"
                            onConfirm={() => run(newCodes)}
                        >
                            <Button icon={<ReloadOutlined />} disabled={isRunning}>
                                New recovery codes
                            </Button>
                        </Popconfirm>
                        <Popconfirm
                            title="Turn off MFA?"
                            description="Signing in will ask for your password only."
                            okText="Turn off"
                            okButtonProps={{ danger: true }}
                            onConfirm={() => run(turnOff)}
                        >
                            <Button danger icon={<UnlockOutlined />} disabled={isRunning}>
                                Turn off
                            </Button>
                        </Popconfirm>
                    </div>
                </>
            );
        }

        if (status.pending && setup) {
            return (
                <MfaSetup
                    {...setup}
                    isCancelling={isRunning}
                    onConfirmed={confirmed}
                    onCancel={() => run(turnOff)}
                />
            );
        }

        return (
            <>
                <h3 className="mb-1.5 text-base font-semibold">
                    {status.pending ? "Finish setting up MFA" : "MFA is off"}
                </h3>
                <p className="max-w-xl text-muted">
                    With it on, signing in asks for a 6-digit code from Google Authenticator after your password.
                    Someone who learns your password still cannot get in.
                </p>
                <Button
                    type="primary"
                    className="mt-5"
                    icon={status.pending ? <QrcodeOutlined /> : <SafetyCertificateOutlined />}
                    loading={isRunning}
                    onClick={() => run(status.pending ? loadSetup : turnOn)}
                >
                    {status.pending ? "Show the QR code" : "Turn on MFA"}
                </Button>
            </>
        );
    };

    return (
        <SplitCard
            icon={<SafetyCertificateOutlined />}
            title="MFA with Google Authenticator"
            extra={
                status && (
                    <Tag color={status.enabled ? "success" : "default"} className="m-0">
                        {status.enabled ? "On" : "Off"}
                    </Tag>
                )
            }
            aside={<AboutApps />}
        >
            {content()}
            {passwordDialog}
        </SplitCard>
    );
}
