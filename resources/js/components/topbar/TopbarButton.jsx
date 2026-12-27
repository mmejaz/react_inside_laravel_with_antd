import React, { forwardRef } from "react";
import { Button, Tooltip } from "antd";

// The icon buttons in the top bar. The label is both tooltip and screen reader text.
const TopbarButton = forwardRef(function TopbarButton({ label, className = "", ...props }, ref) {
    return (
        <Tooltip title={label}>
            <Button
                ref={ref}
                type="text"
                size="large"
                aria-label={label}
                className={`flex-none text-muted hover:bg-primary/10 hover:text-primary ${className}`}
                {...props}
            />
        </Tooltip>
    );
});

export default TopbarButton;
