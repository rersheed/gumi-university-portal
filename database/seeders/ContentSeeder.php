<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Starting text for the pages ICT edits under Staff portal > Content, with sample
 * examination regulations. Safe for production; never overwrites edits.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            'exam-rules' => <<<'TXT'
1. Register for the semester examination on the portal at least four weeks before it starts.
2. Print your examination card (with its verification code) at least two weeks before the examination. You will not be admitted without it.
3. To sit an examination you must be registered for the course, have paid your fees, and have completed the required assessments.
4. Check that your assignments, practicals and tests have been marked. They make up your 30% continuous assessment. Tell your Head of Department if any is missing.
5. Be at the examination centre at least one hour before the paper starts. You will not be admitted more than 30 minutes late, and late arrivals get no extra time.
6. You may not leave the hall within the first 45 minutes. Anyone who leaves is not readmitted unless escorted throughout.
7. Phones, smart watches, calculators and other electronic devices are not allowed unless the paper permits a specific item.
8. Write only your matriculation number and name on the question paper. Do all rough work in the answer booklet and cross it out neatly.
9. Hand in every script to the invigilator before you leave the hall.
10. Missing an examination without an approved deferment earns an F for that course. Absence through ill health needs a medical certificate from a government-approved hospital.
TXT,
            'misconduct-penalties' => <<<'TXT'
Examination misconduct is decided by the University and approved by Senate. The usual outcomes are:

• Bringing unauthorised material or a mobile phone into the hall, whether used or not: cancellation of the paper and rustication.
• Copying, or allowing another candidate to copy: cancellation of the paper for both and rustication.
• Exchanging scripts, question papers or answers: rustication for one session.
• Impersonation, or arranging for someone to sit for you: expulsion for both.
• Collusion with staff, leakage of questions or altering results: expulsion, and the matter is reported to the police.
• Assaulting, threatening or insulting an invigilator: expulsion.
• Failing to write your name, registration number and signature on the attendance register: cancellation of the paper.
• Unwarranted behaviour in the hall that does not affect the examination, or an attempt to help a course mate intercepted in time: written warning.

Students under investigation may sit other papers but their results are withheld until the case is decided.
TXT,
            'user-guide' => <<<'TXT'
Getting started
• After accepting your admission, sign in with your application number (or email) and the password you used to apply.
• Pay your school fees. Your matric number is issued as soon as the payment is confirmed; use it to sign in from then on.
• Complete your profile: contacts, next of kin, sponsor, schools attended, photo and signature.

Each semester
1. School fees: open School fees, check the breakdown and pay. Fees may be paid per semester.
2. Course registration: core courses and carry-overs are ticked for you. Add your electives and save.
3. Attend lectures and practicals and submit your assignments on time.
4. Before exams: print your examination card and timetable.
5. After exams: check Results. If you think a score is wrong, use Result verification within two weeks of publication.

Help
Email the ICT unit with your matric or application number and a screenshot of any error.
TXT,
            'matriculation-oath' => <<<'TXT'
I, the undersigned, having been admitted as a student of Sheikh Abubakar Gumi University, do solemnly declare that:

I will obey the laws, statutes, regulations and rules of the University, and respect their authorities;
I will conduct myself with honesty and integrity in my studies, my assessments and my examinations, and will not take part in any form of examination malpractice or plagiarism;
I will not share my portal login with anyone, nor submit work that is not my own;
I will not belong to any secret cult or unlawful society, and will not take part in any activity that disturbs the peace of the University;
I will respect the rights of other students, staff and members of the University community, online and in person;
I will pursue knowledge diligently, for my own development and for the development and unity of our nation.

I understand that any breach of this oath may lead to disciplinary action, including expulsion.
TXT,
            'admission-requirements' => <<<'TXT'
Five O'level credits (WAEC, NECO, NABTEB or GCE) in not more than two sittings, including English Language and Mathematics.
The qualifications each programme asks for (JAMB result, A-level or diploma), shown on the programme's page.
A completed application form with the application fee paid online.
Passing the University's screening of your results and documents.
TXT,
            'screening-checklist' => <<<'TXT'
Your printed application form and acknowledgement slip (both have a QR code).
Original O'level result(s).
JAMB result slip.
Certificate of LGA identification.
Two recent passport photographs.
TXT,
            'hostel-rules' => <<<'TXT'
Hostel rules will be added when accommodation is confirmed.
TXT,
        ];

        foreach ($pages as $slug => $body) {
            Page::firstOrCreate(['slug' => $slug], ['title' => Page::SLUGS[$slug], 'body' => $body]);
        }
    }
}
