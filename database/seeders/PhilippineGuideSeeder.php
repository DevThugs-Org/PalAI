<?php

namespace Database\Seeders;

use App\Domain\Knowledge\Enums\MaterialStatus;
use App\Models\InfoMaterial;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\SampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/** Publishes nine official rice guides from the Department of Agriculture and archives the sample materials. */
class PhilippineGuideSeeder extends Seeder
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    private const CARAGA = 'https://caraga.da.gov.ph/wp-content/uploads/Publication/';

    private const RCEF = 'https://rcef.da.gov.ph/wp-content/uploads/2021/05/';

    private const CREDIT = [
        'ceb' => "Gimantala sa: %s, %d\nOrihinal nga kopya: %s\n\nPahinumdom: Gimantala kini niadtong %2\$d. Pangutana una sa inyong agricultural technician sa dili pa mogamit ug pestisidyo o abono.",
        'fil' => "Inilathala ng: %s, %d\nOrihinal na kopya: %s\n\nPaalala: Inilathala ito noong %2\$d. Magtanong muna sa inyong agricultural technician bago gumamit ng pestisidyo o abono.",
        'en' => "Published by: %s, %d\nOriginal copy: %s\n\nNote: This was published in %2\$d. Ask your agricultural technician before using pesticide or fertilizer.",
    ];

    /** The hash is of the file that was read and checked. A changed file is refused. */
    public static function guides(): array
    {
        $caraga = 'Department of Agriculture - Caraga Region';
        $philrice = 'DA - Philippine Rice Research Institute (PhilRice)';

        return [
            ['Giya sa Pagtanum ug Humay', 'Planting', 'ceb', $caraga, 2021, self::CARAGA.'Rice-Humay/cy2022/Giya-sa-Pagtanum-ug-Humay.pdf', '3de8ab164b560ee6b8dbf0ce76be173e42c7fc6580b80b31c10e949a57c87ec5',
                'Giya sa pagtanum ug humay gikan sa pag-andam sa yuta ug pagsemilya hangtod sa pag-ani, pagpauga ug pagtipig. Naa usab ang pagpatubig, pag-abono, pagdumala sa dangan ug pagpadaghan sa dekalidad nga binhi.'],
            ['Giya sa Pagtanum ug Hybrid Rice Pinaagi sa Mekanisasyon', 'Planting', 'ceb', $caraga, 2021, self::CARAGA.'Rice-Humay/cy2022/Giya-sa-Pagtanum-ug-Hybrid-Rice-Pinaagi-sa-Mekanisasyon.pdf', 'd9aebeb3595dbb19fb940efc6553442c09bfa65d73c1304e155497390f7b0bd2',
                'Giya sa pagtanum ug hybrid nga humay gamit ang makina. Naa niini ang pagpili ug binhi, pag-andam sa yuta, pagpatubo sa semilya, pag-abono, pagpatubig, pagdumala sa dangan ug pag-ani.'],
            ['Giya sa Pagdumala sa Humayan', 'Field care', 'ceb', $caraga, 2019, self::CARAGA.'Rice-Humay/Giya-sa-Pagdumala-sa-Humayan.pdf', '8bb87c25a2ad95fd5ec25ea7184390add3731570668a43b9bb9077efd489b7ba',
                'Giya sa pagdumala sa sakit ug dangan sa humayan. Naa niini ang Trichoderma, Metarhizium batok sa rice black bug, pagdumala sa ilaga ug kuhol, ug ang Rice-Duck Technology.'],
            ['Mga Insekto sa Humayan ug Pagdumala Niini', 'Pests and diseases', 'ceb', $caraga, 2017, self::CARAGA.'Rice-Humay/Mga-Insekto-sa-Humay.pdf', '63affe479104de2e18560ed8e57281b8eaaa3c3e60885e231f4716555bcaa378',
                'Mga timailhan ug pagdumala sa stem borer, planthopper ug black bug sa humay. Naa usab ang mga sakit nga tungro ug blast.'],
            ['El Niño, La Niña ug Paghumayan', 'Climate', 'ceb', $caraga, 2017, self::CARAGA.'Rice-Humay/El-Ni%C3%B1o-La-Ni%C3%B1a-ug-Paghumayan.pdf', '1175dd4d510cda5ae487a3be8030316f78a23860057bb4f95904c58c8441b408',
                'Unsa ang El Niño ug La Niña, ang epekto niini sa humayan, ug unsaon pagpangandam sa mga mag-uuma sa hulaw ug sa sobra nga ulan.'],
            ['Abonong Swak', 'Fertilizer', 'ceb', $caraga, 2022, self::CARAGA.'Rice-Humay/Abonong-Swak_Nov2022.pdf', '23dd71df948ca72af9d924ae7bdd854c1007a121e1ed79ea51a675935d0d90a1',
                'Giya sa insaktong paggamit ug organiko ug in-organiko nga abono sa humay, lakip ang Leaf Color Chart, MOET ug Rice Crop Manager.'],
            ['Mga Natural nga Abono', 'Fertilizer', 'ceb', $caraga, 2017, self::CARAGA.'Organic/Mga-Natural-nga-Abono.pdf', '75993b2dbcd01af00f8664aab35a917355d199429ab48c2e49d6ef3299963105',
                'Unsaon paghimo ug paggamit sa natural nga abono: tae sa hayop, kompost, wati, likidong abono, green manure ug carbonized rice hull. Naa usab ang mga natural nga pangontra sa peste.'],
            ['PalayCheck System for Irrigated Lowland Rice', 'Planting', 'en', $philrice, 2020, self::RCEF.'PalayCheck-2020-Booklet.pdf', '9187b40736ddafe7fbff95edab45a7a5d2eee7e6c40b022b371c8ef601391532',
                'A crop management guide for irrigated rice, both transplanted and direct seeded. It covers seed, land preparation, planting, nutrients, water, pests, harvest and postharvest, with key checks for each stage.'],
            ['Sistemang PalayCheck para sa Palayang may Patubig', 'Planting', 'fil', $philrice, 2020, self::RCEF.'PalayCheck-2020-Primer.pdf', 'c44b3e7c7e4462f473ef73f477aed8cbfd21d65e61a9eb0241355804bf43f828',
                'Gabay para sa mga magsasaka sa palayang may patubig. May siyam na Key Check mula sa pagpili ng binhi, paghahanda ng lupa at pagtatanim hanggang sa pag-aani at pag-iimbak.'],
        ];
    }

    public function run(): void
    {
        $admin = User::whereHas('role', fn ($q) => $q->whereName('admin'))->where('email', '!=', SampleData::REVIEWER)->orderBy('id')->first()
            ?? throw new RuntimeException('Create an administrator first.');
        $missing = array_filter(static::guides(), fn ($guide) => ! InfoMaterial::where('title', $guide[0])->where('locale', $guide[2])->exists());
        // Check every file before anything is saved.
        $files = array_map(fn ($guide) => $this->download($guide), $missing);
        $paths = [];
        try {
            DB::transaction(function () use ($admin, $missing, $files, &$paths) {
                foreach ($missing as $index => [$title, $category, $locale, $publisher, $year, $url, , $summary]) {
                    $paths[] = $path = 'materials/'.Str::random(40).'.pdf';
                    Storage::disk('local')->put($path, $files[$index]) ?: throw new RuntimeException("Could not save $title.");
                    $item = new InfoMaterial(compact('title', 'category', 'locale') + ['body' => $summary."\n\n".sprintf(self::CREDIT[$locale], $publisher, $year, $url)]);
                    $item->author_id = $admin->id;
                    $item->file_path = $path;
                    $item->save();
                    app(AuditLogService::class)->record('MaterialCreated', $item->id, $admin->id, ['fields' => ['title', 'category', 'body', 'locale', 'file_path']]);
                    $this->move($item, MaterialStatus::Published, $admin);
                }
                $samples = InfoMaterial::where('status', 'published')->whereIn('author_id', User::where('email', SampleData::REVIEWER)->select('id'))->get();
                $samples->each(fn ($item) => $this->move($item, MaterialStatus::Archived, $admin));
                $this->command?->info(count($missing).' guides published, '.$samples->count().' sample materials archived.');
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($paths);
            throw $error;
        }
    }

    private function move(InfoMaterial $item, MaterialStatus $status, User $admin): void
    {
        $item->transition($status);
        app(AuditLogService::class)->record('MaterialStatusChanged', $item->id, $admin->id, ['fields' => ['status']]);
    }

    private function download(array $guide): string
    {
        $body = Http::timeout(240)->retry(2, 1000)->withOptions(['allow_redirects' => ['protocols' => ['https']]])->get($guide[5])->throw()->body();
        if (strlen($body) > self::MAX_BYTES || ! str_starts_with($body, '%PDF-') || ! hash_equals($guide[6], hash('sha256', $body))) {
            throw new RuntimeException("The file for \"$guide[0]\" is not the version that was checked. Nothing was added.");
        }

        return $body;
    }
}
