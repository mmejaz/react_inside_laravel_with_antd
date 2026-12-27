import React from "react";
import { PlusOutlined } from "@ant-design/icons";
import { Button } from "antd";
import PageHeader from "../../../components/PageHeader";
import RecordDrawers from "../../../components/RecordDrawers";
import ResourceTable from "../../../components/ResourceTable";
import TableTools from "../../../components/TableTools";
import { branchColumn, personColumn, profileOf, statusColumn } from "../../../components/personColumns";
import useBranchFilter from "../../../hooks/useBranchFilter";
import useCan from "../../../hooks/useCan";
import useDrawerUrl from "../../../hooks/useDrawerUrl";
import useTable from "../../../hooks/useTable";
import formatDate from "../../../utils/formatDate";
import TeacherDrawer from "../components/TeacherDrawer";
import STATUSES from "../statuses";

const columnsWith = (branchFilter) => [
    personColumn("Teacher", "Search by name, employee number or full email"),
    { title: "Employee no.", dataIndex: "employee_no" },
    { title: "Designation", dataIndex: "designation" },
    branchColumn(branchFilter),
    statusColumn(STATUSES),
    { title: "Joined", dataIndex: "joining_date", copyText: formatDate, render: formatDate },
];

// Only on the view screen.
const moreFields = [
    { title: "Qualification", dataIndex: "qualification" },
    { title: "Specialization", dataIndex: "specialization" },
];

const summary = ({ email }) => ({ subtitle: email });

export default function TeachersPage() {
    const can = useCan();
    const { open } = useDrawerUrl();
    const columns = columnsWith(useBranchFilter());
    const table = useTable("teachers", columns);

    return (
        <div className="flex flex-col gap-4">
            <PageHeader
                title="Teachers"
                titleExtra={<TableTools table={table} />}
                subtitle="The teachers of your branches, with their job and qualification."
                extra={
                    can("teachers.add") && (
                        <Button type="primary" icon={<PlusOutlined />} onClick={() => open("create")}>
                            Add teacher
                        </Button>
                    )
                }
            />
            <ResourceTable resource="teachers" table={table} />
            <RecordDrawers
                resource="teachers"
                title="teacher"
                Form={TeacherDrawer}
                fields={[...columns, ...moreFields]}
                summary={summary}
                more={profileOf}
            />
        </div>
    );
}
