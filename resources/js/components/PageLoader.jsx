import { Spin } from "antd";

export default function PageLoader({ className = "h-64" }) {
    return (
        <div className={`grid place-items-center ${className}`}>
            <Spin size="large" />
        </div>
    );
}
