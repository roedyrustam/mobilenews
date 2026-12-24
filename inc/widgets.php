<?php
/**
 * Custom Widgets for Mobile News Theme
 *
 * @package MobileNews
 */

// Block direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Weather Widget
 */
class MobileNews_Weather_Widget extends WP_Widget
{

    public function __construct()
    {
        parent::__construct(
            'mobilenews_weather_widget',
            __('Mobile News: Weather', 'mobilenews'),
            array('description' => __('Displays current weather information based on user location or default city.', 'mobilenews'))
        );
    }

    public function widget($args, $instance)
    {
        echo $args['before_widget'];

        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }

        ?>
        <div id="weather-widget" class="mobilenews-weather-widget-container bg-gradient-to-br from-white to-gray-50 dark:from-zinc-800 dark:to-zinc-900 p-6 rounded-2xl border border-gray-100 dark:border-zinc-700/50 shadow-inner min-h-[120px] flex flex-col items-center justify-center transition-all duration-500 hover:shadow-lg group">
            <div class="weather-loading-state flex flex-col items-center gap-3">
                <div class="size-10 rounded-full border-4 border-primary/20 border-t-primary animate-spin"></div>
                <span class="text-xs font-bold text-gray-400 uppercase tracking-widest animate-pulse"><?php echo esc_html__('Menghitung Cuaca...', 'mobilenews'); ?></span>
            </div>
        </div>
        <?php

        echo $args['after_widget'];
    }

    public function form($instance)
    {
        $title = !empty($instance['title']) ? $instance['title'] : __('Weather', 'mobilenews');
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>">
                <?php esc_html_e('Title:', 'mobilenews'); ?>
            </label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>"
                name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text"
                value="<?php echo esc_attr($title); ?>">
        </p>
        <p class="description">
            <?php esc_html_e('Configurations like API Key and Default Location are managed in Theme Options.', 'mobilenews'); ?>
        </p>
        <?php
    }

    public function update($new_instance, $old_instance)
    {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? sanitize_text_field($new_instance['title']) : '';
        return $instance;
    }
}

/**
 * Trending News Widget (Most Commented)
 */
class MobileNews_Trending_Widget extends WP_Widget
{

    public function __construct()
    {
        parent::__construct(
            'mobilenews_trending_widget',
            __('Mobile News: Trending Posts', 'mobilenews'),
            array('description' => __('Displays most commented posts with a numbered list design.', 'mobilenews'))
        );
    }

