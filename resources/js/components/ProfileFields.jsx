import React from "react";
import { GithubOutlined, LinkedinOutlined } from "@ant-design/icons";
import { Form, Input, Select } from "antd";
import dayjs from "dayjs";
import { PHONE } from "../utils/fieldRules";
import { GENDERS } from "../utils/profileFields";
import DateField from "./DateField";

const fullLink = {
    pattern: /^https?:\/\//i,
    message: "Enter a full link that starts with http:// or https://.",
};

const Field = ({ name, ...props }) => <Form.Item name={["profile", name]} {...props} />;

function Section({ title, children }) {
    return (
        <section>
            <h3 className="mb-4 border-b border-divider pb-2 font-semibold">{title}</h3>
            <div className="grid gap-x-4 sm:grid-cols-2">{children}</div>
        </section>
    );
}

// The user's personal details, with the rules of ValidatesProfile in Laravel. A user
// can do without them, but not start and leave them half filled. `isRequired` asks
// for them always.
export default function ProfileFields({ isRequired = false }) {
    const required = (message) => (form) => ({
        required: isRequired || Object.values(form.getFieldValue("profile") ?? {}).some(Boolean),
        message,
    });

    return (
        <>
            <Section title="Personal details">
                <DateField
                    name={["profile", "date_of_birth"]}
                    label="Date of birth"
                    minDate={dayjs("1900-01-02")}
                    maxDate={dayjs().subtract(1, "day")}
                    rules={[required("Choose the date of birth.")]}
                />
                <Field
                    name="gender"
                    label="Gender"
                    normalize={(value) => value ?? null}
                    rules={[required("Choose the gender.")]}
                >
                    <Select
                        allowClear
                        placeholder="Choose"
                        options={Object.entries(GENDERS).map(([value, label]) => ({ value, label }))}
                    />
                </Field>
                <Field name="father_name" label="Father's name" rules={[required("Enter the father's name.")]}>
                    <Input />
                </Field>
                <Field
                    name="father_phone"
                    label="Father's contact"
                    rules={[
                        required("Enter the father's phone number."),
                        PHONE,
                    ]}
                >
                    <Input type="tel" placeholder="0300 1234567" />
                </Field>
                <Field name="phone" label="Own contact" rules={[PHONE]}>
                    <Input type="tel" placeholder="0300 1234567" />
                </Field>
            </Section>
            <Section title="Address">
                <Field name="country" label="Country" rules={[required("Enter the country.")]}>
                    <Input placeholder="Pakistan" />
                </Field>
                <Field name="state" label="State" rules={[required("Enter the state.")]}>
                    <Input placeholder="Punjab" />
                </Field>
                <Field name="city" label="City" rules={[required("Enter the city.")]}>
                    <Input placeholder="Lahore" />
                </Field>
                <Field name="postal_code" label="Postal code" rules={[required("Enter the postal code.")]}>
                    <Input placeholder="54000" />
                </Field>
                <Field name="address" label="Address" className="sm:col-span-2">
                    <Input.TextArea autoSize={{ minRows: 2 }} maxLength={500} />
                </Field>
            </Section>
            <Section title="Links">
                <Field name="linkedin" label="LinkedIn" rules={[fullLink]}>
                    <Input
                        prefix={<LinkedinOutlined className="text-muted" />}
                        placeholder="https://www.linkedin.com/in/..."
                    />
                </Field>
                <Field name="github" label="GitHub" rules={[fullLink]}>
                    <Input
                        prefix={<GithubOutlined className="text-muted" />}
                        placeholder="https://github.com/..."
                    />
                </Field>
            </Section>
        </>
    );
}
