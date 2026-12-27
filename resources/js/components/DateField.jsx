import React from "react";
import { DatePicker, Form } from "antd";
import dayjs from "dayjs";

// A form field with a date. Its value is Laravel's "2000-05-17", not the
// picker's date object. `minDate` and `maxDate` are dayjs dates.
export default function DateField({ minDate, maxDate, ...item }) {
    return (
        <Form.Item
            getValueProps={(value) => ({ value: value ? dayjs(value) : null })}
            normalize={(date) => date?.format("YYYY-MM-DD") ?? null}
            {...item}
        >
            <DatePicker className="w-full" format="DD MMM YYYY" minDate={minDate} maxDate={maxDate} />
        </Form.Item>
    );
}
