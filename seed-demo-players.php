<?php
/**
 * Seed the remaining Faast phase 6 demo player profiles.
 *
 * Usage:
 *   wp eval-file seed-demo-players.php --dry-run
 *   wp eval-file seed-demo-players.php
 *
 * The script only touches players whose spp_demo_seed meta is
 * faast-phase6-demo-v1, and always skips player 53 (the reference profile).
 * Existing sport, position, school, location, height, graduation year,
 * publish status, password, and any non-empty profile fields are preserved.
 */

if (!defined('ABSPATH')) {
    exit(1);
}

$dry_run = (bool) array_intersect(['--dry-run', 'dry-run'], isset($args) && is_array($args) ? $args : []);
$seed_key = 'faast-phase6-demo-v1';
$reference_id = 53;
$media_root = 'C:/Users/india/AppData/Local/Temp/opencode/faast-media';

$jerseys = [
    54 => '007', 55 => '011', 56 => '018', 57 => '021', 58 => '023', 59 => '027',
    60 => '033', 61 => '036', 62 => '041', 63 => '045', 64 => '049', 65 => '052',
    66 => '056', 67 => '063', 68 => '071', 69 => '009', 70 => '008', 71 => '004',
    72 => '001', 73 => '003', 74 => '012', 75 => '024', 76 => '032', 77 => '077',
    78 => '081',
];

$sports = [
    'Cricket' => [
        'gallery_key' => 'cricket',
        'gallery_count' => 6,
        'club' => 'Grayridge Prep Cricket Academy',
        'levels' => 'State age-group, National school championships',
    ],
    'Football' => [
        'gallery_key' => 'football',
        'gallery_count' => 6,
        'club' => 'Cedarfield Academy FC',
        'levels' => 'State youth league, National school championships',
    ],
    'Basketball' => [
        'gallery_key' => 'basketball',
        'gallery_count' => 6,
        'club' => 'Eastmere College Basketball',
        'levels' => 'State school league, National school championships',
    ],
];

