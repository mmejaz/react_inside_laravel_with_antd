import { BookOutlined, CheckCircleOutlined, TeamOutlined, WalletOutlined } from "@ant-design/icons";
import { Tag } from "antd";
import PageHeader from "../../../components/PageHeader";
import StatCard from "../../../components/StatCard";
import FeeCard from "../components/FeeCard";
import ProgramShareCard from "../components/ProgramShareCard";
import RecentAdmissionsCard from "../components/RecentAdmissionsCard";
import { attendanceToday, monthlyFees, programs, teacherCount } from "../data";

const stats = [
    {
        title: "Students",
        value: programs.reduce((total, program) => total + program.students, 0),
        icon: <TeamOutlined />,
    },
    {
        title: "Teachers",
        value: teacherCount,
        icon: <BookOutlined />,
        tone: "bg-amber-500/10 text-amber-500",
    },
    {
        title: "Fee this month",
        value: monthlyFees.at(-1).received,
        prefix: "Rs",
        icon: <WalletOutlined />,
        tone: "bg-green-500/10 text-green-500",
    },
    {
        title: "Attendance today",
        value: attendanceToday,
        suffix: "%",
        icon: <CheckCircleOutlined />,
        tone: "bg-purple-500/10 text-purple-500",
    },
];

export default function DashboardPage() {
    return (
        <div className="grid gap-4">
            <PageHeader
                title="Dashboard"
                subtitle="Students, fees and admissions at a glance."
                titleExtra={<Tag color="warning">Sample data</Tag>}
            />
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {stats.map((stat) => (
                    <StatCard key={stat.title} {...stat} />
                ))}
            </div>
            <FeeCard />
            <div className="grid gap-4 xl:grid-cols-5">
                <RecentAdmissionsCard className="min-w-0 xl:col-span-3" />
                <ProgramShareCard className="min-w-0 xl:col-span-2" />
            </div>
        </div>
    );
}
