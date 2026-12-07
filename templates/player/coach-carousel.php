<?php
/**
 * Coach Carousel - "Find Your Coach" slider with slick slider-like animation
 *
 * Displays coach profiles in a continuous scrolling carousel.
 *
 * @package Sports_Player_Platform
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get coach profiles
$coaches = SPP_Homepage::coaches();

if (empty($coaches)) {
    echo '<p>' . esc_html__('No coaches available.', 'sports-player-platform') . '</p>';
    return;
}
?>

<!-- FIND YOUR COACH Section -->
<section class="spp-find-your-coach">
    <div class="amelia-container">
        <div class="spp-section-header">
            <h2><?php esc_html_e('Find Your Coach', 'sports-player-platform'); ?></h2>
            <p><?php esc_html_e('Meet our expert coaches and find the right mentor for your athletic journey.', 'sports-player-platform'); ?></p>
        </div>

        <div class="spp-coach-carousel">
            <div class="spp-carousel-track" id="sppCoachTrack">
                <?php foreach ($coaches as $idx => $coach): ?>
                    <div class="spp-coach-card" data-index="<?php echo esc_attr($idx); ?>">
                        <?php
                        $thumbnail = get_post_thumbnail_id($coach->ID);
                        $image_url = $thumbnail ? wp_get_attachment_image_url($thumbnail, 'medium') : SPP_PLUGIN_URL . 'assets/images/default-coach.png';
                        $position = SPP_Player_Profile::get($coach->ID, 'playing_position') ?: _('Coach');
                        $qualification = get_post_meta($coach->ID, ' coaching_qualification', true);
                        $experience = get_post_meta($coach->ID, ' coaching_experience', true);
                        ?>

                        <div class="spp-coach-image">
                            <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($coach->post_title); ?>" loading="lazy">
                        </div>

                        <div class="spp-coach-info">
                            <h3 class="spp-coach-name"><?php echo esc_html($coach->post_title); ?></h3>
                            <p class="spp-coach-role"><?php echo esc_html($position); ?></p>
                            <?php if ($qualification): ?>
                                <p class="spp-coach-qualification"><?php echo esc_html($qualification); ?></p>
                            <?php endif; ?>
                            <?php if ($experience): ?>
                                <p class="spp-coach-experience"><?php echo esc_html($experience); ?></p>
                            <?php endif; ?>
                        </div>

                        <a href="<?php echo esc_url(get_permalink($coach->ID)); ?>" class="spp-view-profile-btn">
                            <?php esc_html_e('View Profile', 'sports-player-platform'); ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Carousel Nav -->
            <div class="spp-carousel-nav">
                <button class="spp-car-nav-btn spp-car-nav-prev" aria-label="<?php esc_html_e('Previous coach', 'sports-player-platform'); ?>">
                    <span class="spp-icon-arrow-left" aria-hidden="true"></span>
                </button>
                <button class="spp-car-nav-btn spp-car-nav-next" aria-label="<?php esc_html_e('Next coach', 'sports-player-platform'); ?>">
                    <span class="spp-icon-arrow-right" aria-hidden="true"></span>
                </button>
            </div>

            <!-- Dots Navigation -->
            <div class="spp-carousel-dots" id="sppCoachDots">
                <?php foreach ($coaches as $i => $coach): ?>
                    <button class="spp-car-dot <?php echo ($i === 0) ? 'spp-car-dot-active' : ''; ?>" data-index="<?php echo esc_attr($i); ?>" aria-label="<?php echo esc_attr(sprintf(__('Coach %d', 'sports-player-platform'), $i + 1)); ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- Coach Carousel JavaScript -->
<script type="text/javascript">
jQuery(document).ready(function($) {
    "use strict";

    // Coach Carousel Initialization
    var $track = $('#sppCoachTrack');
    var $dots = $('#sppCoachDots');
    var $prevBtn = $('.spp-car-nav-prev');
    var $nextBtn = $('.spp-car-nav-next');
    var carouselWidth = $track.parent().width();
    var cardWidth = $('.spp-coach-card').outer(true true true) + 30; // card width + gap
    var visibleCards = Math.max(1, Math.floor(carouselWidth / cardWidth));
    var totalCards = $('.spp-coach-card').length;
    var translateX = 0;
    var isDragging = false;
    var startX = 0;
    var currentSlide = 0;

    // Clone first and last cards for infinite loop
    var $firstCards = $('.spp-coach-card').clone().addClass('spp-car-clone');
    var $lastCards = $('.spp-coach-card').last().clone().addClass('spp-car-clone');

    $track.prepend($lastCards.clone().last());
    $track.append($firstCards.clone());

    // Update total count after cloning
    totalCards = $('.spp-coach-card').length;

    // Calculate initial translateX to center the first visible card
    function updateTranslateX() {
        translateX = -(currentSlide * cardWidth);
        $track.css('transform', 'translateX(' + translateX + 'px)');
        updateDots();
    }

    function updateDots() {
        $dots.children().each(function() {
            var idx = $(this).data('index');
            $(this).toggleClass('spp-car-dot-active', idx === currentSlide);
        });
    }

    // Navigate to next slide
    function nextSlide() {
        currentSlide++;
        if (currentSlide >= totalCards - 1) {
            currentSlide = 0;
            // Reset position after infinite loop
            setTimeout(function() {
                $track.css('transition', 'none');
                $track.css('transform', 'translateX(0)');
                setTimeout(function() {
                    $track.css('transition', '');
                }, 50);
            }, 50);
        }
        updateTranslateX();
    }

    // Navigate to previous slide
    function prevSlide() {
        currentSlide--;
        if (currentSlide < 0) {
            currentSlide = totalCards - 2;
            setTimeout(function() {
                $track.css('transition', 'none');
                var offset = -(currentSlide * cardWidth);
                $track.css('transform', 'translateX(' + offset + 'px)');
                setTimeout(function() {
                    $track.css('transition', '');
                }, 50);
            }, 50);
        }
        updateTranslateX();
    }

    // Auto-play (optional - enable if needed)
    var autoPlay = setInterval(nextSlide, 5000);

    // Pause on hover
    $('.spp-find-your-coach').hover(
        function() { clearInterval(autoPlay); },
        function() { autoPlay = setInterval(nextSlide, 5000); }
    );

    // Next button click
    $nextBtn.on('click', function(e) {
        e.preventDefault();
        nextSlide();
        resetAutoPlay();
    });

    // Previous button click
    $prevBtn.on('click', function(e) {
        e.preventDefault();
        prevSlide();
        resetAutoPlay();
    });

    // Dot navigation
    $dots.children().on('click', function() {
        var index = $(this).data('index');
        currentSlide = index;
        updateTranslateX();
        resetAutoPlay();
    });

    // Swipe/touch support for mobile
    $track[0].addEventListener('touchstart', function(e) {
        startX = e.touches[0].clientX;
        isDragging = true;
    }, { passive: false });

    $track[0].addEventListener('touchmove', function(e) {
        if (!isDragging) return;
        var currentX = e.touches[0].clientX;
        var diff = startX - currentX;

        // Prevent default scrolling when dragging horizontally
        if (Math.abs(diff) > 30) {
            e.preventDefault();
            $track.css('transform', 'translateX(' + (translateX - diff) + 'px)');
        }
    }, { passive: false });

    $track[0].addEventListener('touchend', function() {
        isDragging = false;
        // Simple swipe detection - move to next/prev if swipe is significant
        var endX = event.changedTouches[0].clientX;
        var swipeDiff = startX - endX;

        if (Math.abs(swipeDiff) > 50) {
            if (swipeDiff > 0) {
                nextSlide();
            } else {
                prevSlide();
            }
        }
        resetAutoPlay();
    });

    // Resize handler - recalculate on window resize
    $(window).on('debounce.resize', function() {
        carouselWidth = $track.parent().width();
        cardWidth = $('.spp-coach-card').outer(true true true) + 30;
        visibleCards = Math.max(1, Math.floor(carouselWidth / cardWidth));
        updateTranslateX();
    });

    // Initialize on load
    updateTranslateX();

    // Helper: debounce function for resize
    $.fn.debounce = function(time, func) {
        var timeout;
        return this.each(function() {
            var handler = function() {
                timeout && clearTimeout(timeout);
                timeout = setTimeout(func, time);
            };
            $(this).on('resize', handler).trigger('resize');
        });
    };

    function resetAutoPlay() {
        clearInterval(autoPlay);
        autoPlay = setInterval(nextSlide, 5000);
    }
});
</script>
<style>
/* Coach Carousel Carousel */
.spp-find-your-coach {
    padding: 60px 0;
    background-color: #f8f9fa;
}