$profiles = [
    54 => [
        'summary' => 'All-rounder who bowls tidy off-spin and bats through the middle order.',
        'secondary' => 'Right-arm off spin',
        'dominant' => 'right',
        'weight' => '61.5',
        'gpa' => '3.8 / 4.0',
        'bio' => "Mira Ashcombe is a two-way cricketer from Pune who has grown into Grayridge Prep's most reliable middle-order option. She reads the game early and is equally comfortable rebuilding an innings or accelerating in the final five overs.\n\nHer off-spin has become a genuine wicket-taking weapon on dry surfaces, and coaches point to her control of length under pressure. Away from the field she mentors younger players in the academy's weekend programme and is targeting a state age-group call-up.",
        'awards' => [
            'Player of the Tournament - Inter-School T20 Cup 2025',
            'Best All-Rounder - Grayridge Prep Sports Awards 2025',
            'Academic Merit - Grade 10 Honours 2025',
        ],
    ],
    55 => [
        'summary' => 'Right-arm pace bowler who attacks the new ball and hits the deck hard.',
        'secondary' => 'Right-arm fast-medium',
        'dominant' => 'right',
        'weight' => '78.0',
        'gpa' => '3.6 / 4.0',
        'bio' => "Dev Cedarbrook is a rangy right-arm pace bowler from Mumbai who attacks the top of off stump and extracts awkward bounce. His new-ball spell sets the tone, and he has added a reliable yorker for the death overs.\n\nA capable lower-order hitter, Dev works hard on his run-up and landing position. He is aiming for a state U-19 trial and spends his free time studying footage of fast bowlers.",
        'awards' => [
            'Leading Wicket-Taker - Mumbai District U-19 League 2025',
            "Player of the Match - Grayridge Prep vs St. Anne's 2025",
            'Fitness Testing Champion - Grayridge Prep 2024',
        ],
    ],
    56 => [
        'summary' => 'Quick-handed wicketkeeper and busy middle-order batter.',
        'secondary' => 'Middle-order batter',
        'dominant' => 'right',
        'weight' => '56.0',
        'gpa' => '3.9 / 4.0',
        'bio' => "Tara Windmere is a compact wicketkeeper from Chennai whose glovework is quick and clean. She stands up to the medium pacers, reads spin well, and has a strong direct-hit throw from behind the stumps.\n\nBatting in the middle order, Tara is a busy runner who rotates strike and finds boundaries square of the wicket. She captains her school's junior side and is known for calm decision-making.",
        'awards' => [
            'Best Wicketkeeper - Chennai Schools T20 2025',
            'Player of the Match - Grayridge Prep vs Marina Academy 2025',
            'Junior Captain - Grayridge Prep Cricket 2024-25',
        ],
    ],
    57 => [
        'summary' => 'Left-arm spinner known for drift, control, and a well-disguised arm ball.',
        'secondary' => 'Left-arm orthodox',
        'dominant' => 'right',
        'weight' => '68.0',
        'gpa' => '3.7 / 4.0',
        'bio' => "Neel Brightfern is a left-arm spinner from Pune who relies on drift, change of pace, and a well-disguised arm ball. He bowls long spells without losing control and is comfortable attacking the stumps in T20 cricket.\n\nNeel is a thoughtful lower-order batter who can chip in with useful runs. He tracks his deliveries in a training diary and wants to build a reputation as a bowler who thrives in the middle overs.",
        'awards' => [
            'Most Economical Bowler - Pune U-19 Championship 2025',
            'Player of the Match - Grayridge Prep vs Deccan Colts 2024',
            'Spin Bowling Prize - Grayridge Prep Academy 2024',
        ],
    ],
    58 => [
        'summary' => 'Compact opening batter with a strong cover drive and a calm temperament.',
        'secondary' => 'Right-handed top order',
        'dominant' => 'right',
        'weight' => '64.0',
        'gpa' => '3.8 / 4.0',
        'bio' => "Isha Northwick is an opening batter from Mumbai with a compact technique and a wide range of scoring options. She is strong through the covers, punishes anything short, and has the temperament to bat deep into an innings.\n\nIsha also keeps wicket in practice and brings that awareness to her running between the wickets. She is targeting a place in the state U-19 squad and mentors younger batters at her academy.",
        'awards' => [
            'Leading Run-Scorer - Mumbai Schools League 2025',
            'Player of the Tournament - Grayridge Prep Invitational 2024',
            'Academic Excellence - Grade 10 2025',
        ],
    ],
    59 => [
        'summary' => 'Wholehearted seamer who swings the new ball and bowls the tough overs.',
        'secondary' => 'Right-arm fast',
        'dominant' => 'right',
        'weight' => '76.0',
        'gpa' => '3.5 / 4.0',
        'bio' => "Kabir Alderley is a wholehearted right-arm seamer from Chennai who swings the ball both ways with the new ball. He runs in hard, hits the pitch, and has developed a sharp bouncer for the middle overs.\n\nKabir is a competitive lower-order batter who enjoys the challenge of late-innings hitting. Coaches praise his work ethic and his willingness to bowl the difficult overs.",
        'awards' => [
            'Leading Wicket-Taker - Chennai Schools Championship 2025',
            'Player of the Match - Grayridge Prep vs Coastal CC 2025',
            'Most Improved Player - Grayridge Prep 2024',
        ],
    ],
    60 => [
        'summary' => 'Seam-bowling all-rounder with composure in close matches.',
        'secondary' => 'Right-arm medium',
        'dominant' => 'left',
        'weight' => '63.0',
        'gpa' => '3.9 / 4.0',
        'bio' => "Anya Silverfen is a seam-bowling all-rounder from Pune who contributes in every phase of the game. She bowls a heavy ball, fields aggressively in the ring, and bats with a clear plan in the middle order.\n\nAnya's biggest strength is her composure in close matches. She has captained her age-group side and is working on expanding her range against spin.",
        'awards' => [
            'Best All-Rounder - Pune Schools League 2025',
            'Player of the Match - Grayridge Prep vs Hillside 2025',
            'Leadership Award - Grayridge Prep 2024',
        ],
    ],
    61 => [
        'summary' => 'Fast-handed wicketkeeper-batter and reliable middle-order finisher.',
        'secondary' => 'Middle-order batter',
        'dominant' => 'right',
        'weight' => '72.0',
        'gpa' => '3.6 / 4.0',
        'bio' => "Rian Holloway is a wicketkeeper-batter from Delhi with fast hands and an excellent eye for the ball. He keeps tidy against both pace and spin and is a reliable finisher in the middle order.\n\nRian's leadership and game sense have made him a central figure in the Grayridge Prep setup. He is focused on improving his footwork against quality spin.",
        'awards' => [
            'Best Wicketkeeper - Delhi Schools T20 2025',
            'Leading Run-Scorer - Grayridge Prep Inter-House 2024',
            'Player of the Match - Grayridge Prep vs Capital Academy 2025',
        ],
    ],
    62 => [
        'summary' => 'Leg-spinner with genuine rip and smart changes of pace.',
        'secondary' => 'Right-arm leg spin',
        'dominant' => 'right',
        'weight' => '58.5',
        'gpa' => '3.9 / 4.0',
        'bio' => "Nila Hawthorne is a leg-spinner from Pune who gives the ball a real rip and varies her pace intelligently. She is not afraid to flight the ball and sets up batters with subtle changes of angle.\n\nNila is a determined lower-order batter and an outstanding fielder at point. She is studying video of international leg-spinners to sharpen her variations.",
        'awards' => [
            'Leading Wicket-Taker - Pune Girls U-19 League 2025',
            'Best Spin Bowler - Grayridge Prep Sports Awards 2025',
            'Academic Merit - Grade 10 2025',
        ],
    ],
    63 => [
        'summary' => 'Patient opening batter who accelerates once set.',
        'secondary' => 'Right-handed top order',
        'dominant' => 'right',
        'weight' => '74.0',
        'gpa' => '3.7 / 4.0',
        'bio' => "Arin Rosefield is an opening batter from Mumbai who combines patience with the ability to accelerate. He leaves well outside off, punishes overpitched deliveries, and is strong off his legs.\n\nArin has captained his school side and takes pride in his preparation. He is working on his short-ball game and wants to convert more starts into big scores.",
        'awards' => [
            'Leading Run-Scorer - Mumbai U-19 Championship 2025',
            'Player of the Tournament - Grayridge Prep Invitational 2025',
            "Captain's Award - Grayridge Prep 2024",
        ],
    ],
    64 => [
        'summary' => 'Left-arm spin-bowling all-rounder with a sharp cricket brain.',
        'secondary' => 'Left-arm orthodox',
        'dominant' => 'left',
        'weight' => '60.0',
        'gpa' => '4.0 / 4.0',
        'bio' => "Sia Finchmere is a left-arm spin-bowling all-rounder from Delhi with a sharp cricket brain. She builds pressure through accurate spells and bats with intent in the lower middle order.\n\nSia is a lively fielder and a vocal team-mate. She is focused on adding power to her hitting and earning representative honours.",
        'awards' => [
            'Best All-Rounder - Delhi Schools League 2025',
            'Player of the Match - Grayridge Prep vs Ridgeview 2025',
            'Community Coaching Award - Grayridge Prep 2024',
        ],
    ],
    65 => [
        'summary' => 'Express seamer with late swing and a competitive edge.',
        'secondary' => 'Right-arm fast',
        'dominant' => 'right',
        'weight' => '77.0',
        'gpa' => '3.4 / 4.0',
        'bio' => "Jai Brookwell is a fast bowler from Chennai who bowls with genuine pace and aggression. He hits the deck hard, swings the ball late, and is at his best when given the new ball.\n\nJai is a clean striker of the ball lower down the order. He is working on consistency and on staying calm when batters attack him.",
        'awards' => [
            'Fastest Bowler - Chennai Schools Championship 2025',
            'Leading Wicket-Taker - Grayridge Prep Inter-House 2024',
            'Player of the Match - Grayridge Prep vs Marina Academy 2025',
        ],
    ],
    66 => [
        'summary' => 'Sharp wicketkeeper and positive top-order batter.',
        'secondary' => 'Top-order batter',
        'dominant' => 'right',
        'weight' => '62.0',
        'gpa' => '3.8 / 4.0',
        'bio' => "Leena Flintwood is a wicketkeeper from Pune with a sharp eye and quick reflexes. She is excellent standing back to pace and has the footwork to keep to spin on turning tracks.\n\nLeena bats in the top order for her school and is known for her positive intent. She is working on her glovework and her communication with bowlers.",
        'awards' => [
            'Best Wicketkeeper - Pune Schools T20 2025',
            'Player of the Match - Grayridge Prep vs Hillside 2024',
            'Fielding Award - Grayridge Prep 2025',
        ],
    ],
    67 => [
        'summary' => 'Accurate off-spinner who bowls well in any phase.',
        'secondary' => 'Right-arm off spin',
        'dominant' => 'right',
        'weight' => '70.0',
        'gpa' => '3.7 / 4.0',
        'bio' => "Ravi Stonevale is an off-spinner from Mumbai who bowls with a high arm and subtle changes of pace. He can bowl in the powerplay or hold an end through the middle overs.\n\nRavi is a handy lower-order batter and a safe catcher. He is focused on developing a quicker delivery without losing his accuracy.",
        'awards' => [
            'Best Spin Bowler - Mumbai Schools League 2025',
            'Most Economical Bowler - Grayridge Prep Invitational 2024',
            'Academic Merit - Grade 11 2025',
        ],
    ],
    68 => [
        'summary' => 'Fast-scoring opening batter with a compact technique.',
        'secondary' => 'Right-handed top order',
        'dominant' => 'right',
        'weight' => '59.0',
        'gpa' => '4.0 / 4.0',
        'bio' => "Esha Swiftbrook is an opening batter from Delhi with a compact base and fast hands. She scores quickly through the off side and is comfortable against both pace and spin.\n\nEsha is a sharp fielder and a calm presence at the top of the order. She is targeting a state U-19 spot and is working on her game against the short ball.",
        'awards' => [
            'Leading Run-Scorer - Delhi Girls U-19 League 2025',
            'Player of the Tournament - Grayridge Prep Invitational 2024',
            'Leadership Award - Grayridge Prep 2025',
        ],
    ],
    69 => [
        'summary' => 'Mobile forward with sharp movement and first-time finishing.',
        'secondary' => 'Right wing',
        'dominant' => 'left',
        'weight' => '62.0',
        'gpa' => '3.7 / 4.0',
        'bio' => "Zoya Emberfield is a mobile forward from Goa who plays on the shoulder of the last defender. Her movement in the box and first-time finishing have made her Cedarfield Academy's leading scorer in the district youth league.\n\nZoya also presses aggressively from the front, setting the tone for the team's high line. She is working on her weaker left foot and helps run the academy's junior skills clinic.",
        'awards' => [
            'Golden Boot - Goa District Youth League 2025',
            'Player of the Tournament - Cedarfield Invitational 2025',
            'Most Improved Forward - Cedarfield Academy 2024',
        ],
    ],
    70 => [
        'summary' => 'Deep-lying midfielder who sets the tempo and breaks lines.',
        'secondary' => 'Central midfield',
        'dominant' => 'right',
        'weight' => '68.0',
        'gpa' => '3.8 / 4.0',
        'bio' => "Arav Mosscrest is a deep-lying midfielder from Pune who sets the tempo with his range of passing. He receives well under pressure, switches play quickly, and is always available for a team-mate.\n\nArav is a disciplined defender who reads danger early. He is working on arriving in the box later to add goals to his game.",
        'awards' => [
            'Best Midfielder - Pune Youth League 2025',
            'Player of the Match - Cedarfield Academy vs Riverside 2025',
            'Leadership Award - Cedarfield Academy 2024',
        ],
    ],
    71 => [
        'summary' => 'Composed centre-back who reads danger and leads the back line.',
        'secondary' => 'Centre-back',
        'dominant' => 'right',
        'weight' => '66.0',
        'gpa' => '3.9 / 4.0',
        'bio' => "Nora Willowden is a composed centre-back from Mumbai who reads the game well and defends the penalty area with authority. She is strong in the air and calm in possession.\n\nNora leads the back line and communicates constantly. She is working on her distribution under pressure and on stepping into midfield when the team has the ball.",
        'awards' => [
            'Best Defender - Mumbai Youth League 2025',
            'Player of the Match - Cedarfield Academy vs Harbour FC 2024',
            "Captain's Award - Cedarfield Academy 2025",
        ],
    ],
    72 => [
        'summary' => 'Commanding goalkeeper with quick reactions and good distribution.',
        'secondary' => 'Goalkeeper',
        'dominant' => 'right',
        'weight' => '78.0',
        'gpa' => '3.6 / 4.0',
        'bio' => "Ilan Quillridge is a goalkeeper from Goa with quick reactions and a commanding presence. He is brave in one-on-one situations and distributes accurately with both feet.\n\nIlan studies strikers' movement patterns and takes pride in organising his defence. He is working on his starting position for crosses and long-range shots.",
        'awards' => [
            'Golden Glove - Goa District Youth League 2025',
            'Best Goalkeeper - Cedarfield Invitational 2024',
            'Community Coaching Award - Cedarfield Academy 2025',
        ],
    ],
    73 => [
        'summary' => 'Pace-and-control point guard who sets the tone on both ends.',
        'secondary' => 'Combo guard',
        'dominant' => 'right',
        'weight' => '64.0',
        'gpa' => '3.9 / 4.0',
        'bio' => "Dia Westbrook is a point guard from Bengaluru who plays with pace and control. She pushes the ball in transition, finds open team-mates early, and is a tenacious on-ball defender.\n\nDia is a vocal leader who sets the defensive tone for Eastmere College. She is working on her pull-up jumper and on managing late-game situations.",
        'awards' => [
            'All-Tournament Team - Bengaluru School League 2025',
            'Best Defensive Player - Eastmere College 2025',
            'Leadership Award - Eastmere College 2024',
        ],
    ],
    74 => [
        'summary' => 'Perimeter scorer with a quick release and deep range.',
        'secondary' => 'Small forward',
        'dominant' => 'left',
        'weight' => '78.0',
        'gpa' => '3.7 / 4.0',
        'bio' => "Zain Cindervale is a shooting guard from Pune with a quick release and deep range. He moves well without the ball and is comfortable creating off the dribble when the defence closes out.\n\nZain is a competitive rebounder for his position and a willing passer. He is focusing on his mid-range game and on defending bigger guards.",
        'awards' => [
            'Leading Scorer - Pune School League 2025',
            'Three-Point Champion - Eastmere Invitational 2024',
            'Player of the Match - Eastmere College vs Northside 2025',
        ],
    ],
    75 => [
        'summary' => 'Physical power forward who controls the paint and the glass.',
        'secondary' => 'Centre',
        'dominant' => 'right',
        'weight' => '75.0',
        'gpa' => '3.8 / 4.0',
        'bio' => "Rhea Oakmore is a power forward from Chennai who controls the paint with her rebounding and physical play. She runs the floor hard and sets solid screens for her guards.\n\nRhea has a dependable mid-range jumper and is improving her finishing with either hand. She is a vocal leader and takes pride in her defensive rotations.",
        'awards' => [
            'Rebounding Champion - Chennai School League 2025',
            'Best Post Player - Eastmere College 2025',
            'Academic Merit - Grade 11 2024',
        ],
    ],
    76 => [
        'summary' => 'Rim-protecting centre with strong hands and a reliable finish.',
        'secondary' => 'Power forward',
        'dominant' => 'right',
        'weight' => '92.0',
        'gpa' => '3.5 / 4.0',
        'bio' => "Naveen Starling is a centre from Bengaluru who protects the rim and owns the defensive glass. He is a strong screener, a reliable finisher around the basket, and runs the floor well for his size.\n\nNaveen is working on his footwork and short-roll passing. He brings energy and accountability to the Eastmere College programme.",
        'awards' => [
            'Defensive Player of the Year - Bengaluru School League 2025',
            'All-Tournament Team - Eastmere Invitational 2024',
            'Most Improved Player - Eastmere College 2025',
        ],
    ],
    77 => [
        'summary' => 'Seam-bowling all-rounder who contributes in every phase.',
        'secondary' => 'Right-arm medium',
        'dominant' => 'right',
        'weight' => '64.0',
        'gpa' => '3.9 / 4.0',
        'bio' => "Pia Duskmere is a seam-bowling all-rounder from Pune who bowls with control and bats with surprising power. She hits the deck hard, moves the ball off the seam, and is a reliable fielder.\n\nPia is a calm finisher who understands match situations. She is working on her death bowling and on becoming a more consistent boundary hitter.",
        'awards' => [
            'Best All-Rounder - Pune Schools League 2025',
            'Player of the Match - Grayridge Prep vs Deccan Colts 2025',
            'Academic Excellence - Grade 10 2025',
        ],
    ],
    78 => [
        'summary' => 'Left-handed batting all-rounder with a patient approach and part-time leg spin.',
        'secondary' => 'Right-arm leg spin',
        'dominant' => 'left',
        'weight' => '73.0',
        'gpa' => '3.7 / 4.0',
        'bio' => "Teo Rainwood is a left-handed batting all-rounder from Pune with a patient approach and a strong pull shot. He bowls part-time leg spin and has a knack for breaking partnerships.\n\nTeo is a thoughtful cricketer who plans his innings around the conditions. He is working on his running between the wickets and on his consistency with the ball.",
        'awards' => [
            'Best All-Rounder - Pune Schools League 2025',
            'Player of the Match - Grayridge Prep vs Hillside 2024',
            'Sportsmanship Award - Grayridge Prep 2025',
        ],
    ],
];

