import React from "react";
import { Form, Input, Select } from "antd";
import dayjs from "dayjs";
import DateField from "../../../components/DateField";
import PersonDrawer from "../../../components/PersonDrawer";
import { statusOptions } from "../../../components/personColumns";
import { PHONE } from "../../../utils/fieldRules";
import STATUSES from "../statuses";

const SECTION = { title: "Admission", subtitle: "What the college keeps about this student" };

export default function StudentDrawer({ record, ...drawer }) {
    return (
        <PersonDrawer
            {...drawer}
            resource="students"
            title="student"
            record={record}
            section={SECTION}
            initialValues={{ admission_date: record?.admission_date ?? dayjs().format("YYYY-MM-DD") }}
        >
            <Form.Item
                name="admission_no"
                label="Admission number"
                extra={!record && "Leave empty to get the next number of the branch."}
                rules={[{ required: Boolean(record), message: "Enter the admission number." }]}
            >
                <Input placeholder={record ? "" : "Automatic"} maxLength={30} />
            </Form.Item>
            <DateField
                name="admission_date"
                label="Admission date"
                maxDate={dayjs().add(1, "year")}
                rules={[{ required: true, message: "Choose the admission date." }]}
            />
            <Form.Item name="status" label="Status" rules={[{ required: true, message: "Choose the status." }]}>
                <Select options={statusOptions(STATUSES)} />
            </Form.Item>
            <Form.Item name="previous_school" label="Previous school">
                <Input />
            </Form.Item>
            <p className="mb-4 border-t border-divider pt-4 text-muted sm:col-span-2">
                Fill in a guardian only if it is not the father.
            </p>
            <Form.Item name="guardian_name" label="Guardian's name">
                <Input />
            </Form.Item>
            <Form.Item name="guardian_relation" label="Relation">
                <Input placeholder="Uncle, grandfather, ..." maxLength={50} />
            </Form.Item>
            <Form.Item name="guardian_phone" label="Guardian's contact" rules={[PHONE]}>
                <Input type="tel" placeholder="0300 1234567" />
            </Form.Item>
        </PersonDrawer>
    );
}
