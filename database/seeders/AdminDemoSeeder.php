<?php

namespace Database\Seeders;

use App\Domain\Assistance\Enums\ApplicationStatus;
use App\Domain\Assistance\Enums\LossReportStatus;
use App\Domain\Billing\Enums\SubscriptionStatus;
use App\Domain\Knowledge\Enums\MaterialStatus;
use App\Models\Advisory;
use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\CropSeason;
use App\Models\DiseaseAssessment;
use App\Models\Expense;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\Harvest;
use App\Models\IncomeLossReport;
use App\Models\InfoMaterial;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;
use Throwable;

class AdminDemoSeeder extends Seeder
{
    private array $credentials = [];

    private string $directory;

    public function run(): void
    {
        $database = DB::getDatabaseName();
        if (! app()->environment(['local', 'testing']) || DB::getDriverName() !== 'mysql'
            || $database !== 'palai_demo' || DB::selectOne('select database() as db')->db !== $database) {
            throw new LogicException('Admin demo requires local or testing MySQL palai_demo.');
        }
        if (User::whereEmail('admin@example.test')->exists()) {
            $this->command->warn('Demo administrator already exists. No changes made.');

            return;
        }

        $this->directory = 'demo/'.Str::uuid();
        $this->credentials = [];
        try {
            DB::transaction(fn () => $this->populate());
        } catch (Throwable $error) {
            Storage::disk('local')->deleteDirectory($this->directory);
            throw $error;
        }
        foreach ($this->credentials as $line) {
            $this->command->getOutput()->writeln($line);
        }
        $this->credentials = [];
    }

    private function account(string $role, string $name, int $index = 0): User
    {
        $email = $role.($index ?: '').'@example.test';
        $password = bin2hex(random_bytes(16));
        if (! $index) {
            $this->credentials[] = "$email $password";
        }

        return User::factory()->create(['name' => $name, 'email' => $email, 'phone' => null, 'password' => $password, 'role_id' => Role::whereName($role)->sole()->id]);
    }

    private function populate(): void
    {
        $admin = $this->account('admin', 'Lina Villasol');
        foreach (['Bogo', 'Daanbantayan', 'Medellin'] as $i => $town) {
            $group = Association::create(['name' => "$town Rice Growers Cooperative", 'province' => 'Cebu', 'municipality' => $town]);
            $groups[] = $group;
            $officer = $this->account('association', ['Rina Abella', 'Ivo Mercado', 'Dani Salin'][$i], $i);
            AssociationMember::factory()->create(['user_id' => $officer->id, 'association_id' => $group->id, 'position' => 'officer', 'status' => 'active']);
            $payment = Subscription::factory()->create(['association_id' => $group->id, 'starts_on' => today()->subDays(20), 'ends_on' => $i === 2 ? today()->subDay() : today()->addDays(10), 'payment_reference' => "DEMO-2026-0$i"]);
            if (! $i) {
                $payment->transition(SubscriptionStatus::Active, $admin->id);
            }
        }
        foreach (['Rice seed replacement', 'Irrigation equipment support', 'Post-harvest storage'] as $i => $name) {
            $program = AssistanceProgram::create(['name' => $name, 'description' => 'Support for local rice growers through participating associations.', 'eligibility' => 'Registered growers with a rice plot in Cebu.', 'opens_on' => today()->addDays([-30, 10, -90][$i]), 'closes_on' => today()->addDays([30, 60, -10][$i])]);
            if (! $i) {
                $open = $program;
            }
        }
        $names = ['Alma Reyes', 'Nilo Campos', 'Belen Cruz', 'Luis Pilar', 'Amor Dizon', 'Pia Ramos', 'Lito Palma', 'Ana Flores', 'Eli Lim', 'Mara Peña', 'Tomas Rivera', 'Mila Santos', 'Andres Villanueva', 'Sol Domingo', 'Arnel Pascual', 'Clara Tañon'];
        foreach ($names as $i => $name) {
            $farmer = $this->account('farmer', $name, $i);
            if ($i < 15) {
                AssociationMember::factory()->create(['association_id' => $groups[min(2, intdiv($i, 5))]->id, 'user_id' => $farmer->id, 'status' => ['pending', 'suspended', 'rejected', 'left'][$i - 11] ?? 'active']);
            }
            $farm = Farm::factory()->create(['name' => 'Palayan '.($i + 1), 'user_id' => $farmer->id, 'area_ha' => 2 + $i / 10, 'status' => ['verified', 'submitted', 'draft', 'returned'][$i % 4]]);
            $plot = FarmPlot::factory()->create(['farm_id' => $farm->id, 'name' => 'East terrace', 'area_ha' => 1.5]);
            $date = today()->subMonthsNoOverflow($i % 12);
            $past = CropSeason::factory()->create(['farm_plot_id' => $plot->id, 'variety' => 'NSIC Rc 222', 'planted_on' => $date->copy()->subDays(110), 'ended_on' => $date, 'status' => 'harvested']);
            Harvest::factory()->create(['crop_season_id' => $past->id, 'quantity_kg' => 4200 + $i * 85, 'harvested_on' => $date]);
            foreach (['seed', 'labor', 'fertilizer'] as $j => $category) {
                Expense::factory()->create(['crop_season_id' => $past->id, 'category' => $category, 'spent_on' => $date->copy()->subDays(10 * $j), 'amount_centavos' => 185000 + $j * 115000 + $i * 500]);
            }
            $field = FarmPlot::factory()->create(['farm_id' => $farm->id, 'name' => 'West terrace', 'area_ha' => 0.5]);
            $season = CropSeason::factory()->create(['farm_plot_id' => $field->id, 'variety' => ['NSIC Rc 160', 'PSB Rc 82', 'NSIC Rc 216'][$i % 3], 'planted_on' => today()->subDays(50)]);
            $assessment = DiseaseAssessment::factory()->create(['crop_season_id' => $season->id, 'requested_by' => $farmer->id, 'image_path' => $this->image($i, 'assessment'), 'status' => 'completed', 'completed_at' => now()->subDays($i), 'label' => $i % 3 === 0 ? 'leaf_blast' : 'healthy', 'confidence' => 0.93, 'model_version' => 'demo']);
            Advisory::factory()->create(['disease_assessment_id' => $assessment->id, 'template_key' => $assessment->label->value, 'severity' => $i % 3 === 0 ? 'warning' : 'none']);
            $this->cases($farmer, $admin, $open, $season, $i);
        }
        foreach (['Rice field journal', 'Paghahanda ng binhi', 'Talaan sa ani'] as $i => $title) {
            $item = InfoMaterial::factory()->create(['author_id' => $admin->id, 'title' => $title, 'category' => ['Records', 'Seeds', 'Harvest'][$i], 'locale' => ['en', 'fil', 'ceb'][$i], 'body' => ['List each plot, variety and planting date.', 'Itala ang petsa at dami ng binhing inihanda.', 'Isulat ang petsa ug gibug-aton sa ani.'][$i], 'file_path' => $this->file("guide-$i.pdf", $this->pdf($title))]);
            if ($i) {
                $item->transition(MaterialStatus::Published);
            }
            if ($i === 2) {
                $item->transition(MaterialStatus::Archived);
            }
        }
    }