.spp-section-header {
    text-align: center;
    margin-bottom: 40px;
}

.spp-section-header h2 {
    font-size: 32px;
    margin-bottom: 8px;
    color: #2c3e50;
}

.spp-section-header p {
    color: #6c7280;
    font-size: 16px;
    max-width: 600px;
    margin: 0 auto;
}

/* Carousel Container */
.spp-coach-carousel {
    overflow: hidden;
    position: relative;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

.spp-carousel-track {
    display: flex;
    transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    height: 420px;
    align-items: center;
}

/* Carousel Clones (for infinite loop) - hidden initially but moved by JS */
.spp-car-clone {
    visibility: hidden;
    position: absolute;
}

/* Coach Cards */
.spp-coach-card {
    flex: 0 0 auto;
    width: 260px;
    margin: 0 15px;
    text-align: center;
    transition: transform 0.2s;
}

.spp-coach-card:hover {
    transform: translateY(-4px);
}

.spp-coach-image {
    width: 100%;
    height: 200px;
    border-radius: 12px 12px 0 0;
    overflow: hidden;
    background: #f1f1f1;
}

.spp-coach-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s;
}

.spp-coach-card:hover .spp-coach-image img {
    transform: scale(1.05);
}

.spp-coach-info {
    padding: 20px 15px;
}

