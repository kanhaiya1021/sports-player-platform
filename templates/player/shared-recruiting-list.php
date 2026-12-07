<?php
/**
 * Read-only view of a Coach list reached through an active share link.
 *
 * @package Sports_Player_Platform
 */

if (!defined('ABSPATH')) {
    exit;
}

$title = $shared_list ? $shared_list['name'] : __('Recruiting list unavailable', 'sports-player-platform');
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html($title); ?></title>
    <link rel="stylesheet" href="<?php echo esc_url(add_query_arg('ver', (string) filemtime(SPP_PLUGIN_DIR . 'assets/css/dashboard.css'), SPP_PLUGIN_URL . 'assets/css/dashboard.css')); ?>">
</head>
<body>
    <main class="spp-dashboard-wrap spp-shared-list">
        <div class="spp-card">
            <h1><?php echo esc_html($title); ?></h1>
            <?php if (!$shared_list): ?>
                <p><?php esc_html_e('This link is unavailable. Ask the Coach for a current share link.', 'sports-player-platform'); ?></p>
            <?php else: ?>
                <?php if ($shared_list['sport'] !== ''): ?>
                    <p><?php echo esc_html($shared_list['sport']); ?></p>
                <?php endif; ?>
                <?php if ($players): ?>
                    <h2><?php esc_html_e('Players', 'sports-player-platform'); ?></h2>
                    <ul>
                        <?php foreach ($players as $player): ?>
                            <li><a href="<?php echo esc_url(get_permalink((int) $player['player_id'])); ?>"><?php echo esc_html($player['player_name']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p><?php esc_html_e('There are no public players in this list yet.', 'sports-player-platform'); ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