function spp_demo_var(int $id, int $row, int $salt, int $min, int $span): int {
    return $min + (($id * $salt + $row * 17 + 7) % $span);
}

function spp_demo_stats(string $sport, string $position, int $id): array {
    if ($sport === 'Cricket') {
        $competitions = [
            ['2025-26', 'Inter-School T20 Cup'],
            ['2024-25', 'State U-19 Championship'],
            ['2023-24', 'Faast Winter Invitational'],
        ];
        $rows = [];
        foreach ($competitions as $i => [$season, $competition]) {
            $matches = max(6, spp_demo_var($id, $i, 3, 10, 6));
            $runs = 0;
            $wickets = 0;
            switch ($position) {
                case 'Opening Batter':
                    $runs = spp_demo_var($id, $i, 37, 340, 280);
                    $wickets = spp_demo_var($id, $i, 11, 0, 3);
                    break;
                case 'All-Rounder':
                    $runs = spp_demo_var($id, $i, 29, 190, 240);
                    $wickets = spp_demo_var($id, $i, 13, 7, 14);
                    break;
                case 'Wicketkeeper':
                    $runs = spp_demo_var($id, $i, 31, 230, 260);
                    $wickets = spp_demo_var($id, $i, 5, 0, 2);
                    break;
                case 'Pace Bowler':
                    $runs = spp_demo_var($id, $i, 17, 40, 130);
                    $wickets = spp_demo_var($id, $i, 19, 12, 15);
                    break;
                case 'Spin Bowler':
                    $runs = spp_demo_var($id, $i, 23, 70, 160);
                    $wickets = spp_demo_var($id, $i, 15, 14, 16);
                    break;
            }
            $rows[] = [
                'sport' => 'cricket',
                'season' => $season,
                'competition' => $competition,
                'metrics' => ['matches' => $matches, 'runs' => $runs, 'wickets' => $wickets],
            ];
        }
        return $rows;
    }

    if ($sport === 'Football') {
        $competitions = [
            ['2025-26', 'District Youth League'],
            ['2024-25', 'State Schools Championship'],
            ['2023-24', 'Faast Winter Invitational'],
        ];
        $rows = [];
        foreach ($competitions as $i => [$season, $competition]) {
            $appearances = spp_demo_var($id, $i, 3, 14, 9);
            $goals = 0;
            $assists = 0;
            switch ($position) {
                case 'Forward':
                    $goals = spp_demo_var($id, $i, 23, 8, 11);
                    $assists = spp_demo_var($id, $i, 7, 2, 7);
                    break;
                case 'Midfielder':
                    $goals = spp_demo_var($id, $i, 13, 2, 7);
                    $assists = spp_demo_var($id, $i, 19, 5, 10);
                    break;
                case 'Defender':
                    $goals = spp_demo_var($id, $i, 5, 0, 3);
                    $assists = spp_demo_var($id, $i, 11, 1, 5);
                    break;
                case 'Goalkeeper':
                    $goals = 0;
                    $assists = spp_demo_var($id, $i, 7, 0, 2);
                    break;
            }
            $rows[] = [
                'sport' => 'football',
                'season' => $season,
                'competition' => $competition,
                'metrics' => ['appearances' => $appearances, 'goals' => $goals, 'assists' => $assists],
            ];
        }
        return $rows;
    }

    // Basketball.
    $competitions = [
        ['2025-26', 'City School League'],
        ['2024-25', 'State U-19 Championship'],
        ['2023-24', 'Faast Winter Invitational'],
    ];
    $rows = [];
    foreach ($competitions as $i => [$season, $competition]) {
        $games = spp_demo_var($id, $i, 3, 14, 9);
        $points = 0;
        $rebounds = 0;
        $assists = 0;
        $steals = 0;
        switch ($position) {
            case 'Point Guard':
                $points = spp_demo_var($id, $i, 41, 120, 170);
                $rebounds = spp_demo_var($id, $i, 11, 35, 60);
                $assists = spp_demo_var($id, $i, 29, 65, 90);
                $steals = spp_demo_var($id, $i, 7, 22, 30);
                break;
            case 'Shooting Guard':
                $points = spp_demo_var($id, $i, 43, 170, 200);
                $rebounds = spp_demo_var($id, $i, 13, 35, 70);
                $assists = spp_demo_var($id, $i, 23, 25, 60);
                $steals = spp_demo_var($id, $i, 7, 18, 28);
                break;
            case 'Power Forward':
                $points = spp_demo_var($id, $i, 37, 130, 180);
                $rebounds = spp_demo_var($id, $i, 17, 85, 105);
                $assists = spp_demo_var($id, $i, 19, 18, 45);
                $steals = spp_demo_var($id, $i, 5, 12, 25);
                break;
            case 'Center':
                $points = spp_demo_var($id, $i, 31, 120, 150);
                $rebounds = spp_demo_var($id, $i, 19, 105, 115);
                $assists = spp_demo_var($id, $i, 13, 12, 35);
                $steals = spp_demo_var($id, $i, 5, 8, 22);
                break;
        }
        $rows[] = [
            'sport' => 'basketball',
            'season' => $season,
            'competition' => $competition,
            'metrics' => [
                'games' => $games,
                'points' => $points,
                'rebounds' => $rebounds,
                'assists' => $assists,
                'steals' => $steals,
            ],
        ];
    }
    return $rows;
}