    public function widget($args, $instance)
    {
        echo $args['before_widget'];

        $title = !empty($instance['title']) ? $instance['title'] : __('Trending', 'mobilenews');
        $count = !empty($instance['count']) ? absint($instance['count']) : 5;

        echo $args['before_title'];
        echo '<span class="material-symbols-outlined text-primary mr-2 text-[1.2em] align-text-bottom" aria-hidden="true">trending_up</span>';
        echo apply_filters('widget_title', $title);
        echo $args['after_title'];

        $trending_query = mobilenews_trending_query($count);

        if ($trending_query->have_posts()):
            echo '<div class="space-y-5">';
            $rank = 1;
            while ($trending_query->have_posts()):
                $trending_query->the_post();

                if ($rank === 1):
                    // ── Rank 1: featured card dengan thumbnail besar ────────
                    $permalink  = get_permalink();
                    $cats       = get_the_category();
                    $cat_name   = !empty($cats) ? esc_html($cats[0]->name) : '';
                    ?>
                    <article class="group relative rounded-xl overflow-hidden cursor-pointer">
                        <!-- Thumbnail 16:9 -->
                        <a href="<?php echo esc_url($permalink); ?>"
                           class="block aspect-video w-full overflow-hidden bg-gray-100 dark:bg-gray-800"
                           tabindex="-1" aria-hidden="true">
                            <?php if (has_post_thumbnail()): ?>
                                <?php the_post_thumbnail('medium', array(
                                    'class'   => 'w-full h-full object-cover transition-transform duration-500 group-hover:scale-105',
                                    'loading' => 'lazy',
                                    'decoding'=> 'async',
                                    'sizes'   => '(max-width: 400px) 100vw, 300px',
                                )); ?>
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-gray-300 dark:text-gray-600">
                                    <span class="material-symbols-outlined text-4xl" aria-hidden="true">image</span>
                                </div>
                            <?php endif; ?>
                            <!-- Gradient overlay -->
                            <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent pointer-events-none"></div>
                        </a>

                        <!-- Label + rank badge -->
                        <div class="absolute top-2 left-2">
                            <span class="inline-block bg-primary text-white text-[9px] font-black uppercase px-2 py-0.5 rounded">
                                <?php echo $cat_name ?: '#1'; ?>
                            </span>
                        </div>
                        <span class="absolute top-2 right-2 text-white/60 text-2xl font-black leading-none select-none">01</span>

                        <!-- Title pinned to bottom -->
                        <div class="absolute bottom-0 left-0 right-0 p-3">
                            <h6 class="font-bold text-sm text-white leading-snug line-clamp-2 group-hover:text-primary transition-colors">
                                <a href="<?php echo esc_url($permalink); ?>"><?php the_title(); ?></a>
                            </h6>
                        </div>
                    </article>

                    <!-- Divider sebelum list item 2–N -->
                    <hr class="border-gray-100 dark:border-white/5">
                    <?php

                else:
                    // ── Rank 2+: row kompak dengan thumbnail kecil ──────────
                    $cats     = get_the_category();
                    $cat_name = !empty($cats) ? esc_html($cats[0]->name) : '';
                    ?>
                    <div class="flex gap-3 group cursor-pointer items-start">
                        <!-- Rank number -->
                        <span class="text-2xl font-black text-gray-200 dark:text-gray-700 group-hover:text-primary transition-colors leading-none select-none w-7 shrink-0 pt-0.5 tabular-nums">
                            <?php echo str_pad($rank, 2, '0', STR_PAD_LEFT); ?>
                        </span>

                        <!-- Thumbnail kecil -->
                        <a href="<?php the_permalink(); ?>"
                           class="w-14 h-14 rounded-lg overflow-hidden bg-gray-100 dark:bg-gray-800 shrink-0"
                           tabindex="-1" aria-hidden="true">
                            <?php if (has_post_thumbnail()): ?>
                                <?php the_post_thumbnail('thumbnail', array(
                                    'class'   => 'w-full h-full object-cover group-hover:scale-105 transition-transform duration-300',
                                    'loading' => 'lazy',
                                    'decoding'=> 'async',
                                )); ?>
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-gray-300 dark:text-gray-600">
                                    <span class="material-symbols-outlined text-xl" aria-hidden="true">image</span>
                                </div>
                            <?php endif; ?>
                        </a>

                        <!-- Text body -->
                        <div class="flex-1 min-w-0">
                            <h6 class="font-bold text-sm leading-snug mb-1 group-hover:text-primary transition-colors line-clamp-2">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h6>
                            <?php if ($cat_name): ?>
                                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wide"><?php echo $cat_name; ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
                endif;

                $rank++;
            endwhile;
            echo '</div>';
            wp_reset_postdata();
        else:
            echo '<p>' . __('No trending posts found.', 'mobilenews') . '</p>';
        endif;

        echo $args['after_widget'];
    }

    public function form($instance)
    {
        $title = !empty($instance['title']) ? $instance['title'] : __('Trending', 'mobilenews');
        $count = !empty($instance['count']) ? absint($instance['count']) : 5;
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>">
                <?php esc_html_e('Title:', 'mobilenews'); ?>
            </label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>"
                name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text"
                value="<?php echo esc_attr($title); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('count')); ?>">
                <?php esc_html_e('Number of posts to show:', 'mobilenews'); ?>
            </label>
            <input class="tiny-text" id="<?php echo esc_attr($this->get_field_id('count')); ?>"
                name="<?php echo esc_attr($this->get_field_name('count')); ?>" type="number" step="1" min="1"
                value="<?php echo esc_attr($count); ?>" size="3">
        </p>
        <?php
    }

