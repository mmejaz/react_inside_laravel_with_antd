import React from "react";
import { Button, Card, Result } from "antd";

// Keeps the menu working when a page fails, instead of a blank screen. A page
// also fails to load when a new version was put online while this one was open.
// Only a class can catch this in React.
export default class ErrorBoundary extends React.Component {
    state = { failed: false };

    static getDerivedStateFromError() {
        return { failed: true };
    }

    render() {
        if (!this.state.failed) return this.props.children;

        return (
            <Card>
                <Result
                    status="error"
                    title="This page could not be shown"
                    subTitle="Reload it. If that does not help, tell an administrator."
                    extra={
                        <Button type="primary" onClick={() => window.location.reload()}>
                            Reload
                        </Button>
                    }
                />
            </Card>
        );
    }
}