function spp_demo_athletic_notes(string $sport, array $stats, int $id): string {
    $first = $stats[0] ?? null;
    if (!$first) {
        return '';
    }
    $season = $first['season'];
    $m = $first['metrics'];
    if ($sport === 'Cricket') {
        return sprintf(
            "%s: %d matches, %d runs, %d wickets\nTesting: 20m sprint %.2fs, vertical jump %dcm",
            $season,
            $m['matches'],
            $m['runs'],
            $m['wickets'],
            3.20 + (($id % 7) / 20),
            spp_demo_var($id, 0, 5, 42, 14)
        );
    }
    if ($sport === 'Football') {
        return sprintf(
            "%s: %d appearances, %d goals, %d assists\nTesting: 30m sprint %.2fs, vertical jump %dcm",
            $season,
            $m['appearances'],
            $m['goals'],
            $m['assists'],
            3.90 + (($id % 7) / 20),
            spp_demo_var($id, 0, 5, 48, 13)
        );
    }
    return sprintf(
        "%s: %d games, %d points, %d rebounds, %d assists\nTesting: vertical jump %dcm, lane agility %.2fs",
        $season,
        $m['games'],
        $m['points'],
        $m['rebounds'],
        $m['assists'],
        spp_demo_var($id, 0, 5, 55, 18),
        11.30 + (($id % 9) / 10)
    );
}

