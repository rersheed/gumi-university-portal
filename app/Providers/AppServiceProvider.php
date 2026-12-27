<?php

namespace App\Providers;

use App\Models\AcademicSession;
use App\Models\Applicant;
use App\Models\Course;
use App\Models\ScoreSheet;
use App\Models\Staff;
use App\Models\Student;
use App\Support\RouteTokens;
use Illuminate\Support\Facades\Route;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaystackGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaystackGateway::class, fn () => new PaystackGateway((string) config('university.gateways.paystack.secret_key')));

        $this->app->bind(PaymentGateway::class, function () {
            if (config('university.payment_gateway') === 'fake' && $this->app->isProduction()) {
                throw new RuntimeException('PAYMENT_GATEWAY=fake must not be used in production.');
            }

            return new FakeGateway;
        });
    }

    public function boot(): void
    {
        // The public catalogue is cached; any change to what it shows refreshes it at once.
        foreach ([\App\Models\FeeSchedule::class, \App\Models\FeeItem::class, \App\Models\Programme::class, \App\Models\Department::class,
            \App\Models\Faculty::class, \App\Models\AcademicSession::class, \App\Models\PortalSetting::class] as $model) {
            $model::saved(fn () => \App\Services\PublicCatalogue::bump());
            $model::deleted(fn () => \App\Services\PublicCatalogue::bump());
        }

        // Older shared-hosting MySQL builds limit index length; this keeps utf8mb4 indexes safe.
        Schema::defaultStringLength(191);

        // Short, stable names in polymorphic columns instead of PHP class names.
        Relation::morphMap([
            'applicant' => Applicant::class,
            'student' => Student::class,
            'staff' => Staff::class,
            'invoice' => \App\Models\Invoice::class,
            'score_sheet' => \App\Models\ScoreSheet::class,
        ]);

        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // /exams/approvals/CSC203 instead of the score sheet's numeric id.
        Route::bind('sheet', function (string $value) {
            if (ctype_digit($value)) {
                return ScoreSheet::query()->findOrFail($value);
            }

            $course = (new Course)->resolveRouteBinding($value);
            abort_if($course === null, 404);
            $sessionValue = request()->query('session');
            $session = $sessionValue
                ? RouteTokens::findSession((string) $sessionValue)
                : AcademicSession::current();
            abort_if($session === null, 404);

            return ScoreSheet::query()
                ->where('course_id', $course->id)
                ->where('session_id', $session->id)
                ->firstOrFail();
        });
    }
}
