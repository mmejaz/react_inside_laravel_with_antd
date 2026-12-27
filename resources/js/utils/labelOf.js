// "maintenance_message" is shown as "Maintenance message".
export default function labelOf(field) {
    return field.charAt(0).toUpperCase() + field.slice(1).replaceAll("_", " ");
}
