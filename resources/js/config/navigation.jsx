import {
    ApartmentOutlined,
    AppstoreOutlined,
    BankOutlined,
    DashboardOutlined,
    FileOutlined,
    HistoryOutlined,
    KeyOutlined,
    ReadOutlined,
    SafetyCertificateOutlined,
    SolutionOutlined,
    UserOutlined,
} from "@ant-design/icons";
import { modules } from "./modules";

// The icons a module.json can name for its menu entry.
const ICONS = {
    ApartmentOutlined,
    AppstoreOutlined,
    BankOutlined,
    DashboardOutlined,
    HistoryOutlined,
    KeyOutlined,
    ReadOutlined,
    SafetyCertificateOutlined,
    SolutionOutlined,
    UserOutlined,
};

// Every page in the menu, in order. Each key is the page's path.
export const menuPages = modules.map(({ key, path, label, menu, viewPermission }) => {
    const Icon = ICONS[menu.icon] ?? FileOutlined;
    return {
        key: path,
        module: key,
        label,
        icon: <Icon />,
        group: menu.group,
        permission: viewPermission,
    };
});