    public function update($new_instance, $old_instance)
    {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? sanitize_text_field($new_instance['title']) : '';
        $instance['count'] = (!empty($new_instance['count'])) ? absint($new_instance['count']) : 5;
        return $instance;
    }
}

/**
 * Mobile News List Widget (Recent/Category with Thumbnails)
 */
class MobileNews_Post_List_Widget extends WP_Widget
{

    public function __construct()
    {
        parent::__construct(
            'mobilenews_post_list_widget',
            __('Mobile News: Post List', 'mobilenews'),
            array('description' => __('Displays a list of posts with thumbnails. Useful for Recent News or Category specific lists.', 'mobilenews'))
        );
    }

    public function widget($args, $instance)
    {
        echo $args['before_widget'];

        $title = !empty($instance['title']) ? $instance['title'] : __('Recent News', 'mobilenews');
        $count = !empty($instance['count']) ? absint($instance['count']) : 5;
        $category = !empty($instance['category']) ? absint($instance['category']) : 0;

        if (!empty($title)) {
            echo $args['before_title'] . apply_filters('widget_title', $title) . $args['after_title'];
        }

        $query_args = array(
            'posts_per_page' => $count,
            'ignore_sticky_posts' => 1,
            'post_status' => 'publish',
            'no_found_rows' => true,
        );

        if ($category > 0) {
            $query_args['cat'] = $category;
        }

        $list_query = new WP_Query($query_args);

        if ($list_query->have_posts()):
            echo '<div class="space-y-4">';
            while ($list_query->have_posts()):
                $list_query->the_post();
                ?>
                <div class="flex gap-4 group cursor-pointer items-start">
                    <div class="w-20 h-20 rounded-lg overflow-hidden flex-shrink-0 bg-gray-100 dark:bg-gray-700 relative">
                        <?php if (has_post_thumbnail()): ?>
                            <?php the_post_thumbnail('thumbnail', array('class' => 'w-full h-full object-cover group-hover:scale-110 transition-transform duration-500')); ?>
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-gray-300">
                                <span class="material-symbols-outlined text-2xl">image</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-[10px] font-bold text-primary uppercase">
                                <?php
                                $cats = get_the_category();
                                echo !empty($cats) ? esc_html($cats[0]->name) : '';
                                ?>
                            </span>
                        </div>
                        <h6 class="font-bold text-sm leading-snug group-hover:text-primary transition-colors line-clamp-2">
                            <a href="<?php the_permalink(); ?>">
                                <?php the_title(); ?>
                            </a>
                        </h6>
                        <span class="text-[10px] text-gray-400 mt-1 block">
                            <?php mobilenews_the_time('human'); ?>
                        </span>
                    </div>
                </div>
                <?php
            endwhile;
            echo '</div>';
            wp_reset_postdata();
        else:
            echo '<p>' . __('No posts found.', 'mobilenews') . '</p>';
        endif;

        echo $args['after_widget'];
    }

    public function form($instance)
    {
        $title = !empty($instance['title']) ? $instance['title'] : __('Recent News', 'mobilenews');
        $count = !empty($instance['count']) ? absint($instance['count']) : 5;
        $category = !empty($instance['category']) ? absint($instance['category']) : 0;
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>">
                <?php esc_html_e('Title:', 'mobilenews'); ?>
            </label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>"
                name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text"
                value="<?php echo esc_attr($title); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('count')); ?>">
                <?php esc_html_e('Number of posts:', 'mobilenews'); ?>
            </label>
            <input class="tiny-text" id="<?php echo esc_attr($this->get_field_id('count')); ?>"
                name="<?php echo esc_attr($this->get_field_name('count')); ?>" type="number" step="1" min="1"
                value="<?php echo esc_attr($count); ?>" size="3">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('category')); ?>">
                <?php esc_html_e('Filter by Category (Optional):', 'mobilenews'); ?>
            </label>
            <?php
            wp_dropdown_categories(array(
                'show_option_all' => __('All Categories', 'mobilenews'),
                'name' => $this->get_field_name('category'),
                'id' => $this->get_field_id('category'),
                'selected' => $category,
                'class' => 'widefat',
                'hierarchical' => 1
            ));
            ?>
        </p>
        <?php
    }
    
    public function update($new_instance, $old_instance)
    {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? sanitize_text_field($new_instance['title']) : '';
        $instance['count'] = (!empty($new_instance['count'])) ? absint($new_instance['count']) : 5;
        $instance['category'] = (!empty($new_instance['category'])) ? absint($new_instance['category']) : 0;
        return $instance;
    }
}