function spp_demo_attachment(string $key, string $source, string $title, string $alt, string $description, bool $dry_run) {
    $existing = get_posts([
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'posts_per_page' => 1,
        'fields' => 'ids',
        'meta_key' => '_spp_demo_asset',
        'meta_value' => $key,
    ]);
    if ($existing) {
        $file = get_attached_file((int) $existing[0]);
        if ($file && file_exists($file)) {
            return (int) $existing[0];
        }
    }
    if ($dry_run) {
        return 0;
    }
    if (!is_readable($source)) {
        return new WP_Error('spp_demo_missing_source', 'Missing source file: ' . $source);
    }
    $contents = file_get_contents($source);
    if ($contents === false) {
        return new WP_Error('spp_demo_read_failed', 'Could not read source file: ' . $source);
    }
    $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
    $filename = 'faast-demo-' . $key . '.' . $extension;
    $upload = wp_upload_bits($filename, null, $contents);
    if (!empty($upload['error'])) {
        return new WP_Error('spp_demo_upload_failed', $upload['error']);
    }
    $type = wp_check_filetype($upload['file']);
    $attachment_id = wp_insert_attachment([
        'post_mime_type' => $type['type'] ?: 'application/octet-stream',
        'post_title' => $title,
        'post_content' => $description,
        'post_excerpt' => $description,
        'post_status' => 'inherit',
    ], $upload['file']);
    if (is_wp_error($attachment_id) || !$attachment_id) {
        return new WP_Error('spp_demo_attachment_failed', 'Could not create attachment for ' . $key);
    }
    require_once ABSPATH . 'wp-admin/includes/image.php';
    wp_update_attachment_metadata($attachment_id, wp_generate_attachment_metadata($attachment_id, $upload['file']));
    update_post_meta($attachment_id, '_spp_demo_asset', $key);
    update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt);
    return (int) $attachment_id;
}

