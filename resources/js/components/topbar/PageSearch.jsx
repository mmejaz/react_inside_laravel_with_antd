import React, { useEffect, useRef, useState } from "react";
import { SearchOutlined } from "@ant-design/icons";
import { AutoComplete, Input } from "antd";
import { useNavigate } from "react-router-dom";
import useMenuPages from "../../hooks/useMenuPages";
import TopbarButton from "./TopbarButton";

const toOption = ({ key, label, icon }) => ({
    value: key,
    label: (
        <span className="flex items-center gap-3 py-1">
            <span className="grid size-8 flex-none place-items-center rounded-app bg-primary/10 text-primary">
                {icon}
            </span>
            {label}
        </span>
    ),
});

// A search box with its results listed below. Phones show a button that opens
// the box over the top bar.
export default function PageSearch() {
    const navigate = useNavigate();
    const pages = useMenuPages();
    const input = useRef(null);
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState("");

    const text = query.trim().toLowerCase();
    const options = pages
        .filter(({ label }) => label.toLowerCase().includes(text))
        .map(toOption);

    // After the render, because a phone's box cannot take focus while hidden.
    useEffect(() => {
        if (open) input.current.focus();
    }, [open]);

    useEffect(() => {
        const onKeyDown = (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
                event.preventDefault();
                setOpen(true);
            }
        };
        window.addEventListener("keydown", onKeyDown);
        return () => window.removeEventListener("keydown", onKeyDown);
    }, []);

    const openPage = (path) => {
        navigate(path);
        setQuery("");
        setOpen(false);
        input.current.blur();
    };

    return (
        <>
            <TopbarButton
                label="Search pages"
                className="md:hidden"
                icon={<SearchOutlined />}
                onClick={() => setOpen(true)}
            />
            <div
                className={`w-full items-center max-md:absolute max-md:inset-0 max-md:z-10 max-md:bg-container max-md:px-4 md:flex md:max-w-80 ${
                    open ? "flex" : "hidden"
                }`}
            >
                <AutoComplete
                    ref={input}
                    className="w-full"
                    value={query}
                    options={options}
                    open={open}
                    defaultActiveFirstOption
                    listHeight={240}
                    notFoundContent={`No page found for "${query}"`}
                    onSearch={setQuery}
                    onSelect={openPage}
                    onOpenChange={setOpen}
                    onFocus={() => setOpen(true)}
                    onBlur={() => setOpen(false)}
                >
                    <Input
                        aria-label="Search pages"
                        placeholder="Search pages"
                        prefix={<SearchOutlined className="me-1 text-muted" />}
                        suffix={
                            <kbd className="rounded-app border border-divider px-1.5 py-0.5 font-sans text-xs text-muted max-md:hidden">
                                Ctrl K
                            </kbd>
                        }
                    />
                </AutoComplete>
            </div>
        </>
    );
}
