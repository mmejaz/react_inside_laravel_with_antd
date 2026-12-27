import React, { Suspense, useState } from "react";
import { MenuFoldOutlined, MenuUnfoldOutlined } from "@ant-design/icons";
import { Button, Drawer, Layout } from "antd";
import { Outlet, useLocation } from "react-router-dom";
import ErrorBoundary from "../components/ErrorBoundary";
import PageLoader from "../components/PageLoader";
import SidebarContent from "../components/SidebarContent";
import Topbar from "../components/topbar/Topbar";

const { Sider, Content, Footer } = Layout;

// Charts only measure their space again when the window resizes.
const refitCharts = (event) => {
    if (event.target === event.currentTarget && event.propertyName === "width") {
        window.dispatchEvent(new Event("resize"));
    }
};

// A fixed sidebar on wide screens, a drawer on phones and tablets.
export default function AdminLayout() {
    const [collapsed, setCollapsed] = useState(false);
    const [drawerOpen, setDrawerOpen] = useState(false);
    const { pathname } = useLocation();

    return (
        <Layout className="min-h-screen">
            <Sider
                collapsed={collapsed}
                theme="light"
                width={250}
                onTransitionEnd={refitCharts}
                className="sticky top-0 h-screen border-e border-neutral-300 dark:border-divider bg-sidebar max-lg:hidden"
            >
                <div className="flex h-full flex-col">
                    <div className="min-h-0 flex-1">
                        <SidebarContent collapsed={collapsed} />
                    </div>
                    <Button
                        type="text"
                        aria-label={collapsed ? "Expand sidebar" : "Collapse sidebar"}
                        className="h-12 w-full rounded-none border-0 border-t border-neutral-300 dark:border-divider hover:bg-primary hover:text-white"
                        icon={collapsed ? <MenuUnfoldOutlined /> : <MenuFoldOutlined />}
                        onClick={() => setCollapsed(!collapsed)}
                    />
                </div>
            </Sider>
            <Drawer
                placement="left"
                size={280}
                open={drawerOpen}
                onClose={() => setDrawerOpen(false)}
                closable={false}
                rootClassName="lg:hidden"
                classNames={{ body: "bg-sidebar p-0" }}
            >
                <SidebarContent onNavigate={() => setDrawerOpen(false)} />
            </Drawer>
            <Layout className="min-w-0">
                <Topbar onOpenMenu={() => setDrawerOpen(true)} />
                <Content className="p-4">
                    {/* The key lets another page open after one failed. */}
                    <ErrorBoundary key={pathname}>
                        <Suspense fallback={<PageLoader />}>
                            <Outlet />
                        </Suspense>
                    </ErrorBoundary>
                </Content>
                <Footer className="text-center">Copyright designed by Muhammad Ejaz</Footer>
            </Layout>
        </Layout>
    );
}
