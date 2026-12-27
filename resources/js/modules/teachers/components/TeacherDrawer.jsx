import React from "react";
import { Form, Input, Select } from "antd";
import dayjs from "dayjs";
import DateField from "../../../components/DateField";
import PersonDrawer from "../../../components/PersonDrawer";
import { statusOptions } from "../../../components/personColumns";
import STATUSES from "../statuses";

const SECTION = { title: "Job", subtitle: "What the college keeps about this teacher" };

export default function TeacherDrawer({ record, ...drawer }) {
    return (
        <PersonDrawer
            {...drawer}
            resource="teachers"
            title="teacher"
            record={record}
            section={SECTION}
            initialValues={{ joining_date: record?.joining_date ?? dayjs().format("YYYY-MM-DD") }}
        >
            <Form.Item
                name="employee_no"
                label="Employee number"
                extra={!record && "Leave empty to get the next number of the branch."}
                rules={[{ required: Boolean(record), message: "Enter the employee number." }]}
            >
                <Input placeholder={record ? "" : "Automatic"} maxLength={30} />
            </Form.Item>
            <DateField
                name="joining_date"
                label="Joining date"
                maxDate={dayjs().add(1, "year")}
                rules={[{ required: true, message: "Choose the joining date." }]}
            />
            <Form.Item name="designation" label="Designation" rules={[{ required: true, message: "Enter the designation." }]}>
                <Input placeholder="Lecturer" maxLength={100} />
            </Form.Item>
            <Form.Item name="status" label="Status" rules={[{ required: true, message: "Choose the status." }]}>
                <Select options={statusOptions(STATUSES)} />
            </Form.Item>
            <Form.Item
                name="qualification"
                label="Qualification"
                rules={[{ required: true, message: "Enter the qualification." }]}
            >
                <Input placeholder="MSc Physics" />
            </Form.Item>
            <Form.Item name="specialization" label="Specialization">
                <Input placeholder="Physics" />
            </Form.Item>
        </PersonDrawer>
    );
}