function spp_demo_fill(int $post_id, string $key, $value): bool {
    $previous = get_post_meta($post_id, $key, true);
    if (is_string($previous) && trim($previous) !== '') {
        return false;
    }
    if (is_array($previous) && $previous) {
        return false;
    }
    update_post_meta($post_id, $key, wp_slash($value));
    return true;
}

$target_ids = get_posts([
    'post_type' => 'player',
    'post_status' => 'any',
    'posts_per_page' => -1,
    'fields' => 'ids',
    'meta_key' => 'spp_demo_seed',
    'meta_value' => $seed_key,
    'orderby' => 'ID',
    'order' => 'ASC',
]);
$target_ids = array_values(array_filter(array_map('intval', $target_ids), static fn (int $id): bool => $id !== $reference_id));

$sport_counts = [];
foreach ($target_ids as $id) {
    $sport = (string) SPP_Player_Profile::get($id, 'sport');
    $sport_counts[$sport] = ($sport_counts[$sport] ?? 0) + 1;
}
ksort($sport_counts);

WP_CLI::log(sprintf('Mode: %s', $dry_run ? 'DRY RUN' : 'APPLY'));
WP_CLI::log(sprintf('Demo seed: %s', $seed_key));
WP_CLI::log(sprintf('Targets: %d (reference player %d excluded)', count($target_ids), $reference_id));
foreach ($sport_counts as $sport => $count) {
    WP_CLI::log(sprintf('  %s: %d', $sport, $count));
}

