<?php

return [

    // DEMO: names, programmes, fees and people are samples. The abbreviation SAGU is a placeholder.
    'demo' => (bool) env('DEMO_MODE', true),
    'name' => 'Sheikh Abubakar Gumi University',
    'institute' => 'Tudun Wada, Kaduna',
    'short_name' => 'Gumi University',
    'motto' => null, // to be supplied by the university,
    'address' => env('UNIVERSITY_ADDRESS', 'No. 1 Kankara Road, by Zango Road, Tudun Wada, Kaduna'),
    'email' => env('UNIVERSITY_EMAIL', 'info@gumiuniversity.example'),

    // Matric numbers look like SAGU/26/CSC/1001 (prefix / entry year / programme / running number).
    'matric_prefix' => env('MATRIC_PREFIX', 'SAGU'),

    // Public admissions site. Empty in tests, so /apply keeps working there.
    'apply_domain' => env('APPLY_DOMAIN'),
    'apply_url' => env('APPLY_URL'),

    // Every level a programme can use. Each programme picks its own under Setup > Programmes.
    'levels' => [100, 200, 300, 400, 500, 600, 700, 800, 900],

    'payment_gateway' => env('PAYMENT_GATEWAY', 'fake'),
    // Where regular (full-time) tuition is paid: "paystack", or "paypro" for PayPro once its checkout URL is set.
    'tuition_gateway' => env('TUITION_GATEWAY', 'paystack'),

    // Instalments allowed per level of study, as fractions of the session's school fees.
    'part_payment' => [
        'UG' => [0.5, 0.5],
        'PG' => [0.5, 0.5],
    ],

    // Hours a hostel bed is held for a student before it is released if unpaid.
    'hostel_hold_hours' => (int) env('HOSTEL_HOLD_HOURS', 48),

    'gateways' => [
        'remita' => [
            'merchant_id' => env('REMITA_MERCHANT_ID'),
            'service_type_id' => env('REMITA_SERVICE_TYPE_ID'),
            'api_key' => env('REMITA_API_KEY'),
        ],
        'paystack' => [
            'public_key' => env('PAYSTACK_PUBLIC_KEY'),
            'secret_key' => env('PAYSTACK_SECRET_KEY'),
        ],
        'paypro' => [
            'checkout_url' => env('PAYPRO_CHECKOUT_URL'),
        ],
    ],

    'results' => [
        'ca_max' => (int) env('RESULTS_CA_MAX', 30),
        'exam_max' => (int) env('RESULTS_EXAM_MAX', 70),
        'ca_breakdown' => ['Assignments' => 10, 'Practical' => 10, 'Test' => 10],
        // Sample five-point undergraduate rules. Senate sets the real ones.
        'probation_below' => 1.00,
        'classes' => [
            ['min' => 4.50, 'label' => 'First class'],
            ['min' => 3.50, 'label' => 'Second class upper'],
            ['min' => 2.40, 'label' => 'Second class lower'],
            ['min' => 1.50, 'label' => 'Third class'],
            ['min' => 0.00, 'label' => 'Below the graduation minimum'],
        ],
    ],

    // Staff roles. A staff member can hold several.
    'roles' => [
        'super_admin' => 'Super administrator',
        'admin' => 'System administrator',
        'ict' => 'ICT officer (portal updates)',
        'registry' => 'Registry / student records',
        'admissions' => 'Admissions officer',
        'bursary' => 'Bursary',
        'hr' => 'Human resources',
        'dean' => 'Dean of faculty',
        'hod' => 'Head of department',
        'exams_officer' => 'Head of Examinations',
        'student_affairs' => 'Student support and counselling',
        'lecturer' => 'Lecturer',
    ],

    // Shown on the Roles and duties page so the super admin knows what each duty unlocks.
    'role_descriptions' => [
        'super_admin' => 'Everything, plus assigning duties and roles to other staff. Keep this to one or two people.',
        'admin' => 'All portal settings and records: faculties, programmes, courses, sessions, notices. Cannot change who is an administrator.',
        'ict' => 'Day-to-day portal work: correct student and applicant records, change matric numbers, reset passwords, post notices. No admission or result decisions.',
        'registry' => 'Student records: change status, level and programme; reset student passwords; document checks for applicants.',
        'admissions' => 'Screen applications: verify documents and make admission decisions.',
        'bursary' => 'Set fee rules and see all payments.',
        'hr' => 'Create staff accounts, edit staff records and approve leave.',
        'dean' => 'Second approval of result sheets.',
        'hod' => 'Curriculum, lecturer allocation, first approval of result sheets and leave for the programme.',
        'exams_officer' => 'Publish approved results, broadsheets, transcripts, exam timetable and result verification requests.',
        'student_affairs' => 'Student support and counselling; disciplinary records.',
        'lecturer' => 'Enter and submit CA and exam scores for allocated courses.',
    ],

    /*
    | Staff portal access. Every function is a permission that the super administrator can give to anyone
    | (Staff portal > Roles and access). Roles above are ready-made bundles of these permissions; a member's
    | access is their roles' permissions plus any granted individually. Grouped as shown on the access page.
    */
    'permissions' => [
        'Admissions screening' => [
            'admissions.view' => ['See every application in full', 'All applications with every document and result, without deciding anything.'],
            'screen.olevel' => ["Verify O'level", "Check O'level results and the O'level (or equivalent) upload."],
            'screen.qualifications' => ['Verify A-level', 'Check A-level, diploma, degree certificate, transcript and PGD uploads.'],
            'screen.other' => ['Verify other uploads and requirements', 'Check the passport photo, personal details and any other supporting documents.'],
            'admissions.decide' => ['Give admission', "Offer or refuse admission once the O'level, A-level / degree and other-upload checks are approved."],
            'admissions.edit_record' => ['Correct applicant records', 'Fix names and contact details, reset applicant passwords and re-open submitted forms.'],
            'admissions.release_photo' => ['Release a locked passport photo', 'Remove an uploaded photo so the applicant can upload a new one.'],
            'forms.configure' => ['Application form sections', 'Choose, for each level, whether the form asks for referees, A-level results and a thesis / research proposal.'],
            'forms.manage' => ['Open and close every application form', 'Open or close any form and the programmes on it (institute directors manage their own form already).'],
        ],
        'Student records' => [
            'students.view' => ['See student records', 'Search and open student records.'],
            'students.edit' => ['Edit student records', 'Change status, level, programme and matric number; reset student passwords.'],
            'students.create' => ['Add and upload students', 'Add one student or upload a CSV of students.'],
            'students.delete' => ['Delete students', 'Remove a student record entirely.'],
            'students.access' => ['Portal access overrides', 'Open registration or fees for one student and reset course registration.'],
            'deferments.manage' => ['Deferments', 'Record and decide deferment requests.'],
            'discipline.manage' => ['Discipline', 'Record and lift disciplinary actions.'],
        ],
        'Academic' => [
            'curriculum.manage' => ['Curriculum', 'Add, remove and copy courses on a programme curriculum.'],
            'allocations.manage' => ['Lecturer allocation', 'Assign lecturers to courses.'],
            'reports.students' => ['Student list reports', 'Student lists and full student data exports.'],
            'reports.statistics' => ['Statistics reports', 'Student and registration statistics.'],
            'reports.registration' => ['Course registration reports', 'Registrations by course and by credit units.'],
            'reports.examslogic' => ['CBT export', 'The ExamsLOGIC / CBT candidate list.'],
            'exam_cards.print' => ['Print exam cards in bulk', 'Print examination cards for a programme and level.'],
        ],
        'Bursary' => [
            'fees.manage' => ['Fee rules', 'Set fee items and amounts, copy them between sessions, raise invoices.'],
            'payments.manage' => ['All payments', 'See and record every payment, waiver and cancellation (unit bursary officers see their own unit already).'],
            'reports.payments' => ['Payment reports', 'Payment lists and summaries.'],
        ],
        'People' => [
            'staff.manage' => ['Staff directory', 'Create staff accounts and edit staff records.'],
            'leave.approve' => ['Approve leave (own programme)', "Approve leave for staff in the member's own department."],
            'leave.approve_all' => ['Approve leave (everyone)', 'Approve leave for any staff member.'],
        ],
        'Portal content' => [
            'announcements.manage' => ['Announcements', 'Post and remove notices.'],
            'content.manage' => ['Pages and calendar', 'Edit exam rules, user guide and other pages, and the academic calendar.'],
            'hostels.manage' => ['Hostels', 'Hostels, rooms and bed allocation.'],
        ],
        'Public website' => [
            'website.programmes' => ['Programme pages', "Each programme's public summary, cut-off, entry requirements and topics, and whether it shows on the public site."],
            'website.settings' => ['Website settings', 'Phone numbers, emails, address, office hours and map link shown on the public pages.'],
            'website.faqs' => ['Common questions', 'Add, edit, order and publish the questions on the Contact page.'],
            'website.enquiries' => ['Enquiries inbox', 'Read questions sent from the Contact page and mark them answered or closed.'],
        ],
        'Administration' => [
            'setup.manage' => ['Academic setup', 'Faculties, departments, programmes, courses, sessions and portal windows.'],
            'units.manage' => ['Units and directorates', 'Create units and post directors, ICT and bursary officers to them.'],
            'access.manage' => ['Roles and access', 'Give or remove any role or permission. Keep this to one or two people.'],
        ],
    ],

    // Only a super administrator holds these; a System administrator gets every other permission.
    'super_admin_permissions' => ['units.manage', 'access.manage'],

    // What each role gives. super_admin and admin hold every permission (see above).
    'role_permissions' => [
        'ict' => ['website.programmes', 'website.settings', 'website.faqs', 'website.enquiries', 'admissions.view', 'admissions.edit_record', 'admissions.release_photo', 'students.view', 'students.edit', 'students.create', 'students.delete',
            'students.access', 'deferments.manage', 'reports.students', 'reports.statistics', 'reports.registration', 'reports.examslogic', 'reports.payments',
            'exam_cards.print', 'announcements.manage', 'content.manage'],
        'registry' => ['admissions.view', 'screen.olevel', 'screen.qualifications', 'screen.other', 'students.view', 'students.edit', 'students.create',
            'students.delete', 'students.access', 'deferments.manage', 'discipline.manage', 'reports.students', 'reports.statistics', 'reports.registration',
            'reports.examslogic', 'exam_cards.print'],
        'admissions' => ['website.programmes', 'website.faqs', 'website.enquiries', 'admissions.view', 'screen.olevel', 'screen.qualifications', 'screen.other', 'admissions.decide', 'admissions.edit_record', 'admissions.release_photo'],
        'bursary' => ['fees.manage', 'payments.manage', 'reports.payments'],
        'hr' => ['staff.manage', 'leave.approve_all'],
        'dean' => ['students.view', 'reports.statistics', 'reports.registration'],
        'hod' => ['students.view', 'curriculum.manage', 'allocations.manage', 'leave.approve', 'reports.statistics', 'reports.registration'],
        'exams_officer' => ['students.view', 'reports.registration', 'reports.examslogic', 'exam_cards.print'],
        'student_affairs' => ['discipline.manage', 'hostels.manage'],
        'lecturer' => [],
    ],

    /*
    | Applicant screening. Each check has its own permission, so verification can be split between officers.
    | A check opens once every check in "after" is approved; checks with nothing in "after" run side by side.
    | "documents" lists the uploads the check covers; "olevels" shows the O'level results with it.
    */
    'screening_stages' => [
        'olevel' => ['label' => "O'level verification", 'permission' => 'screen.olevel', 'after' => [], 'documents' => ['olevel'], 'olevels' => true],
        'qualifications' => ['label' => 'A-level verification', 'permission' => 'screen.qualifications', 'after' => [], 'documents' => ['degree', 'transcript', 'pgd_certificate', 'diploma'], 'alevels' => true],
        'other' => ['label' => 'Other uploads and requirements', 'permission' => 'screen.other', 'after' => [], 'documents' => ['proposal', 'other_1', 'other_2', 'other_3', 'jamb_result', 'lga_certificate'], 'photo' => true, 'referees' => true],
        'admissions' => ['label' => 'Admission decision', 'permission' => 'admissions.decide', 'after' => ['olevel', 'qualifications', 'other']],
    ],

];
