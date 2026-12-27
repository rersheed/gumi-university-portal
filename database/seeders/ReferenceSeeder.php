<?php

namespace Database\Seeders;

use App\Models\GradeScale;
use App\Models\Lga;
use App\Models\State;
use App\Services\GradingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReferenceSeeder extends Seeder
{
    public const STATES = [
        'Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno', 'Cross River', 'Delta',
        'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'FCT', 'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi',
        'Kogi', 'Kwara', 'Lagos', 'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers',
        'Sokoto', 'Taraba', 'Yobe', 'Zamfara',
    ];

    /** All 774 LGAs, every state and the FCT. Non-Nigerian applicants give no state or LGA. */
    public const LGAS = NigeriaLgas::BY_STATE;

    /**
     * Brings earlier LGA spellings up to date. A row is renamed in place, so applicants and students who chose
     * it keep it. If both spellings are already present, records move to the current one and the old row goes.
     */
    private function applyRenames($states): void
    {
        foreach (NigeriaLgas::RENAMED as $state => $renames) {
            foreach ($renames as $from => $to) {
                $old = Lga::where('state_id', $states[$state])->where('name', $from)->first();
                if (! $old) {
                    continue;
                }
                $current = Lga::where('state_id', $states[$state])->where('name', $to)->first();
                if (! $current) {
                    $old->update(['name' => $to]);

                    continue;
                }
                foreach (['applicants', 'students'] as $table) {
                    DB::table($table)->where('lga_id', $old->id)->update(['lga_id' => $current->id]);
                }
                $old->delete();
            }
        }
    }

    public function run(): void
    {
        foreach (self::STATES as $name) {
            State::firstOrCreate(['name' => $name]);
        }

        $states = State::pluck('id', 'name');
        $this->applyRenames($states);
        foreach (self::LGAS as $state => $lgas) {
            $existing = Lga::where('state_id', $states[$state])->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
            foreach ($lgas as $lga) {
                // Re-running adds only what is missing, so names already loaded (e.g. by the legacy import) are kept.
                if (! in_array(mb_strtolower($lga), $existing, true)) {
                    Lga::create(['state_id' => $states[$state], 'name' => $lga]);
                }
            }
        }

        foreach (GradingService::DEFAULT_SCALE as $band) {
            GradeScale::updateOrCreate(['grade' => $band['grade']], $band);
        }
    }
}
