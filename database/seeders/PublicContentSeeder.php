<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Programme;
use Illuminate\Database\Seeder;

/**
 * Starting content for the public admissions pages. Safe to re-run: it fills only what is empty and never
 * overwrites staff edits. Contact phone numbers and emails are left unset on purpose (Website settings).
 */
class PublicContentSeeder extends Seeder
{
    public function run(): void
    {
        // Every programme needs a public address; the model fills a missing slug when saved.
        Programme::query()->whereNull('slug')->get()->each->save();

        // Sample programme pages. The university has not announced its programmes.
        $topics = [
            'NSC' => ['Anatomy and physiology', 'Medical-surgical nursing', 'Community health', 'Midwifery', 'Clinical practice'],
            'CSC' => ['Programming', 'Databases', 'Networks', 'Software engineering', 'Discrete structures'],
        ];
        foreach (Programme::all() as $p) {
            if (blank($p->summary)) {
                $p->update([
                    'summary' => "Sample page for the {$p->duration_years}-year {$p->award} {$p->name}. The university will supply the final description, requirements and fees.",
                    'entry_modes' => ['UTME', 'DE'],
                    'olevel_requirements' => "Five O'level credits, including English Language and Mathematics, in not more than two sittings.",
                    'de_requirements' => 'Two A-level passes, or a relevant diploma at upper credit level.',
                    'study_topics' => $topics[$p->code] ?? null,
                ]);
            }
        }

        if (! Faq::query()->exists()) {
            foreach ([
                ['I paid but my account still says "unpaid". What do I do?', 'Wait a few minutes and refresh. If you were debited, open the payment again and click Pay: the portal checks with the payment provider first and confirms your earlier payment, so you are not charged twice. If it still shows unpaid, contact the Bursary with your payment reference and the receipt your bank gave you.'],
                ['Can I change my programme after applying?', 'You can change your programme on your form until you submit it. After submitting, contact the Admissions office before screening is completed.'],
                ["My O'level result is awaiting. Can I still apply?", "You can create your account and start the form, but you need your result to complete the O'level step and submit. Watch the closing date on your dashboard."],
                ['How do I know a receipt or admission letter is genuine?', 'Every receipt, application form, acknowledgement slip and admission letter has a QR code. Scan it, or open the link printed under it, to see the record held by the university.'],
            ] as $i => [$q, $a]) {
                Faq::create(['question' => $q, 'answer' => $a, 'sort_order' => $i + 1, 'is_published' => true]);
            }
        }
    }
}