/**
 * Mobile News: Author Bio Widget
 */
class MobileNews_Author_Widget extends WP_Widget
{
    public function __construct()
    {
        parent::__construct(
            'mobilenews_author_widget',
            __('Mobile News: Author Bio', 'mobilenews'),
            array('description' => __('Displays the post author bio with social links.', 'mobilenews'))
        );
    }

    public function widget($args, $instance)
    {
        if (!is_single()) return;

        echo $args['before_widget'];
        $author_id = (int) get_the_author_meta('ID');
        if (!$author_id) {
            echo $args['after_widget'];
            return;
        }
        $author_archive = get_author_posts_url($author_id);
        $author_website = get_the_author_meta('user_url', $author_id);
        $author_bio = get_the_author_meta('description', $author_id);
        ?>
        <div class="author-widget-premium flex flex-col items-center text-center">
            <div class="relative mb-6">
                <div class="size-24 rounded-2xl overflow-hidden ring-4 ring-primary/10 shadow-xl">
                    <?php echo get_avatar($author_id, 160, '', '', array('class' => 'w-full h-full object-cover')); ?>
                </div>
                <div class="absolute -bottom-2 -right-2 bg-primary text-white size-8 rounded-lg flex items-center justify-center border-4 border-white dark:border-zinc-900 shadow-lg" aria-hidden="true">
                    <i class="ri-quill-pen-line"></i>
                </div>
            </div>
            <h4 class="text-xl font-black mb-1 dark:text-white"><?php echo esc_html(get_the_author_meta('display_name', $author_id)); ?></h4>
            <p class="text-[10px] text-primary font-black uppercase tracking-[0.2em] mb-4"><?php echo esc_html__('Verified Author', 'mobilenews'); ?></p>
            <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-400 mb-6">
                <?php
                if ($author_bio) {
                    echo wp_kses_post(nl2br($author_bio));
                } else {
                    echo esc_html__('Penulis ini belum menambahkan biografi.', 'mobilenews');
                }
                ?>
            </p>
            <div class="flex gap-2">
                <a href="<?php echo esc_url($author_archive); ?>" aria-label="Semua artikel penulis" class="size-10 rounded-xl bg-gray-100 dark:bg-zinc-800 flex items-center justify-center hover:bg-primary hover:text-white hover:-translate-y-1 transition-all">
                    <i class="ri-article-line text-lg" aria-hidden="true"></i>
                </a>
                <?php if ($author_website): ?>
                    <a href="<?php echo esc_url($author_website); ?>" target="_blank" rel="noopener noreferrer" aria-label="Situs web penulis" class="size-10 rounded-xl bg-gray-100 dark:bg-zinc-800 flex items-center justify-center hover:bg-primary hover:text-white hover:-translate-y-1 transition-all">
                        <i class="ri-global-line text-lg" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
        echo $args['after_widget'];
    }

    public function form($instance) { }
}

/**
 * Mobile News: Newsletter Widget
 */
class MobileNews_Newsletter_Widget extends WP_Widget
{
    public function __construct()
    {
        parent::__construct(
            'mobilenews_newsletter_widget',
            __('Mobile News: Newsletter', 'mobilenews'),
            array('description' => __('Premium newsletter sign-up form.', 'mobilenews'))
        );
    }

