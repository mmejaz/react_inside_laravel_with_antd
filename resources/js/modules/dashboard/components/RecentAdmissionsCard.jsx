import { CheckCircleOutlined, ClockCircleOutlined, CloseCircleOutlined } from "@ant-design/icons";
import { Card, Table, Tag } from "antd";
import formatDate from "../../../utils/formatDate";
import { recentAdmissions } from "../data";

const STATUS = {
    Confirmed: { color: "success", icon: <CheckCircleOutlined /> },
    Pending: { color: "warning", icon: <ClockCircleOutlined /> },
    Rejected: { color: "error", icon: <CloseCircleOutlined /> },
};

const columns = [
    { title: "No.", dataIndex: "id", responsive: ["md"] },
    { title: "Student", dataIndex: "student" },
    { title: "Program", dataIndex: "program" },
    { title: "Date", dataIndex: "date", render: formatDate, responsive: ["md"] },
    {
        title: "Status",
        dataIndex: "status",
        render: (status) => <Tag {...STATUS[status]}>{status}</Tag>,
    },
];

export default function RecentAdmissionsCard({ className }) {
    return (
        <Card title="Recent admissions" className={className} classNames={{ body: "p-0" }}>
            <Table
                rowKey="id"
                columns={columns}
                dataSource={recentAdmissions}
                pagination={false}
                scroll={{ x: "max-content" }}
            />
        </Card>
    );
}