    private function cases(User $farmer, User $admin, AssistanceProgram $program, CropSeason $season, int $i): void
    {
        $a = AssistanceApplication::factory()->create(['user_id' => $farmer->id, 'assistance_program_id' => $program->id, 'details' => ['statement' => 'I need replacement seed for my west terrace after crop damage.']]);
        $loss = IncomeLossReport::factory()->create(['user_id' => $farmer->id, 'crop_season_id' => $season->id, 'occurred_on' => today()->subDays($i + 1), 'cause' => ['Storm', 'Flood', 'Pests', 'Drought'][$i % 4], 'claimed_centavos' => 350000 + $i * 12500, 'evidence_path' => $this->image($i, 'loss')]);
        $step = $i % 7;
        if (! $step) {
            return;
        }
        $a->submit();
        $loss->submit();
        if ($step === 1) {
            $a->withdraw();

            return;
        }
        if ($step === 2) {
            return;
        }
        $a->startReview($admin);
        $loss->startReview($admin);
        if ($step === 3) {
            return;
        }
        $a->decide($admin, $step === 4 ? ApplicationStatus::Approved : ApplicationStatus::Rejected, $step === 4 ? 'Eligibility confirmed.' : 'The plot is outside the covered area.');
        $decision = match ($step) {
            4 => LossReportStatus::Verified,5 => LossReportStatus::Returned,6 => LossReportStatus::Rejected
        };
        $loss->decide($admin, $decision, match ($step) {
            4 => 'Damage documented.',5 => 'Please attach a clearer image.',6 => 'The evidence does not match this plot.'
        }, $step === 4 ? 250000 : null);
    }

    private function file(string $name, string $content): string
    {
        $path = "$this->directory/$name";
        if (! Storage::disk('local')->put($path, $content)) {
            throw new RuntimeException('Could not save demo attachment.');
        }

        return $path;
    }

    private function image(int $i, string $kind): string
    {
        $image = imagecreatetruecolor(400, 240);
        imagefill($image, 0, 0, 0xE9F6EE);
        for ($n = 0; $n < 9; $n++) {
            imageline($image, 200, 50, $n * 50, 205, 0x15563C);
        }
        imagestring($image, 5, 12, 15, "PalAI demo | $kind | Plot ".($i + 1), 0x15563C);
        ob_start();
        imagepng($image);

        return $this->file("$kind-$i.png", ob_get_clean());
    }

    private function pdf(string $title): string
    {
        $text = "BT /F1 18 Tf 54 740 Td ($title) Tj 0 -40 Td /F1 12 Tf (PalAI demo - Date / Plot / Variety / Quantity in kg) Tj ET\n";
        $objects = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>', '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>', '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>', '<< /Length '.strlen($text)." >>\nstream\n".$text.'endstream'];
        $pdf = "%PDF-1.4\n";
        $xref = "xref\n0 6\n0000000000 65535 f \n";
        foreach ($objects as $key => $object) {
            $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($key + 1)." 0 obj\n$object\nendobj\n";
        }

        return $pdf.$xref."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }
}
