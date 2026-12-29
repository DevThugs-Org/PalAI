<?php

return [
    'meta' => [
        'title' => 'PalAI · Mas matalinong pagsasaka ng palay, mula binhi hanggang ani',
        'description' => 'Tinutulungan ng PalAI ang mga magsasaka ng palay na imapa ang sakahan, subaybayan ang taniman, itala ang gastos at ani, at makakuha ng paunang gabay ng AI sa larawan ng dahon, kasama ang mga kasangkapan para sa samahan ng magsasaka.',
    ],

    'skip' => 'Lumaktaw sa pangunahing nilalaman',
    'tagline' => 'Matalinong tala para sa palayan',
    'sample' => 'Halimbawang larawan · Sample na datos',
    'sample_short' => 'Sample na datos',
    'photo_note' => 'Larawan · Palayan',

    'nav' => [
        'label' => 'Pangunahing nabigasyon',
        'home' => 'Home',
        'features' => 'Mga Tampok',
        'how' => 'Paano Gamitin',
        'associations' => 'Para sa mga Samahan',
        'sign_in' => 'Mag-sign in',
        'get_started' => 'Magsimula',
        'dashboard' => 'Pumunta sa Buod',
        'open_menu' => 'Buksan ang menu',
        'close_menu' => 'Isara ang menu',
        'language' => 'Wika',
        'change_language' => 'Palitan ang wika',
    ],

    'hero' => [
        'title' => 'Mas Matalinong Pagsasaka ng Palay, Mula Binhi Hanggang Ani.',
        'lead' => 'Tinutulungan ng PalAI ang mga magsasaka ng palay na bantayan ang kalusugan ng pananim, pamahalaan ang mga gawain sa sakahan, subaybayan ang gastos, at gumawa ng matalinong desisyon sa bawat taniman.',
        'primary' => 'Magsimula',
        'secondary' => 'Tingnan ang mga Tampok',
        'point_languages' => 'English, Filipino at Cebuano',
        'point_associations' => 'Para sa magsasaka at samahan',
        'image_alt' => 'Luntiang palayan sa kanayunan',
        'leaf_alt' => 'Malapitang larawan ng dahon ng palay at uhay',
        'records_alt' => 'Mga palayan na may tubig na nakaayos bilang lote',
        'phone_label' => 'Halimbawang screen ng PalAI na nagpapakita ng paunang pagsusuri ng dahon at nakamapang hangganan ng sakahan',
        'phone_farm' => 'North Plot · Pagsusuwi',
        'phone_result' => 'Posibleng leaf blast',
        'phone_confidence' => 'Kumpiyansa ng modelo',
        'phone_guidance' => 'Paunang gabay. Ipakumpirma sa agronomist.',
        'phone_boundary' => 'Hangganan ng sakahan',
        'phone_area' => 'Nakamapang sukat',
        'phone_verified' => 'Beripikado',
    ],

    'products' => [
        'title' => 'Dalawang panig ng taniman. Iisang tala ng sakahan.',
        'lead' => 'Suriin ang larawan ng dahon para sa paunang gabay, saka itala ang pagmamapa, gawain, gastos at ani sa iisang account.',
        'health_eyebrow' => 'Kalusugan ng palay · Account ng magsasaka',
        'health_title' => 'Magsimula sa dahon na nasa harap mo.',
        'health_text' => 'Mag-upload ng larawan ng dahon para sa isang taniman at tingnan ang paunang pagsusuri kasama ang kumpiyansa ng modelo. Ipakumpirma sa agronomist ang anumang diyagnosis.',
        'health_cta' => 'Tingnan ang kalusugan ng palay',
        'health_points' => [
            'Pag-upload ng larawang JPEG, PNG o WebP',
            'Paunang resulta: malusog o leaf blast',
            'Minamarkahan ang hindi tiyak na resulta kapag mababa sa 80% ang kumpiyansa',
            'Nakaugnay ang pagsusuri sa isang taniman',
        ],
        'records_eyebrow' => 'Tala ng sakahan · Pagmamapa at taniman',
        'records_title' => 'Subaybayan ang bawat lote at taniman.',
        'records_text' => 'Irehistro ang sakahan, iguhit ang hangganan sa grid na 20 metro, itala ang gawain, at itala ang gastos at ani mula pagtatanim hanggang pagkahinog.',
        'records_cta' => 'Tingnan ang tala ng sakahan',
        'records_points' => [
            'Hangganan ng sakahan at lote kasama ang sukat',
            'Taniman, gawain at yugto ng paglaki',
            'Tala ng gastos at ani',
            'Tala ng panahon ayon sa lokasyon ng sakahan',
        ],
    ],

    'showcase' => [
        'title' => 'Mas malapitang tingin sa PalAI.',
        'lead' => 'Tingnan ang mga screen na ginagamit ng magsasaka at samahan para masubaybayan ang bawat taniman.',
        'tabs_label' => 'Mga silip sa plataporma',
        'note' => 'Ang mga screen ay may sample na datos para sa paglalarawan.',
        'mapping' => [
            'tab' => 'Pagmamapa ng sakahan',
            'kicker' => 'Sakahan · Lote',
            'title' => 'Imapa ang bawat sakahan at lote',
            'text' => 'Ilagay ang coordinates ng sakahan, saka iguhit ang hangganan sa grid kung saan 20 metro ang bawat parisukat. Kinakalkula ng PalAI ang nakamapang sukat para tama ang tala ng lote at taniman.',
            'facts' => [
                ['label' => 'Sakahan', 'value' => 'Dela Cruz Farm · 3 lote'],
                ['label' => 'Nakamapang sukat', 'value' => '1.24 ha'],
                ['label' => 'Katayuan', 'value' => 'Beripikado ng samahan'],
            ],
            'legend_boundary' => 'Hangganan ng sakahan',
            'legend_grid' => 'Parisukat na 20 m',
        ],
        'disease' => [
            'tab' => 'Pagsusuri ng sakit',
            'kicker' => 'Kalusugan ng pananim',
            'title' => 'Ipasuri ang larawan ng dahon',
            'text' => 'Pumili ng taniman at mag-upload ng malinaw na larawan ng dahon. Magbibigay ang PalAI ng paunang resulta kasama ang kumpiyansa ng modelo, at minamarkahan ang hindi tiyak na resulta para malaman mo kung kailan dapat magtanong sa eksperto.',
            'facts' => [
                ['label' => 'Resulta', 'value' => 'Posibleng leaf blast'],
                ['label' => 'Kumpiyansa ng modelo', 'value' => '86.4%'],
                ['label' => 'Susunod na hakbang', 'value' => 'Ipakumpirma sa agronomist'],
            ],
            'disclaimer' => 'Maaaring mali ang pagsusuring ito ng AI. Ipakumpirma sa agronomist ang diyagnosis.',
        ],
        'weather' => [
            'tab' => 'Pagsubaybay sa panahon',
            'kicker' => 'Klima',
            'title' => 'Alamin ang kalagayan sa iyong sakahan',
            'text' => 'Pumili ng sakahan para makita ang pinakabagong temperatura sa lokasyon nito at kung kailan ito naitala. Regular itong ina-update, at ipinapakita ang huling alam na tala kung pansamantalang hindi available ang serbisyo.',
            'facts' => [
                ['label' => 'Sakahan', 'value' => 'Dela Cruz Farm'],
                ['label' => 'Temperatura', 'value' => '29.4 °C'],
                ['label' => 'Huling update', 'value' => 'Ngayon, 9:00 AM'],
            ],
        ],
        'reports' => [
            'tab' => 'Mga ulat ng sakahan',
            'kicker' => 'Mga ulat',
            'title' => 'Gawing malinaw na ulat ang iyong tala',
            'text' => 'Tingnan ang kabuuang bilang ng sakahan, gastos at ani ayon sa munisipalidad, saka mag-download ng CSV para ibahagi o itago.',
            'facts' => [
                ['label' => 'Sakahan', 'value' => '3'],
                ['label' => 'Gastos', 'value' => '₱48,350'],
                ['label' => 'Ani', 'value' => '6,420 kg'],
            ],
            'export' => 'I-download ang CSV',
        ],
    ],

    'how' => [
        'title' => 'Magsimula sa apat na madaling hakbang.',
        'lead' => 'I-set up ang sakahan nang isang beses, saka dagdagan ang tala habang umuusad ang taniman.',
        'step' => 'Hakbang',
        'steps' => [
            ['title' => 'Gumawa ng account bilang magsasaka', 'text' => 'Mag-sign up gamit ang pangalan at email, at piliin ang English, Filipino o Cebuano.'],
            ['title' => 'Irehistro at imapa ang sakahan', 'text' => 'Idagdag ang sakahan at mga lote, iguhit ang hangganan at ipasuri ito sa iyong samahan.'],
            ['title' => 'Itala ang gawain at bantayan ang kalusugan ng palay', 'text' => 'Itala ang pagtatanim, pag-aabono at iba pang gawain, at mag-upload ng larawan ng dahon para sa paunang pagsusuri.'],
            ['title' => 'Suriin ang pagtataya, gastos at ani', 'text' => 'Tingnan ang mga pagtataya, kabuuang gastos at ulat ng ani para maplano ang susunod na taniman.'],
        ],
    ],

    'audiences' => [
        'title' => 'Mas mahusay na suporta para sa bawat magsasaka at sa mga samahang naglilingkod sa kanila.',
        'lead' => 'Sa magsasaka ang kanilang tala. May kasangkapan ang mga samahan para magberipika ng sakahan, makipag-ugnayan sa kasapi at makita ang kabuuang larawan.',
        'farmers' => [
            'label' => 'Para sa magsasaka',
            'title' => 'Iyong sakahan, iyong tala',
            'text' => 'Itago ang buong kasaysayan ng bawat lote at taniman sa sarili mong account, kahit magbago ang iyong pagiging kasapi sa samahan.',
            'cta' => 'Gumawa ng account bilang magsasaka',
        ],
        'associations' => [
            'items' => [
                ['title' => 'Pamamahala ng kasapi', 'text' => 'Suriin ang mga kahilingan, saka aprubahan, suspindihin o tanggihan ang kasapi.', 'premium' => false],
                ['title' => 'Beripikasyon ng sakahan', 'text' => 'Beripikahin ang isinumiteng sakahan o ibalik ito kasama ang dahilan.', 'premium' => false],
                ['title' => 'Mga anunsyo', 'text' => 'Magpadala ng abiso sa lahat ng aktibong kasapi nang sabay-sabay.', 'premium' => true],
                ['title' => 'Ulat ng samahan', 'text' => 'Tingnan ang kabuuang sakahan, gastos at ani at mag-download ng CSV.', 'premium' => true],
            ],
            'premium' => 'Kailangan ng aktibong suskripsiyon',
            'note' => 'Magagamit ang mga anunsyo at ulat ng samahan habang may aktibong bayad na suskripsiyon ang samahan.',
            'cta' => 'Pag-sign in ng opisyal',
        ],
    ],

    'cta' => [
        'title' => 'Magsimulang Magsaka nang Mas Matalino gamit ang PalAI.',
        'lead' => 'Gumawa ng libreng account bilang magsasaka sa loob ng ilang minuto at ilagay ang susunod mong taniman sa iisang malinaw na tala.',
        'create' => 'Gumawa ng Account',
        'sign_in' => 'Mag-sign in',
    ],

    'footer' => [
        'about' => 'Tala ng sakahan, gabay sa kalusugan ng palay at mga kasangkapan ng samahan para sa mga magsasakang Pilipino.',
        'explore' => 'Tuklasin',
        'account' => 'Account',
        'language' => 'Wika',
        'copyright' => '© :year PalAI. Nakalaan ang lahat ng karapatan.',
        'disclaimer' => 'Paunang gabay lamang ang pagsusuri ng AI at maaaring mali. Laging ipakumpirma sa agronomist ang diyagnosis. Gumagamit ng halimbawang datos ang mga sample na screen.',
        'credits' => 'Mga larawan: Tom Fisk, Ariokh Thio, Lena Shekhovtsova, 慕思語 at Elgene Buhong sa Pexels.',
    ],
];