if (count($target_ids) !== 25) {
    WP_CLI::error(sprintf('Expected 25 targets, found %d. Aborting.', count($target_ids)));
}

// Sanity check that the media pack is complete before any writes.
$media_problems = [];
foreach ($target_ids as $id) {
    foreach (['portrait', 'cover'] as $kind) {
        $file = $media_root . '/players/' . $id . '-' . $kind . '.jpg';
        if (!is_readable($file)) {
            $media_problems[] = $file;
        }
    }
    $video = $media_root . '/videos/' . $id . '-highlight.mp4';
    if (!is_readable($video)) {
        $media_problems[] = $video;
    }
}
foreach ($sports as $sport) {
    for ($i = 1; $i <= $sport['gallery_count']; $i++) {
        $file = $media_root . '/gallery/' . $sport['gallery_key'] . '-' . $i . '.jpg';
        if (!is_readable($file)) {
            $media_problems[] = $file;
        }
    }
}
if ($media_problems) {
    WP_CLI::error("Media pack is incomplete:\n" . implode("\n", $media_problems));
}

$gallery_ids = [];
if (!$dry_run) {
    foreach ($sports as $sport => $config) {
        for ($i = 1; $i <= $config['gallery_count']; $i++) {
            $key = 'gallery-' . $config['gallery_key'] . '-' . $i;
            $source = $media_root . '/gallery/' . $config['gallery_key'] . '-' . $i . '.jpg';
            $credit = $sport === 'Cricket'
                ? 'Illustrative cricket photo from the Faast demo media pack.'
                : ($config['gallery_key'] === 'football'
                    ? 'Illustrative football photo - Wikimedia Commons (CC BY 2.0 / CC BY-SA 3.0 / CC BY-SA 4.0).'
                    : 'Illustrative basketball photo - Wikimedia Commons, Michael Barera, CC BY-SA 4.0.');
            $attachment = spp_demo_attachment(
                $key,
                $source,
                sprintf('Faast demo %s action %d', $config['gallery_key'], $i),
                sprintf('Illustrative %s action photo %d', strtolower($sport), $i),
                $credit,
                $dry_run
            );
            if (is_wp_error($attachment)) {
                WP_CLI::error($attachment->get_error_message());
            }
            $gallery_ids[$config['gallery_key']][$i] = (int) $attachment;
        }
    }
}

$applied = 0;
$skipped = 0;

