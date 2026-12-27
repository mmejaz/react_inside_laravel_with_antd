import { FileSearchOutlined } from "@ant-design/icons";
import { Card, Result } from "antd";

export default function NotFoundPage() {
    return (
        <Card>
            <Result
                icon={<FileSearchOutlined />}
                title="Page not found"
                subTitle="Check the address, or pick a page from the menu."
            />
        </Card>
    );
}
