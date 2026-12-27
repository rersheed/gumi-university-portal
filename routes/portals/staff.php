<?php

use App\Http\Controllers\Staff;
use Illuminate\Support\Facades\Route;

Route::prefix('staff')->name('staff.')->group(function () {
    Route::middleware('guest:staff')->group(function () {
        Route::get('login', [Staff\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Staff\AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::get('forgot-password', [\App\Http\Controllers\PortalPasswordResetController::class, 'request'])->defaults('portal', 'staff')->name('password.request');
        Route::post('forgot-password', [\App\Http\Controllers\PortalPasswordResetController::class, 'send'])->defaults('portal', 'staff')->middleware('throttle:5,1');
        Route::get('reset-password/{token}', [\App\Http\Controllers\PortalPasswordResetController::class, 'edit'])->defaults('portal', 'staff')->name('password.reset');
        Route::post('reset-password', [\App\Http\Controllers\PortalPasswordResetController::class, 'update'])->defaults('portal', 'staff')->middleware('throttle:10,1')->name('password.update');
    });

    Route::middleware('auth:staff')->group(function () {
        Route::post('logout', [Staff\AuthController::class, 'logout'])->name('logout');
        Route::get('/', [Staff\DashboardController::class, 'index'])->name('dashboard');

        // Self-service for every staff member
        Route::get('profile', [Staff\ProfileController::class, 'edit'])->name('profile');
        Route::put('profile', [Staff\ProfileController::class, 'update']);
        Route::put('password', [Staff\ProfileController::class, 'password'])->name('password');
        Route::post('profile/photo', [Staff\ProfileController::class, 'photo'])->name('profile.photo');
        Route::post('qualifications', [Staff\ProfileController::class, 'addQualification'])->name('qualifications.store');
        Route::delete('qualifications/{qualification}', [Staff\ProfileController::class, 'removeQualification'])->name('qualifications.destroy');
        Route::post('publications', [Staff\ProfileController::class, 'addPublication'])->name('publications.store');
        Route::delete('publications/{publication}', [Staff\ProfileController::class, 'removePublication'])->name('publications.destroy');
        Route::get('leave', [Staff\LeaveController::class, 'index'])->name('leave');
        Route::post('leave', [Staff\LeaveController::class, 'store']);

        // Admissions screening
        Route::middleware('perm:admissions.view,screen.olevel,screen.qualifications,screen.other,screen.programme,admissions.decide,admissions.edit_record,admissions.release_photo')->group(function () {
            Route::get('admissions', [Staff\AdmissionController::class, 'index'])->name('admissions');
            Route::get('admissions/{applicant}', [Staff\AdmissionController::class, 'show'])->name('admissions.show');
            Route::post('admissions/{applicant}/review', [Staff\AdmissionController::class, 'review'])->name('admissions.review');
        });
        Route::middleware('perm:admissions.edit_record')->group(function () {
            Route::put('admissions/{applicant}/record', [Staff\AdmissionController::class, 'updateRecord'])->name('admissions.record');
            Route::post('admissions/{applicant}/reset-password', [Staff\AdmissionController::class, 'resetPassword'])->name('admissions.reset-password');
        });
        Route::post('admissions/{applicant}/release-photo', [Staff\AdmissionController::class, 'releasePhoto'])->middleware('perm:admissions.release_photo')->name('admissions.release-photo');

        // Student records: add, upload, delete (registered before students/{student} so the paths do not clash)
        Route::middleware('perm:students.create')->group(function () {
            Route::post('students', [Staff\StudentController::class, 'store'])->name('students.store');
            Route::get('students/upload/template', [Staff\StudentController::class, 'template'])->name('students.template');
            Route::post('students/upload', [Staff\StudentController::class, 'upload'])->name('students.upload');
        });
        Route::delete('students/{student}', [Staff\StudentController::class, 'destroy'])->middleware('perm:students.delete')->name('students.destroy');
        Route::middleware('perm:students.access')->group(function () {
            Route::post('students/{student}/reset-registration', [Staff\StudentController::class, 'resetRegistration'])->name('students.reset-registration');
            Route::post('students/{student}/access', [Staff\StudentController::class, 'grantAccess'])->name('students.access');
            Route::delete('student-access/{override}', [Staff\StudentController::class, 'revokeAccess'])->name('students.access.revoke');
        });

        // Student status: deferment (Registry) and discipline (Student Affairs, Registry)
        Route::middleware('perm:deferments.manage')->group(function () {
            Route::get('deferments', [Staff\StudentStatusController::class, 'deferments'])->name('deferments');
            Route::post('deferments', [Staff\StudentStatusController::class, 'storeDeferment']);
            Route::post('deferments/{deferment}/decide', [Staff\StudentStatusController::class, 'decideDeferment'])->name('deferments.decide');
        });
        Route::middleware('perm:discipline.manage')->group(function () {
            Route::get('discipline', [Staff\StudentStatusController::class, 'discipline'])->name('discipline');
            Route::post('discipline', [Staff\StudentStatusController::class, 'storeDiscipline']);
            Route::post('discipline/{action}/lift', [Staff\StudentStatusController::class, 'liftDiscipline'])->name('discipline.lift');
        });

        // Accommodation (Student Affairs)
        Route::middleware('perm:hostels.manage')->group(function () {
            Route::get('hostels', [Staff\HostelController::class, 'index'])->name('hostels');
            Route::post('hostels', [Staff\HostelController::class, 'storeHostel']);
            Route::put('hostels/{hostel}', [Staff\HostelController::class, 'updateHostel'])->name('hostels.update');
            Route::post('hostels/{hostel}/rooms', [Staff\HostelController::class, 'storeRooms'])->name('hostels.rooms');
            Route::put('hostel-rooms/{room}', [Staff\HostelController::class, 'updateRoom'])->name('hostels.rooms.update');
            Route::post('hostel-allocations', [Staff\HostelController::class, 'allocate'])->name('hostels.allocate');
            Route::delete('hostel-allocations/{allocation}', [Staff\HostelController::class, 'release'])->name('hostels.release');
        });

        // Reports (each report checks its own permission)
        Route::middleware('perm:reports.students,reports.statistics,reports.registration,reports.examslogic,reports.payments,exam_cards.print')->group(function () {
            Route::get('reports', [Staff\ReportController::class, 'index'])->name('reports');
            Route::get('reports/exam-cards', [Staff\ReportController::class, 'examCards'])->name('reports.exam-cards');
            Route::get('reports/{report}', [Staff\ReportController::class, 'show'])->where('report', '[a-z_.]+')->name('reports.show');
            Route::get('reports/{report}/export', [Staff\ReportController::class, 'export'])->where('report', '[a-z_.]+')->name('reports.export');
        });

        // Content: text pages and academic calendar (ICT)
        Route::middleware('perm:content.manage')->group(function () {
            Route::get('content/pages', [Staff\ContentController::class, 'pages'])->name('content.pages');
            Route::put('content/pages/{slug}', [Staff\ContentController::class, 'updatePage'])->name('content.pages.update');
            Route::get('content/calendar', [Staff\ContentController::class, 'calendar'])->name('content.calendar');
            Route::post('content/calendar', [Staff\ContentController::class, 'storeEvent']);
            Route::put('content/calendar/{event}', [Staff\ContentController::class, 'updateEvent'])->name('content.calendar.update');
            Route::delete('content/calendar/{event}', [Staff\ContentController::class, 'destroyEvent'])->name('content.calendar.destroy');
        });

        // Student records
        Route::middleware('perm:students.view')->group(function () {
            Route::get('students', [Staff\StudentController::class, 'index'])->name('students');
            Route::get('students-export', [Staff\StudentController::class, 'export'])->name('students.export');
            Route::get('students/{student}', [Staff\StudentController::class, 'show'])->name('students.show');
        });
        Route::post('students-levels', [Staff\StudentController::class, 'moveLevel'])->middleware('perm:students.edit')->name('students.levels');
        Route::middleware('perm:students.edit')->group(function () {
            Route::put('students/{student}', [Staff\StudentController::class, 'update'])->name('students.update');
            Route::post('students/{student}/reset-password', [Staff\StudentController::class, 'resetPassword'])->name('students.reset-password');
        });

        // Academic setup
        Route::middleware('perm:setup.manage')->group(function () {
            Route::get('setup/{resource}', [Staff\SetupController::class, 'index'])->whereIn('resource', Staff\SetupController::RESOURCES)->name('setup');
            Route::post('setup/{resource}', [Staff\SetupController::class, 'store'])->whereIn('resource', Staff\SetupController::RESOURCES)->name('setup.store');
            Route::put('setup/{resource}/{id}', [Staff\SetupController::class, 'update'])->whereIn('resource', Staff\SetupController::RESOURCES)->name('setup.update');
            Route::delete('setup/{resource}/{id}', [Staff\SetupController::class, 'destroy'])->whereIn('resource', Staff\SetupController::RESOURCES)->name('setup.destroy');
            Route::post('sessions/{session}/current', [Staff\SetupController::class, 'makeCurrent'])->name('sessions.current');

        });

        Route::middleware('perm:announcements.manage')->group(function () {
            Route::get('announcements', [Staff\AnnouncementController::class, 'index'])->name('announcements');
            Route::post('announcements', [Staff\AnnouncementController::class, 'store']);
            Route::delete('announcements/{announcement}', [Staff\AnnouncementController::class, 'destroy'])->name('announcements.destroy');
        });

        // Roles and access, units and data sync (super administrator by default)
        Route::middleware('perm:access.manage')->group(function () {
            Route::get('roles', [Staff\RolesController::class, 'index'])->name('roles');
            Route::put('roles/{member}', [Staff\RolesController::class, 'update'])->name('roles.update');
        });
        Route::middleware('perm:units.manage')->group(function () {
            Route::get('units', [Staff\UnitController::class, 'index'])->name('units');
            Route::post('units', [Staff\UnitController::class, 'store'])->name('units.store');
            Route::put('units/{school}', [Staff\UnitController::class, 'update'])->name('units.update');
            Route::put('units/{school}/assign', [Staff\UnitController::class, 'assign'])->name('units.assign');
        });

        // Curriculum and lecturer allocation are run by departments
        Route::middleware('perm:curriculum.manage')->group(function () {
            Route::get('curriculum', [Staff\CurriculumController::class, 'index'])->name('curriculum');
            Route::post('curriculum', [Staff\CurriculumController::class, 'store']);
            Route::delete('curriculum/{programmeCourse}', [Staff\CurriculumController::class, 'destroy'])->name('curriculum.destroy');
            Route::post('curriculum/copy', [Staff\CurriculumController::class, 'copy'])->name('curriculum.copy');
            Route::put('curriculum/{programmeCourse}', [Staff\CurriculumController::class, 'updateStatus'])->name('curriculum.status');
        });
        Route::middleware('perm:allocations.manage')->group(function () {
            Route::get('allocations', [Staff\AllocationController::class, 'index'])->name('allocations');
            Route::post('allocations', [Staff\AllocationController::class, 'store']);
            Route::delete('allocations/{allocation}', [Staff\AllocationController::class, 'destroy'])->name('allocations.destroy');
        });

        // Bursary: university bursary sets the fee rules. A unit's bursary officers see that unit's payments.
        Route::middleware('perm:fees.manage')->group(function () {
            Route::get('fees', [Staff\FeeController::class, 'index'])->name('fees');
            Route::post('fees/items', [Staff\FeeController::class, 'storeItem'])->name('fees.items.store');
            Route::post('fees/schedules', [Staff\FeeController::class, 'storeSchedule'])->name('fees.schedules.store');
            Route::delete('fees/schedules/{schedule}', [Staff\FeeController::class, 'destroySchedule'])->name('fees.schedules.destroy');
            Route::put('fees/schedules/{schedule}', [Staff\FeeController::class, 'updateSchedule'])->name('fees.schedules.update');
            Route::post('fees/copy', [Staff\FeeController::class, 'copySchedules'])->name('fees.copy');
            Route::post('payments/invoices', [Staff\FeeController::class, 'createInvoice'])->name('payments.invoices.store');
        });
        Route::middleware('duty:payments')->group(function () {
            Route::get('payments', [Staff\FeeController::class, 'payments'])->name('payments');
            Route::post('payments/{invoice}/record', [Staff\FeeController::class, 'recordPayment'])->name('payments.record');
            Route::post('payments/{invoice}/cancel', [Staff\FeeController::class, 'cancelInvoice'])->name('payments.cancel');
        });

        // Public website: what the public admissions pages show (fees come from Fee rules).
        Route::prefix('website')->name('website.')->group(function () {
            Route::middleware('perm:website.programmes')->group(function () {
                Route::get('programmes', [Staff\WebsiteController::class, 'programmes'])->name('programmes');
                Route::put('programmes/{programme}', [Staff\WebsiteController::class, 'updateProgramme'])->name('programmes.update');
            });
            Route::middleware('perm:website.settings')->group(function () {
                Route::get('settings', [Staff\WebsiteController::class, 'settings'])->name('settings');
                Route::put('settings', [Staff\WebsiteController::class, 'updateSettings'])->name('settings.update');
            });
            Route::middleware('perm:website.faqs')->group(function () {
                Route::get('faqs', [Staff\WebsiteController::class, 'faqs'])->name('faqs');
                Route::post('faqs', [Staff\WebsiteController::class, 'storeFaq'])->name('faqs.store');
                Route::put('faqs/{faq}', [Staff\WebsiteController::class, 'updateFaq'])->name('faqs.update');
                Route::delete('faqs/{faq}', [Staff\WebsiteController::class, 'destroyFaq'])->name('faqs.destroy');
                Route::post('faqs/{faq}/move', [Staff\WebsiteController::class, 'moveFaq'])->name('faqs.move');
            });
            Route::middleware('perm:website.enquiries')->group(function () {
                Route::get('enquiries', [Staff\WebsiteController::class, 'enquiries'])->name('enquiries');
                Route::put('enquiries/{enquiry}', [Staff\WebsiteController::class, 'updateEnquiry'])->name('enquiries.update');
            });
        });

        Route::middleware('perm:forms.configure')->group(function () {
            Route::get('form-sections', [Staff\FormSectionController::class, 'index'])->name('form-sections');
            Route::put('form-sections', [Staff\FormSectionController::class, 'update'])->name('form-sections.update');
        });
        Route::middleware('duty:forms')->group(function () {
            Route::get('forms', [Staff\ApplicationFormController::class, 'index'])->name('forms');
            Route::put('forms/{school}', [Staff\ApplicationFormController::class, 'update'])->name('forms.update');
            Route::put('forms/{school}/programmes/{programme}', [Staff\ApplicationFormController::class, 'updateProgramme'])->name('forms.programmes.update');
        });

        // HR
        Route::middleware('perm:staff.manage')->group(function () {
            Route::get('directory', [Staff\StaffController::class, 'index'])->name('directory');
            Route::post('directory', [Staff\StaffController::class, 'store']);
            Route::put('directory/{member}', [Staff\StaffController::class, 'update'])->name('directory.update');
        });
        Route::middleware('perm:leave.approve,leave.approve_all')->group(function () {
            Route::get('leave/approvals', [Staff\LeaveController::class, 'approvals'])->name('leave.approvals');
            Route::post('leave/{leaveRequest}/decide', [Staff\LeaveController::class, 'decide'])->name('leave.decide');
        });
    });
});