.spp-coach-name {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #2c3e50;
}

.spp-coach-role {
    font-size: 14px;
    color: #6c7280;
    margin-bottom: 12px;
}

.spp-coach-qualification,
.spp-coach-experience {
    font-size: 12px;
    color: #888;
    margin-bottom: 8px;
}

.spp-view-profile-btn {
    display: inline-block;
    margin-top: 12px;
    padding: 8px 20px;
    background: #3b82f6;
    color: #fff;
    text-decoration: none;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
    transition: background 0.2s;
}

.spp-view-profile-btn:hover {
    background: #2563eb;
}

/* Carousel Navigation Buttons */
.spp-carousel-nav {
    position: absolute;
    top: 50%;
    width: 40px;
    height: 40px;
    margin-top: -20px;
    background: rgba(255,255,255,0.8);
    border: none;
    border-radius: 50%;
    cursor: pointer;
    z-index: 10;
    transition: background 0.2s;
}

.spp-carousel-nav:hover {
    background: #fff;
}

.spp-car-nav-btn {
    position: absolute;
    top: 50%;
    width: 24px;
    height: 24px;
    margin-top: -12px;
    color: #3b82f6;
}

.spp-car-nav-prev {
    left: 15px;
}

.spp-car-nav-next {
    right: 15px;
}

/* Dot Navigation */
.spp-carousel-dots {
    position: absolute;
    bottom: 15px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 8px;
}

.spp-car-dot {
    width: 12px;
    height: 12px;
    border: 2px solid #3b82f6;
    border-radius: 50%;
    background: transparent;
    cursor: pointer;
    padding: 0;
    transition: all 0.2s;
    font-size: 0;
}

.spp-car-dot:hover,
.spp-car-dot-active {
    background: #3b82f6;
    border-color: #3b82f6;
}

.spp-car-dot-active {
    width: 20px;
}

/* Responsive */
@media (max-width: 768px) {
    .spp-coach-carousel {
        border-radius: 8px;
    }

    .spp-coach-card {
        width: 180px;
        margin: 0 8px;
    }

    .spp-coach-image {
        height: 150px;
    }

    .spp-coach-name {
        font-size: 14px;
    }

    .spp-carousel-nav {
        display: none; /* Hide arrows on mobile, use swipe instead */
    }
}

@media (max-width: 480px) {
    .spp-coach-card {
        width: 150px;
    }

    .spp-section-header h2 {
        font-size: 24px;
    }
}
</style>