<?php

return [
    'meta' => [
        'title' => 'PalAI · Smarter rice farming, from seed to harvest',
        'description' => 'PalAI helps Filipino rice farmers map farms, track crop seasons, record expenses and harvests, and get preliminary AI guidance on leaf photos, with tools for farmer associations.',
    ],

    'skip' => 'Skip to main content',
    'tagline' => 'Smart records for rice farming',
    'sample' => 'Illustrative preview · Sample data',
    'sample_short' => 'Sample data',
    'photo_note' => 'Photo · Rice field',

    'nav' => [
        'label' => 'Main navigation',
        'home' => 'Home',
        'features' => 'Features',
        'how' => 'How It Works',
        'associations' => 'For Associations',
        'sign_in' => 'Sign In',
        'get_started' => 'Get Started',
        'dashboard' => 'Go to Dashboard',
        'open_menu' => 'Open menu',
        'close_menu' => 'Close menu',
        'language' => 'Language',
        'change_language' => 'Change language',
    ],

    'hero' => [
        'title' => 'Smarter Rice Farming, From Seed to Harvest.',
        'lead' => 'PalAI helps rice farmers monitor crop health, manage farm activities, track expenses, and make informed decisions throughout every growing season.',
        'primary' => 'Get Started',
        'secondary' => 'Explore Features',
        'point_languages' => 'English, Filipino and Cebuano',
        'point_associations' => 'Built for farmers and associations',
        'image_alt' => 'Green rice paddies in a rural farming landscape',
        'leaf_alt' => 'Close-up of rice leaves and developing grain',
        'records_alt' => 'Flooded rice paddies arranged in plots',
        'phone_label' => 'Sample PalAI crop health screen showing a preliminary leaf assessment and a mapped farm boundary',
        'phone_farm' => 'North Plot · Tillering',
        'phone_result' => 'Possible leaf blast',
        'phone_confidence' => 'Model confidence',
        'phone_guidance' => 'Preliminary guidance. Confirm with an agronomist.',
        'phone_boundary' => 'Farm boundary',
        'phone_area' => 'Mapped area',
        'phone_verified' => 'Verified',
    ],

    'products' => [
        'title' => 'Two sides of the season. One connected farm record.',
        'lead' => 'Check a leaf photo for preliminary guidance, then keep mapping, activities, expenses and harvests in the same account.',
        'health_eyebrow' => 'Crop health · Farmer account',
        'health_title' => 'Start with the leaf in front of you.',
        'health_text' => 'Upload a rice-leaf photo for a crop season and review a preliminary assessment with the model’s confidence. Confirm any diagnosis with an agronomist.',
        'health_cta' => 'Explore crop health',
        'health_points' => [
            'Photo upload for JPEG, PNG or WebP',
            'Preliminary healthy or leaf blast result',
            'Uncertain results flagged below 80% confidence',
            'Assessment linked to a crop season',
        ],
        'records_eyebrow' => 'Farm records · Mapping and seasons',
        'records_title' => 'Keep every plot and season in view.',
        'records_text' => 'Register farms, trace boundaries on a 20-metre grid, log activities, and record expenses and harvests as the season moves from planting to maturity.',
        'records_cta' => 'Explore farm records',
        'records_points' => [
            'Farm and plot boundaries with mapped area',
            'Crop seasons, activities and growth stages',
            'Expense and harvest records',
            'Weather readings for each farm location',
        ],
    ],

    'showcase' => [
        'title' => 'A closer look at PalAI.',
        'lead' => 'Explore the screens farmers and associations use to keep each season on track.',
        'tabs_label' => 'Platform previews',
        'note' => 'Screens shown with sample data for illustration.',
        'mapping' => [
            'tab' => 'Farm mapping',
            'kicker' => 'Farms · Plots',
            'title' => 'Map every farm and plot',
            'text' => 'Set your farm’s coordinates, then trace its boundary on a grid where each square spans 20 metres. PalAI calculates the mapped area so plots and seasons stay accurate.',
            'facts' => [
                ['label' => 'Farm', 'value' => 'Dela Cruz Farm · 3 plots'],
                ['label' => 'Mapped area', 'value' => '1.24 ha'],
                ['label' => 'Review status', 'value' => 'Verified by association'],
            ],
            'legend_boundary' => 'Farm boundary',
            'legend_grid' => '20 m grid square',
        ],
        'disease' => [
            'tab' => 'Disease assessment',
            'kicker' => 'Crop health',
            'title' => 'Check a leaf photo',
            'text' => 'Choose a crop season and upload a clear leaf photo. PalAI returns a preliminary result with the model’s confidence, and flags uncertain results so you know when to ask an expert.',
            'facts' => [
                ['label' => 'Result', 'value' => 'Possible leaf blast'],
                ['label' => 'Model confidence', 'value' => '86.4%'],
                ['label' => 'Next step', 'value' => 'Confirm with an agronomist'],
            ],
            'disclaimer' => 'This AI assessment may be wrong. Ask an agronomist to confirm the diagnosis.',
        ],
        'weather' => [
            'tab' => 'Weather monitoring',
            'kicker' => 'Climate',
            'title' => 'Know the conditions on your farm',
            'text' => 'Select a farm to see the latest temperature for its location and when it was recorded. Readings are refreshed regularly, and the last known reading is shown if the service is briefly unavailable.',
            'facts' => [
                ['label' => 'Farm', 'value' => 'Dela Cruz Farm'],
                ['label' => 'Temperature', 'value' => '29.4 °C'],
                ['label' => 'Last updated', 'value' => 'Today, 9:00 AM'],
            ],
        ],
        'reports' => [
            'tab' => 'Farm reports',
            'kicker' => 'Reports',
            'title' => 'Turn records into clear reports',
            'text' => 'See totals for farms, expenses and harvests grouped by municipality, then download a CSV file to share or keep for your records.',
            'facts' => [
                ['label' => 'Farms', 'value' => '3'],
                ['label' => 'Expenses', 'value' => '₱48,350'],
                ['label' => 'Harvest', 'value' => '6,420 kg'],
            ],
            'export' => 'Download CSV',
        ],
    ],

    'how' => [
        'title' => 'Get started in four simple steps.',
        'lead' => 'Set up your farm once, then keep adding to your record as the season moves along.',
        'step' => 'Step',
        'steps' => [
            ['title' => 'Create a farmer account', 'text' => 'Sign up with your name and email, and choose English, Filipino or Cebuano.'],
            ['title' => 'Register and map a farm', 'text' => 'Add your farm and plots, trace the boundary and submit it to your association for verification.'],
            ['title' => 'Record activities and monitor crop health', 'text' => 'Log planting, fertilizing and other activities, and upload leaf photos for a preliminary assessment.'],
            ['title' => 'Review insights, expenses and harvests', 'text' => 'Check estimates, expense totals and harvest reports to plan your next season.'],
        ],
    ],

    'audiences' => [
        'title' => 'Better support for every farmer and the groups that serve them.',
        'lead' => 'Farmers keep ownership of their records. Associations get the tools to verify farms, reach members and see the bigger picture.',
        'farmers' => [
            'label' => 'For farmers',
            'title' => 'Your farm, your records',
            'text' => 'Keep a complete history of every plot and season in your own account, even if your association membership changes.',
            'cta' => 'Create a farmer account',
        ],
        'associations' => [
            'items' => [
                ['title' => 'Membership management', 'text' => 'Review requests, then approve, suspend or decline members.', 'premium' => false],
                ['title' => 'Farm verification', 'text' => 'Verify submitted farms or return them with a reason.', 'premium' => false],
                ['title' => 'Announcements', 'text' => 'Send notices to all active members at once.', 'premium' => true],
                ['title' => 'Association reports', 'text' => 'See farm, expense and harvest totals and download CSV files.', 'premium' => true],
            ],
            'premium' => 'Requires an active subscription',
            'note' => 'Announcements and association reports are available while the association has an active paid subscription period.',
            'cta' => 'Officer sign in',
        ],
    ],

    'cta' => [
        'title' => 'Start Growing Smarter with PalAI.',
        'lead' => 'Create your free farmer account in a few minutes and bring your next season into one clear record.',
        'create' => 'Create Account',
        'sign_in' => 'Sign In',
    ],

    'footer' => [
        'about' => 'Farm records, crop health guidance and association tools for Filipino rice farmers.',
        'explore' => 'Explore',
        'account' => 'Account',
        'language' => 'Language',
        'copyright' => '© :year PalAI. All rights reserved.',
        'disclaimer' => 'AI assessments are preliminary guidance and may be wrong. Always confirm a diagnosis with an agronomist. Sample screens use illustrative data.',
        'credits' => 'Photos: Tom Fisk, Ariokh Thio, Lena Shekhovtsova, 慕思語 and Elgene Buhong on Pexels.',
    ],
];
