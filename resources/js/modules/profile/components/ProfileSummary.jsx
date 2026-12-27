import React from "react";
import { CameraOutlined, DeleteOutlined, KeyOutlined } from "@ant-design/icons";
import { App, Avatar, Button, Card, Popconfirm, Tag, Upload } from "antd";
import { useNavigate } from "react-router-dom";
import { useDeleteResource, useSaveResource } from "../../../hooks/useResource";
import formatDate from "../../../utils/formatDate";

const TYPES = ["image/jpeg", "image/png", "image/webp"];
const MAX_SIZE = 2 * 1024 * 1024;

// The user's picture and what others decide about them: roles, date of joining.
export default function ProfileSummary({ profile, onSaved }) {
    const { message } = App.useApp();
    const navigate = useNavigate();
    const upload = useSaveResource("profile/picture");
    const remove = useDeleteResource("profile");
    const { name, email, picture_url, roles, is_super_admin, created_at } = profile;

    const choose = (file) => {
        if (!TYPES.includes(file.type) || file.size > MAX_SIZE) {
            message.error("Choose a JPG, PNG or WebP picture of 2 MB or less.");
        } else {
            const values = new FormData();
            values.set("picture", file);
            upload.mutate(values, { onSuccess: onSaved });
        }
        // Sent above, so Upload does not send it itself.
        return false;
    };

    return (
        <Card classNames={{ body: "p-0" }} className="overflow-hidden">
            <div className="h-24 bg-linear-to-br from-primary/40 to-primary/10" />
            <div className="-mt-14 flex flex-col items-center gap-4 px-6 pb-6 text-center">
                <Avatar
                    size={112}
                    src={picture_url}
                    alt={`Picture of ${name}`}
                    className="border-4 border-container bg-primary text-4xl font-semibold text-white"
                >
                    {name.charAt(0).toUpperCase()}
                </Avatar>
                <div className="w-full">
                    <div className="text-lg font-bold wrap-anywhere">{name}</div>
                    <div className="text-muted wrap-anywhere">{email}</div>
                </div>
                <div className="flex flex-wrap justify-center gap-1">
                    {is_super_admin && (
                        <Tag color="success" className="m-0">
                            Super Admin
                        </Tag>
                    )}
                    {roles.map((role) => (
                        <Tag key={role} color="processing" className="m-0">
                            {role}
                        </Tag>
                    ))}
                    {!is_super_admin && !roles.length && <Tag className="m-0">No role</Tag>}
                </div>
                <div className="flex flex-wrap justify-center gap-2">
                    <Upload accept={TYPES.join(",")} showUploadList={false} beforeUpload={choose}>
                        <Button icon={<CameraOutlined />} loading={upload.isPending}>
                            {picture_url ? "Change picture" : "Add picture"}
                        </Button>
                    </Upload>
                    {picture_url && (
                        <Popconfirm
                            title="Remove your picture?"
                            okText="Remove"
                            okButtonProps={{ danger: true }}
                            onConfirm={() => remove.mutate("picture", { onSuccess: onSaved })}
                        >
                            <Button
                                danger
                                aria-label="Remove picture"
                                icon={<DeleteOutlined />}
                                loading={remove.isPending}
                            />
                        </Popconfirm>
                    )}
                </div>
                <div className="text-xs text-muted">JPG, PNG or WebP, up to 2 MB.</div>
                <div className="flex w-full flex-col gap-3 border-t border-divider pt-4">
                    <div className="flex justify-between gap-4">
                        <span className="text-muted">Member since</span>
                        <span>{formatDate(created_at)}</span>
                    </div>
                    <Button block icon={<KeyOutlined />} onClick={() => navigate("/security")}>
                        Password & MFA
                    </Button>
                </div>
            </div>
        </Card>
    );
}
