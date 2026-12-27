import { FireFilled } from "@ant-design/icons";
import { BRAND_NAME } from "../config/brand";

export function LogoMark() {
    return (
        <span className="flex size-10 flex-none items-center justify-center rounded-full bg-primary text-2xl text-white">
            <FireFilled />
        </span>
    );
}

export default function Logo({ collapsed }) {
    return (
        <div className="flex h-16 flex-none items-center justify-center gap-3 border-b border-neutral-300 dark:border-divider">
            <LogoMark />
            {!collapsed && (
                <span className="text-lg font-semibold whitespace-nowrap">{BRAND_NAME}</span>
            )}
        </div>
    );
}
