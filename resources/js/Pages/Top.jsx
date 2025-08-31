import { Head } from '@inertiajs/react'
import { SideMenu } from '@/Components/SideMenu'
import LogoutButton from "@/Components/LogoutButton"
import { useState } from 'react';
import ContributionCalendar from "@/Components/ContributionCalendar";
import { subDays, format } from "date-fns";

export default function Top({ threads = [], activity = {} }) {
    const [sidebarWidth, setSidebarWidth] = useState(256);

    const handleResizeStart = (e) => {
        e.preventDefault();
        const initialX = e.clientX;
        const initialWidth = sidebarWidth;

        const handleResize = (e) => {
            const widthDelta = e.clientX - initialX;
            const newWidth = initialWidth + widthDelta;
            if (newWidth >= 200 && newWidth <= 500) {
                setSidebarWidth(newWidth);
            }
        };

        const handleResizeEnd = () => {
            document.removeEventListener('mousemove', handleResize);
            document.removeEventListener('mouseup', handleResizeEnd);
        };

        document.addEventListener('mousemove', handleResize);
        document.addEventListener('mouseup', handleResizeEnd);
    };

    // Generate array for the last 182 days (6 months)
    const totalDays = 182;
    const currentDate = new Date();
    const currentDayOfWeek = currentDate.getDay(); // 0=Sunday, ..., 6=Saturday
    const totalWeeks = Math.ceil((totalDays + currentDayOfWeek + 1) / 7);
    let dateArray = Array.from({ length: totalDays }, (_, i) => subDays(currentDate, totalDays - 1 - i));
    // Add nulls at the beginning to align with week start
    dateArray = [ ...Array(currentDayOfWeek + 1).fill(null), ...dateArray ];
    // Add nulls at the end if needed to make length = weeks * 7
    if (dateArray.length < totalWeeks * 7) {
        dateArray = [ ...dateArray, ...Array(totalWeeks * 7 - dateArray.length).fill(null) ];
    }
    const activityData = dateArray.map(date => {
        if (!date) return null;
        const dateKey = format(date, "yyyy-MM-dd");
        return activity[dateKey] || 0;
    });

    const getColor = (count) => {
        if (count >= 10) return "bg-github-4";
        if (count >= 6) return "bg-github-3";
        if (count >= 3) return "bg-github-2";
        if (count >= 1) return "bg-github-1";
        return "bg-github-0";
    };

    return (
        <>
            <Head title="Top" />
            <SideMenu sidebarWidth={sidebarWidth} handleMouseDown={handleResizeStart} threads={threads} currentThreadId={null} />
            <main style={{ marginLeft: `${sidebarWidth}px` }} className="flex-grow bg-[#424242] p-8 text-white min-h-screen">
                <div className="flex justify-end mb-8">
                    <LogoutButton />
                </div>
                <div className="text-center">
                    <h1 className="text-2xl font-bold mb-6">英会話学習記録</h1>
                    <div className="mb-6 text-lg text-green-200 font-semibold">
                        英会話をするとカレンダーに草（色）が生えるよ！<br />
                        たくさん会話して、カレンダーを緑でいっぱいにしよう！<br />
                        <span className="text-yellow-300 font-bold">頑張れば花も咲くよ🌻</span>
                    </div>
                </div>
                <ContributionCalendar daysData={activityData} dates={dateArray} />
            </main>
        </>
    )
}