foreach ($target_ids as $id) {
    $post = get_post($id);
    if (!$post || $post->post_type !== 'player') {
        WP_CLI::warning(sprintf('Player %d missing; skipped.', $id));
        $skipped++;
        continue;
    }
    $profile = $profiles[$id] ?? null;
    if (!$profile) {
        WP_CLI::warning(sprintf('No content blueprint for player %d (%s); skipped.', $id, $post->post_title));
        $skipped++;
        continue;
    }

    $sport = (string) SPP_Player_Profile::get($id, 'sport');
    $position = (string) SPP_Player_Profile::get($id, 'playing_position');
    $location = (string) SPP_Player_Profile::get($id, 'location');
    $graduation = (string) SPP_Player_Profile::get($id, 'graduation_year');
    if (!isset($sports[$sport])) {
        WP_CLI::warning(sprintf('Unknown sport "%s" for player %d; skipped.', $sport, $id));
        $skipped++;
        continue;
    }

    $stats = spp_demo_stats($sport, $position, $id);
    $athletic = spp_demo_athletic_notes($sport, $stats, $id);
    $birth_year = max(2004, (int) $graduation - 18);
    $dob = sprintf('%d-%02d-%02d', $birth_year, (($id * 3) % 12) + 1, (($id * 5) % 27) + 1);

    $plan = [];
    $plan[] = 'bio';
    $plan[] = 'excerpt';
    $plan[] = 'featured image';
    $plan[] = 'gallery';
    $plan[] = 'highlight video';
    $plan[] = 'season stats';
    $plan[] = 'awards';
    $plan[] = 'athletic details';

    if ($dry_run) {
        WP_CLI::log(sprintf(
            '  %d %-22s %-10s %-16s -> %s',
            $id,
            $post->post_title,
            $sport,
            $position,
            implode(', ', $plan)
        ));
        continue;
    }

    // Images: unique portrait/cover and shared sport gallery photos.
    $portrait = spp_demo_attachment(
        'player-' . $id . '-portrait',
        $media_root . '/players/' . $id . '-portrait.jpg',
        sprintf('Faast demo portrait - %s', $post->post_title),
        sprintf('Illustrative portrait of %s', preg_replace('/^Demo\s+/i', '', $post->post_title)),
        'Illustrative Faast demo portrait card generated for the local demo site.',
        $dry_run
    );
    $cover = spp_demo_attachment(
        'player-' . $id . '-cover',
        $media_root . '/players/' . $id . '-cover.jpg',
        sprintf('Faast demo highlight cover - %s', $post->post_title),
        sprintf('Sample highlight cover for %s', preg_replace('/^Demo\s+/i', '', $post->post_title)),
        'Illustrative Faast demo highlight cover generated for the local demo site.',
        $dry_run
    );
    $video = spp_demo_attachment(
        'player-' . $id . '-highlight',
        $media_root . '/videos/' . $id . '-highlight.mp4',
        sprintf('Faast demo highlight - %s', $post->post_title),
        '',
        'Short illustrative sample highlight assembled from the Faast demo media pack.',
        $dry_run
    );
    foreach ([$portrait, $cover, $video] as $attachment) {
        if (is_wp_error($attachment)) {
            WP_CLI::error($attachment->get_error_message());
        }
    }

    $gallery_key = $sports[$sport]['gallery_key'];
    $gallery_ids_for_sport = $gallery_ids[$gallery_key] ?? [];
    $gallery_urls = [];
    for ($i = 0; $i < 5; $i++) {
        $index = (($id + $i) % 6) + 1;
        if (!empty($gallery_ids_for_sport[$index])) {
            $url = wp_get_attachment_url($gallery_ids_for_sport[$index]);
            if ($url) {
                $gallery_urls[] = $url;
            }
        }
    }
    $video_url = wp_get_attachment_url((int) $video);
    $cover_url = wp_get_attachment_url((int) $cover);

    // Replace the generated stub bio, but leave any hand-written content alone.
    $content = (string) $post->post_content;
    $bio_html = '';
    foreach (preg_split('/\R{2,}/', (string) $profile['bio']) as $paragraph) {
        $bio_html .= '<p>' . esc_html($paragraph) . '</p>' . "\n";
    }
    $is_stub = trim($content) === '' || strpos($content, 'Fictional Faast demo profile.') === 0;
    $post_update = ['ID' => $id];
    if ($is_stub) {
        $post_update['post_content'] = $bio_html;
    }
    if (trim((string) $post->post_excerpt) === '') {
        $post_update['post_excerpt'] = $profile['summary'];
    }
    $updated = wp_update_post($post_update, true);
    if (is_wp_error($updated)) {
        WP_CLI::error(sprintf('Could not update player %d: %s', $id, $updated->get_error_message()));
    }

    if (!has_post_thumbnail($id)) {
        set_post_thumbnail($id, (int) $portrait);
    }

    spp_demo_fill($id, 'secondary_position', $profile['secondary']);
    spp_demo_fill($id, 'dominant_side', $profile['dominant']);
    spp_demo_fill($id, 'club', $sports[$sport]['club']);
    spp_demo_fill($id, 'player_jersey', $jerseys[$id] ?? (string) $id);
    spp_demo_fill($id, 'weight', $profile['weight']);
    spp_demo_fill($id, 'date_of_birth', $dob);
    spp_demo_fill($id, 'gpa', $profile['gpa']);
    spp_demo_fill($id, 'athletic_stats', $athletic);
    spp_demo_fill($id, 'awards', implode("\n", $profile['awards']));
    spp_demo_fill($id, 'recruiting_status', 'open');
    spp_demo_fill($id, 'preferred_location', trim($location . ', Mumbai, Bengaluru', ', '));
    spp_demo_fill($id, 'competition_level', $sports[$sport]['levels']);
    spp_demo_fill(
        $id,
        'recruiting_info',
        sprintf(
            'Fictional demo profile. %s is open to representative and school competition opportunities in %s and nearby cities.',
            preg_replace('/^Demo\s+/i', '', $post->post_title),
            $location
        )
    );
    spp_demo_fill($id, 'image_gallery', implode("\n", $gallery_urls));
    spp_demo_fill($id, 'videos_highlights', $video_url ?: '');
    spp_demo_fill($id, 'highlight_poster_url', $cover_url ?: '');
    // Store a plain list, matching SPP_Player_Profile::save() and the reference player.
    spp_demo_fill($id, 'season_stats', $stats);

    WP_CLI::log(sprintf(
        '  %d %-22s %-10s stats=%d gallery=%d video=%s',
        $id,
        $post->post_title,
        $sport,
        count($stats),
        count($gallery_urls),
        $video_url ? 'yes' : 'no'
    ));
    $applied++;
}

if ($dry_run) {
    WP_CLI::success(sprintf('Dry run complete. %d profiles would be seeded; player %d untouched.', count($target_ids), $reference_id));
} else {
    WP_CLI::success(sprintf('Seeded %d profiles (%d skipped). Player %d untouched.', $applied, $skipped, $reference_id));
}
