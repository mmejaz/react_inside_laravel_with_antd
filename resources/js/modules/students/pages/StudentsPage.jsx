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
import StudentDrawer from "../components/StudentDrawer";
import STATUSES from "../statuses";

const columnsWith = (branchFilter) => [
    personColumn("Student", "Search by name, admission number or full email"),
    { title: "Admission no.", dataIndex: "admission_no" },
    branchColumn(branchFilter),
    statusColumn(STATUSES),
    { title: "Admitted", dataIndex: "admission_date", copyText: formatDate, render: formatDate },
];

// Only on the view screen.
const moreFields = [
    { title: "Previous school", dataIndex: "previous_school" },
    { title: "Guardian", dataIndex: "guardian_name" },
    { title: "Relation", dataIndex: "guardian_relation" },
    { title: "Guardian's contact", dataIndex: "guardian_phone" },
];

const summary = ({ email }) => ({ subtitle: email });

export default function StudentsPage() {
    const can = useCan();
    const { open } = useDrawerUrl();
    const columns = columnsWith(useBranchFilter());
    const table = useTable("students", columns);

    return (
        <div className="flex flex-col gap-4">
            <PageHeader
                title="Students"
                titleExtra={<TableTools table={table} />}
                subtitle="The students of your branches, with their admission and guardian."
                extra={
                    can("students.add") && (
                        <Button type="primary" icon={<PlusOutlined />} onClick={() => open("create")}>
                            Add student
                        </Button>
                    )
                }
            />
            <ResourceTable resource="students" table={table} />
            <RecordDrawers
                resource="students"
                title="student"
                Form={StudentDrawer}
                fields={[...columns, ...moreFields]}
                summary={summary}
                more={profileOf}
            />
        </div>
    );
}
