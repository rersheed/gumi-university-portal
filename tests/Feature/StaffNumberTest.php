<?php

namespace Tests\Feature;

use App\Models\Staff;
use App\Support\StaffNumber;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Staff numbers are SP/<row> for senior staff and JP/<row> for junior staff. */
class StaffNumberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([ReferenceSeeder::class, AcademicStructureSeeder::class, StaffSeeder::class]);
    }

    private function newStaff(string $number, string $email): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs(Staff::where('staff_no', 'SP/1008')->firstOrFail(), 'staff')->post('/staff/directory', [
            'staff_no' => $number, 'surname' => 'Yusuf', 'first_name' => 'Aminu', 'email' => $email,
            'cadre' => 'non_academic', 'status' => 'active', 'roles' => [],
        ]);
    }

    public function test_the_format_and_category(): void
    {
        $this->assertSame('SP/1011', StaffNumber::normalise(' sp 1011 '));
        $this->assertSame('JP/1234', StaffNumber::normalise('jp1234'));
        $this->assertSame('Senior staff', StaffNumber::category('SP/1011'));
        $this->assertSame('Junior staff', StaffNumber::category('JP/1234'));
        $this->assertNull(StaffNumber::category('SAGU/ADM/001'));
        $this->assertFalse(StaffNumber::isValid('XP/1011'));
        $this->assertSame('Senior staff', Staff::where('staff_no', 'SP/1001')->first()->category);
    }

    public function test_hr_creates_staff_only_with_sp_or_jp_numbers_and_unique_row_numbers(): void
    {
        $next = StaffNumber::nextRow();
        $this->assertSame(2026, $next, 'One past the highest row number in use (JP/2025)');
        $this->actingAs(Staff::where('staff_no', 'SP/1008')->firstOrFail(), 'staff')->get('/staff/directory')
            ->assertInertia(fn (Assert $p) => $p->where('nextRow', $next));

        $this->newStaff('SAGU/ADM/900', 'a@gumiuniversity.example')->assertSessionHasErrors('staff_no');
        $this->newStaff('SP/2022', 'b@gumiuniversity.example')->assertSessionHasErrors('staff_no'); // row 2022 is JP/2022 already
        $this->newStaff('jp 2026', 'c@gumiuniversity.example')->assertSessionHasNoErrors();
        $this->assertSame('Junior staff', Staff::where('email', 'c@gumiuniversity.example')->first()->category);
        $this->assertSame('JP/2026', Staff::where('email', 'c@gumiuniversity.example')->value('staff_no'));
    }

    public function test_staff_sign_in_however_the_number_is_typed(): void
    {
        $this->post('/staff/login', ['login' => 'sp1001', 'password' => StaffSeeder::DEMO_PASSWORD])->assertRedirect('/staff');
        $this->assertAuthenticatedAs(Staff::where('staff_no', 'SP/1001')->first(), 'staff');
    }
}