    public function widget($args, $instance)
    {
        echo $args['before_widget'];
        ?>
        <div class="newsletter-widget-premium bg-zinc-900 dark:bg-black rounded-3xl p-8 text-white relative overflow-hidden border border-white/5 shadow-2xl">
            <div class="absolute top-0 right-0 size-32 bg-primary/20 blur-[60px] rounded-full -mr-16 -mt-16"></div>
            <div class="relative z-10">
                <div class="size-12 rounded-xl bg-primary flex items-center justify-center mb-6 shadow-glow">
                    <i class="ri-mail-send-line text-2xl"></i>
                </div>
                <h3 class="text-2xl font-black leading-tight mb-3">Newsletter <span class="text-primary italic">Eksklusif</span></h3>
                <p class="text-gray-400 text-sm mb-6 leading-relaxed">Dapatkan wawasan berita terdalam langsung ke inbox Anda setiap pagi.</p>
                <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" class="space-y-3">
                    <input type="hidden" name="action" value="mobilenews_subscribe">
                    <?php mobilenews_newsletter_nonce_field(); ?>
                    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                    <div class="relative">
                        <label class="sr-only" for="<?php echo esc_attr($this->get_field_id('newsletter_email')); ?>">Alamat email Anda</label>
                        <input id="<?php echo esc_attr($this->get_field_id('newsletter_email')); ?>" name="newsletter_email" type="email" placeholder="Alamat email Anda" class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-5 text-sm focus:ring-2 focus:ring-primary outline-none transition-all" required>
                    </div>
                    <button type="submit" class="w-full bg-white text-black font-black py-4 rounded-2xl hover:bg-primary hover:text-white transition-all transform hover:scale-[1.02] active:scale-95 text-xs uppercase tracking-widest">
                        Ikuti Sekarang
                    </button>
                </form>
                <p class="text-[10px] text-gray-500 mt-4 text-center">Privasi Anda terjaga. Berhenti berlangganan kapan saja.</p>
            </div>
        </div>
        <?php
        echo $args['after_widget'];
    }

    public function form($instance) { }
}

/**
 * Mobile News: Social Follow Widget
 */
class MobileNews_Social_Follow_Widget extends WP_Widget
{
    public function __construct()
    {
        parent::__construct(
            'mobilenews_social_follow_widget',
            __('Mobile News: Social Follow', 'mobilenews'),
            array('description' => __('Elegant social media follow buttons.', 'mobilenews'))
        );
    }

    public function widget($args, $instance)
    {
        echo $args['before_widget'];
        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }

        // Original brand colors per network.
        $networks = array(
            'facebook' => array('label' => 'Facebook', 'icon' => 'ri-facebook-fill', 'bg' => 'bg-[#1877F2] text-white'),
            'twitter' => array('label' => 'X', 'icon' => 'ri-twitter-x-fill', 'bg' => 'bg-black text-white dark:bg-white dark:text-black'),
            'instagram' => array('label' => 'Instagram', 'icon' => 'ri-instagram-line', 'bg' => 'bg-gradient-to-tr from-[#f09433] via-[#dc2743] to-[#bc1888] text-white'),
            'youtube' => array('label' => 'YouTube', 'icon' => 'ri-youtube-fill', 'bg' => 'bg-[#FF0000] text-white'),
            'tiktok' => array('label' => 'TikTok', 'icon' => 'ri-tiktok-fill', 'bg' => 'bg-black text-white dark:bg-white dark:text-black'),
        );

        $links = array();
        foreach ($networks as $key => $network) {
            $url = function_exists('mobilenews_get_option') ? mobilenews_get_option('social_' . $key) : '';
            if (!empty($url)) {
                $links[$key] = $network + array('url' => $url);
            }
        }

        if (empty($links)) {
            echo '<p class="text-sm text-gray-500">Belum ada akun sosial media yang dikonfigurasi.</p>';
            echo $args['after_widget'];
            return;
        }
        ?>
        <div class="grid grid-cols-2 gap-3">
            <?php foreach ($links as $network): ?>
                <a href="<?php echo esc_url($network['url']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($network['label']); ?>"
                    class="flex items-center gap-3 p-4 rounded-2xl shadow-sm hover:brightness-110 hover:-translate-y-0.5 transition-all <?php echo esc_attr($network['bg']); ?>">
                    <i class="<?php echo esc_attr($network['icon']); ?> text-2xl" aria-hidden="true"></i>
                    <span class="text-xs font-black"><?php echo esc_html($network['label']); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php
        echo $args['after_widget'];
    }

    public function form($instance) { }
}
