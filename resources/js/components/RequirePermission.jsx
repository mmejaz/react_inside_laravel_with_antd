import { EyeInvisibleOutlined, LockOutlined } from "@ant-design/icons";
import { Card, Result } from "antd";
import { Navigate, useLocation } from "react-router-dom";
import useCan from "../hooks/useCan";
import useMenuPages from "../hooks/useMenuPages";

// Shows a module's page only to users whose role allows it, and not while the
// module is hidden.
export default function RequirePermission({ path, permission, children }) {
    const can = useCan();
    const { pathname } = useLocation();
    const pages = useMenuPages();

    if (pages.some(({ key }) => key === path)) return children;

    // Login leads to "/", so someone without the dashboard starts on their own first page.
    if (pathname === "/" && pages.length) return <Navigate to={pages[0].key} replace />;

    return (
        <Card>
            {can(permission) ? (
                <Result
                    icon={<EyeInvisibleOutlined />}
                    title="This page is hidden"
                    subTitle="It is turned off in this portal for now. Ask an administrator if you need it."
                />
            ) : (
                <Result
                    icon={<LockOutlined />}
                    title="No access"
                    subTitle="Your role does not allow this page. Ask an administrator for access."
                />
            )}
        </Card>
    );
}
