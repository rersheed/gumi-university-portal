import {
    BookOpenCheck, CalendarClock, CalendarDays, ChartColumn, ClipboardList, DatabaseZap, FileBadge, FileCheck2, FilePen,
    Eye, FileSearch, Globe, Inbox, FileText, Gavel, GraduationCap, History, Home, IdCard, KeyRound, Landmark, Layers, LayoutGrid, LifeBuoy, Megaphone, Building2,
    MessageSquareText, NotebookPen, PauseCircle, Printer, ReceiptText, ScrollText, Settings2, Sheet, ShieldAlert, UserCog, UserRound,
    Users, Wallet,
} from 'lucide-react';

export const can = (roles = [], ...needed) => roles.includes('super_admin') || roles.includes('admin') || needed.some((r) => roles.includes(r));
export const isSuper = (roles = []) => roles.includes('super_admin');

export const portals = {
    apply: {
        name: 'Admissions',
        tagline: 'Apply, track screening and accept your offer',
        logout: '/apply/logout',
        tabs: ['/apply', '/apply/details', '/apply/olevels', '/apply/documents'],
        nav: (roles, duties, perms, sections = {}) => [
            { label: 'Overview', href: '/apply', icon: Home, exact: true },
            { label: 'Personal details', short: 'Details', href: '/apply/details', icon: UserRound },
            { label: "O'level results", short: "O'level", href: '/apply/olevels', icon: ClipboardList },
            sections.alevels && sections.alevels !== 'off' && { label: 'A-level results', href: '/apply/alevels', icon: ClipboardList },
            sections.referees && sections.referees !== 'off' && { label: 'Referees', href: '/apply/referees', icon: Users },
            { label: 'Photo and documents', short: 'Documents', href: '/apply/documents', icon: FileText },
            { label: 'Preview and submit', short: 'Preview', href: '/apply/preview', icon: Eye },
        ],
    },
    student: {
        name: 'Student portal',
        tagline: 'Registration and results',
        logout: '/student/logout',
        tabs: ['/student', '/student/fees', '/student/courses', '/student/results'],
        nav: () => [
            { label: 'Dashboard', short: 'Home', href: '/student', icon: Home, exact: true },
            { label: 'Profile', href: '/student/profile', icon: UserRound },
            { label: 'Print forms', href: '/student/forms/sif', icon: Printer, match: '/student/forms' },
            { heading: 'Registration' },
            { label: 'School fees', short: 'Fees', href: '/student/fees', icon: Wallet },
            { label: 'Register courses', short: 'Courses', href: '/student/courses', icon: BookOpenCheck, exact: true },
            { label: 'Previous registrations', href: '/student/courses/history', icon: History },
            { label: 'Deferment', href: '/student/deferment', icon: PauseCircle },
            { heading: 'Examinations' },
            { label: 'Exam timetable', href: '/student/exams/timetable', icon: CalendarClock },
            { label: 'Results', href: '/student/results', icon: GraduationCap },
            { label: 'Result verification', href: '/student/exams/verification', icon: FileSearch },
            { label: 'Course evaluation', href: '/student/exams/evaluation', icon: MessageSquareText },
            { label: 'Exam rules', href: '/student/info/exam-rules', icon: ScrollText },
            { label: 'Misconduct penalties', href: '/student/info/misconduct-penalties', icon: ShieldAlert },
            { heading: 'Student support' },
            { label: 'Academic calendar', href: '/student/info/calendar', icon: CalendarDays },
            { label: 'User guide', href: '/student/info/user-guide', icon: LifeBuoy },
        ],
    },
    staff: {
        name: 'Staff portal',
        tagline: 'Self-service and administration',
        logout: '/staff/logout',
        tabs: ['/staff', '/staff/students', '/staff/payments', '/staff/admissions', '/staff/profile'],
        // Each item shows when the member holds one of its permissions (see Roles and access).
        nav: (roles, duties = {}, perms = []) => {
            const has = (...keys) => keys.some((k) => perms.includes(k));
            return [
                { label: 'Dashboard', short: 'Home', href: '/staff', icon: Home, exact: true },
                { label: 'My profile', href: '/staff/profile', icon: UserRound },
                { label: 'Leave', href: '/staff/leave', icon: CalendarDays, exact: true },
                { heading: 'Admissions' },
                (duties.forms || has('forms.manage')) && { label: 'Application forms', short: 'Forms', href: '/staff/forms', icon: ClipboardList },
                has('forms.configure') && { label: 'Application form setup', href: '/staff/form-sections', icon: Settings2 },
                has('admissions.view', 'screen.olevel', 'screen.qualifications', 'screen.other', 'admissions.decide', 'admissions.edit_record', 'admissions.release_photo')
                    && { label: 'Admissions screening', short: 'Admissions', href: '/staff/admissions', icon: FileCheck2 },
                { heading: 'Academic records' },
                has('students.view') && { label: 'Students', href: '/staff/students', icon: Users },
                has('deferments.manage') && { label: 'Deferments', href: '/staff/deferments', icon: PauseCircle },
                has('discipline.manage') && { label: 'Discipline', href: '/staff/discipline', icon: Gavel },
                has('curriculum.manage') && { label: 'Curriculum', href: '/staff/curriculum', icon: Layers },
                has('allocations.manage') && { label: 'Lecturer allocation', href: '/staff/allocations', icon: NotebookPen },
                has('reports.students', 'reports.statistics', 'reports.registration', 'reports.examslogic', 'reports.payments', 'exam_cards.print')
                    && { label: 'Reports', href: '/staff/reports', icon: ChartColumn },
                { heading: 'Bursary' },
                has('fees.manage') && { label: 'Fee rules', href: '/staff/fees', icon: Landmark },
                (has('payments.manage') || duties.payments) && { label: 'Payments', href: '/staff/payments', icon: ReceiptText },
                { heading: 'People' },
                has('staff.manage') && { label: 'Staff directory', href: '/staff/directory', icon: IdCard },
                has('leave.approve', 'leave.approve_all') && { label: 'Leave approvals', href: '/staff/leave/approvals', icon: CalendarDays },
                { heading: 'Portal content' },
                has('announcements.manage') && { label: 'Announcements', href: '/staff/announcements', icon: Megaphone },
                has('content.manage') && { label: 'Pages and rules', href: '/staff/content/pages', icon: FilePen },
                has('content.manage') && { label: 'Academic calendar', href: '/staff/content/calendar', icon: CalendarClock },
                { heading: 'Public website' },
                has('website.programmes') && { label: 'Programme pages', href: '/staff/website/programmes', icon: Globe },
                has('website.enquiries') && { label: 'Enquiries', href: '/staff/website/enquiries', icon: Inbox },
                has('website.faqs') && { label: 'Common questions', href: '/staff/website/faqs', icon: MessageSquareText },
                has('website.settings') && { label: 'Website settings', href: '/staff/website/settings', icon: Settings2 },
                { heading: 'Administration' },
                has('setup.manage') && { label: 'Faculties', href: '/staff/setup/faculties', icon: Settings2 },
                has('setup.manage') && { label: 'Departments', href: '/staff/setup/departments', icon: Settings2 },
                has('setup.manage') && { label: 'Programmes', href: '/staff/setup/programmes', icon: Settings2 },
                has('setup.manage') && { label: 'Courses', href: '/staff/setup/courses', icon: Settings2 },
                has('setup.manage') && { label: 'Sessions and portal windows', href: '/staff/setup/sessions', icon: Settings2 },
                has('units.manage') && { label: 'Units and directorates', short: 'Units', href: '/staff/units', icon: Building2 },
                has('access.manage') && { label: 'Roles and access', href: '/staff/roles', icon: KeyRound },
            ];
        },
        switchTo: { label: 'Open Exams portal', href: '/exams', icon: Sheet },
    },
    exams: {
        name: 'Examinations',
        tagline: 'Scores, approvals and results',
        logout: '/staff/logout',
        tabs: ['/exams', '/exams/approvals', '/exams/timetable', '/exams/broadsheet'],
        nav: (roles) => [
            { label: 'My courses', short: 'Courses', href: '/exams', icon: LayoutGrid, exact: true },
            can(roles, 'hod', 'dean', 'exams_officer') && { label: 'Approvals', href: '/exams/approvals', icon: FileBadge },
            can(roles, 'hod', 'dean', 'exams_officer') && { label: 'Broadsheet', href: '/exams/broadsheet', icon: Sheet },
            can(roles, 'hod', 'dean', 'exams_officer') && { label: 'Transcripts', href: '/exams/transcripts', icon: ScrollText },
            can(roles, 'exams_officer') && { label: 'Exam timetable', short: 'Timetable', href: '/exams/timetable', icon: CalendarClock },
            can(roles, 'exams_officer') && { label: 'Result verification', href: '/exams/verifications', icon: FileSearch },
            can(roles, 'hod', 'dean', 'exams_officer') && { label: 'Course evaluations', href: '/exams/evaluations', icon: MessageSquareText },
            { label: 'Grading scale', href: '/exams/grading', icon: UserCog },
        ],
        switchTo: { label: 'Back to Staff portal', href: '/staff', icon: Home },
    },
};

/** Drops headings that have no visible items under them. */
export function visibleNav(items) {
    const list = items.filter(Boolean);
    return list.filter((item, i) => {
        if (!item.heading) return true;
        const next = list[i + 1];
        return next && !next.heading;
    });
}
