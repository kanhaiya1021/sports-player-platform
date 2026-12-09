<?php
/**
 * Read-only verification of the seeded Faast demo profiles.
 */

if (!defined('ABSPATH')) {
    exit(1);
}

$baseline = json_decode(file_get_contents('C:/Users/india/AppData/Local/Temp/opencode/targets.json'), true);
$baseline = is_array($baseline) ? $baseline : [];
$expected = [];
foreach ($baseline as $row) {
    $expected[(int) $row['id']] = $row;
}

$ids = get_posts([
    'post_type' => 'player',
    'post_status' => 'any',
    'posts_per_page' => -1,
    'fields' => 'ids',
    'meta_key' => 'spp_demo_seed',
    'meta_value' => 'faast-phase6-demo-v1',
    'orderby' => 'ID',
    'order' => 'ASC',
]);

$summary = [
    'total_demo' => count($ids),
    'checked' => 0,
    'failures' => [],
    'players' => [],
];

foreach ($ids as $id) {
    $id = (int) $id;
    if ($id === 53) {
        $post = get_post($id);
        $summary['reference'] = [
            'id' => $id,
            'title' => $post->post_title,
            'status' => $post->post_status,
            'password' => $post->post_password,
            'thumbnail' => (int) get_post_thumbnail_id($id),
            'stats' => count((array) get_post_meta($id, 'season_stats', true)),
            'awards_lines' => count(array_filter(array_map('trim', preg_split('/\R/', (string) get_post_meta($id, 'awards', true))))),
        ];
        continue;
    }
    if (!isset($expected[$id])) {
        $summary['failures'][] = "Unexpected demo player {$id}";
        continue;
    }
    $summary['checked']++;
    $post = get_post($id);
    $base = $expected[$id];
    $get = static fn (string $key) => get_post_meta($id, $key, true);
    $errors = [];

    // Preservation checks.
    foreach (['sport', 'position', 'school', 'location', 'height', 'grad'] as $field) {
        $key = $field === 'position' ? 'playing_position' : ($field === 'grad' ? 'graduation_year' : $field);
        $now = (string) $get($key);
        $was = (string) ($base[$field] ?? '');
        if ($now !== $was) {
            $errors[] = "{$field} changed: '{$was}' -> '{$now}'";
        }
    }
    if ($post->post_status !== $base['status']) {
        $errors[] = "status changed: {$base['status']} -> {$post->post_status}";
    }
    if ($post->post_password !== $base['password']) {
        $errors[] = 'password changed';
    }

    // Completeness checks.
    if (trim((string) $post->post_content) === '' || strpos($post->post_content, 'Fictional Faast demo profile.') === 0) {
        $errors[] = 'bio missing or still stub';
    }
    if (trim((string) $post->post_excerpt) === '') {
        $errors[] = 'excerpt missing';
    }
    $thumb = (int) get_post_thumbnail_id($id);
    if ($thumb <= 0) {
        $errors[] = 'featured image missing';
    } else {
        $file = get_attached_file($thumb);
        if (!$file || !file_exists($file)) {
            $errors[] = "featured image file missing ({$thumb})";
        }
    }
    $gallery = array_values(array_filter(SPP_Player_Profile::urls((string) $get('image_gallery'))));
    if (count($gallery) < 5) {
        $errors[] = 'gallery has fewer than 5 photos';
    }
    foreach ($gallery as $url) {
        $path = wp_parse_url($url, PHP_URL_PATH);
        $file = $path ? WP_CONTENT_DIR . substr($path, strlen('/wp-content')) : '';
        if (!$file || !file_exists($file)) {
            $errors[] = "gallery file missing: {$url}";
        }
    }
    $videos = array_values(array_filter(SPP_Player_Profile::urls((string) $get('videos_highlights'))));
    if (count($videos) < 1) {
        $errors[] = 'highlight video missing';
    } else {
        foreach ($videos as $url) {
            $path = wp_parse_url($url, PHP_URL_PATH);
            $file = $path ? WP_CONTENT_DIR . substr($path, strlen('/wp-content')) : '';
            if (!$file || !file_exists($file)) {
                $errors[] = "video file missing: {$url}";
            }
        }
    }
    $stats = (array) $get('season_stats');
    if (count($stats) < 3) {
        $errors[] = 'season stats missing rows';
    } else {
        $sport_key = SPP_Player_Profile::stat_sport((string) $get('sport'));
        foreach ($stats as $row) {
            if (($row['sport'] ?? '') !== $sport_key) {
                $errors[] = 'season stat sport mismatch';
                break;
            }
            if (!isset(SPP_Player_Profile::stat_sports()[$sport_key])) {
                $errors[] = 'season stat sport not supported: ' . $sport_key;
                break;
            }
        }
    }
    $awards = array_filter(array_map('trim', preg_split('/\R/', (string) $get('awards'))));
    if (count($awards) < 3) {
        $errors[] = 'awards missing lines';
    }
    foreach (['secondary_position', 'dominant_side', 'club', 'player_jersey', 'weight', 'date_of_birth', 'gpa', 'athletic_stats'] as $key) {
        if (trim((string) $get($key)) === '') {
            $errors[] = "{$key} missing";
        }
    }

    if ($errors) {
        foreach ($errors as $error) {
            $summary['failures'][] = "{$id} {$post->post_title}: {$error}";
        }
    }
    $summary['players'][] = [
        'id' => $id,
        'title' => $post->post_title,
        'sport' => (string) $get('sport'),
        'status' => $post->post_status,
        'password' => $post->post_password !== '',
        'thumbnail' => $thumb,
        'gallery' => count($gallery),
        'videos' => count($videos),
        'stats' => count($stats),
        'awards' => count($awards),
        'ok' => !$errors,
    ];
}

echo wp_json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
