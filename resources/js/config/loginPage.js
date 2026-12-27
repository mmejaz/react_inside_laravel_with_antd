import { FaBuildingColumns, FaUserGroup, FaUserShield } from "react-icons/fa6";
import { LuLandmark, LuShieldCheck } from "react-icons/lu";

// What the login pages show for this portal. The layout itself is the same in
// both projects: modules/auth/components/AuthLayout.jsx.
export default {
    portal: "Admin App",
    Mark: FaBuildingColumns,
    // Import the photo and name it here. Until then there is a plain colour.
    photo: null,
    // Whether the photo is dark, for the colour of the text on it.
    isDark: true,
    // The second word of each line is bold, the first of them in the theme colour.
    heading: [
        ["One", "College"],
        ["Every", "Campus"],
    ],
    text: "Manage students, teachers and branches from one place.",
    features: [
        { Icon: FaUserGroup, label: "People" },
        { Icon: FaBuildingColumns, label: "Branches" },
        { Icon: FaUserShield, label: "Roles & Access" },
    ],
    outlines: [LuLandmark, LuShieldCheck],
};
