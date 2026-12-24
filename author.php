<?php
/**
 * The template for displaying author profile pages.
 *
 * @package MobileNews
 */

get_header();

// Resolve the queried author.
$curauth = get_queried_object();
if (!$curauth instanceof WP_User) {
    $curauth = (get_query_var('author_name')) ? get_user_by('slug', get_query_var('author_name')) : get_userdata(get_query_var('author'));
}

if (!$curauth instanceof WP_User) {
    ?>
    <main id="main-content" class="max-w-[1024px] mx-auto px-4 py-16 text-center">
        <h1 class="text-3xl font-black mb-4 dark:text-white">Penulis tidak ditemukan</h1>
        <a href="<?php echo esc_url(home_url('/')); ?>" class="text-primary font-bold hover:underline">Kembali ke beranda</a>
    </main>
    <?php
    get_footer();
    return;
}

$author_id = (int) $curauth->ID;
$user_avatar_url = get_avatar_url($author_id, array('size' => 256));
$post_count = count_user_posts($author_id, 'post', true);
$author_feed = get_author_feed_link($author_id);

$author_role = 'Author / Contributor';
$role_names = wp_roles()->get_names();
$primary_role = !empty($curauth->roles) ? reset($curauth->roles) : '';
if ($primary_role && isset($role_names[$primary_role])) {
    $author_role = translate_user_role($role_names[$primary_role]);
}

// Featured Stories Query (latest 2 posts by this author).
$featured_query = new WP_Query(array(
    'author' => $author_id,
    'posts_per_page' => 2,
    'orderby' => 'date',
    'order' => 'DESC',
    'ignore_sticky_posts' => 1,
    'no_found_rows' => true,
));
?>

<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
        <!-- Sidebar (Metadata) -->
        <aside class="lg:col-span-4 xl:col-span-3 order-2 lg:order-1 flex flex-col gap-8">
            <!-- Profile Card Summary -->
            <div class="bg-white dark:bg-zinc-900 p-6 rounded-3xl border border-gray-100 dark:border-white/5 shadow-sm">
                <div class="flex flex-col items-center text-center">
                    <?php if ($user_avatar_url): ?>
                        <div class="size-32 rounded-full border-4 border-white dark:border-zinc-800 shadow-xl bg-cover bg-center mb-4 overflow-hidden">
                            <img src="<?php echo esc_url($user_avatar_url); ?>" alt="<?php echo esc_attr($curauth->display_name); ?>" class="w-full h-full object-cover" width="128" height="128" />
                        </div>
                    <?php else: ?>
                        <div class="size-32 rounded-full border-4 border-white dark:border-zinc-800 shadow-xl bg-gray-100 dark:bg-zinc-800 flex items-center justify-center mb-4">
                            <span class="material-symbols-outlined text-4xl text-gray-400" aria-hidden="true">person</span>
                        </div>
                    <?php endif; ?>

                    <h1 class="text-2xl font-black mb-1 dark:text-white">
                        <?php echo esc_html($curauth->display_name); ?>
                    </h1>
                    <p class="text-primary font-bold text-xs uppercase tracking-widest mb-4"><?php echo esc_html($author_role); ?></p>

                    <div class="flex gap-4 mb-6 w-full justify-center">
                        <div class="text-center">
                            <p class="text-xl font-black dark:text-white tabular-nums">
                                <?php echo esc_html(number_format_i18n($post_count)); ?>
                            </p>
                            <p class="text-[10px] text-gray-400 uppercase font-bold tracking-tighter">Berita</p>
                        </div>
                        <div class="w-px h-8 bg-gray-100 dark:bg-zinc-800 self-center"></div>
                        <div class="text-center">
                            <p class="text-xl font-black dark:text-white tabular-nums">
                                <?php echo esc_html(wp_date('Y', strtotime($curauth->user_registered))); ?>
                            </p>
                            <p class="text-[10px] text-gray-400 uppercase font-bold tracking-tighter">Bergabung</p>
                        </div>
                    </div>

                    <div class="flex w-full gap-2">
                        <?php if ($author_feed): ?>
                            <a href="<?php echo esc_url($author_feed); ?>" class="flex-1 bg-primary text-white py-3 rounded-2xl font-bold text-sm flex items-center justify-center gap-2 hover:scale-[1.02] active:scale-95 transition-all">
                                <span class="material-symbols-outlined text-lg" aria-hidden="true">rss_feed</span> Ikuti (RSS)
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if ($curauth->user_url): ?>
                <div class="bg-gray-50 dark:bg-zinc-900/50 p-6 rounded-3xl border border-transparent dark:border-white/5">
                    <h3 class="font-black text-sm uppercase tracking-widest mb-3 flex items-center gap-2 dark:text-white">
                        <span class="material-symbols-outlined text-primary text-lg" aria-hidden="true">language</span>
                        Situs Web
                    </h3>
                    <a href="<?php echo esc_url($curauth->user_url); ?>" target="_blank" rel="noopener noreferrer" class="text-sm font-bold text-primary break-all hover:underline">
                        <?php echo esc_html(preg_replace('#^https?://#', '', $curauth->user_url)); ?>
                    </a>
                </div>
            <?php endif; ?>
        </aside>

        <!-- Main Content Area -->
        <div class="lg:col-span-8 xl:col-span-9 order-1 lg:order-2">
            <!-- Biography -->
            <section class="mb-12">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-2 h-8 bg-primary rounded-full"></div>
                    <h2 class="text-3xl font-black tracking-tight dark:text-white">Biografi</h2>
                </div>
                <div class="prose dark:prose-invert max-w-none text-lg leading-relaxed text-gray-600 dark:text-gray-400">
                    <?php
                    $description = get_the_author_meta('description', $author_id);
                    if ($description) {
                        echo wp_kses_post(wpautop($description));
                    } else {
                        echo '<p>Penulis ini belum menambahkan biografi.</p>';
                    }
                    ?>
                </div>
            </section>

            <!-- Featured Stories -->
            <?php if ($featured_query->have_posts()): ?>
                <section class="mb-12">
                    <h2 class="text-2xl font-black mb-6 tracking-tight dark:text-white">Berita Utama</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <?php while ($featured_query->have_posts()): $featured_query->the_post(); ?>
                            <article class="group relative overflow-hidden rounded-3xl h-64 shadow-lg">
                                <a href="<?php the_permalink(); ?>" class="block w-full h-full">
                                    <?php if (has_post_thumbnail()): ?>
                                        <?php the_post_thumbnail('medium_large', array(
                                            'class' => 'absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-110',
                                            'sizes' => '(max-width: 768px) 100vw, 400px',
                                        )); ?>
                                    <?php else: ?>
                                        <span class="absolute inset-0 bg-primary/20"></span>
                                    <?php endif; ?>

                                    <span class="absolute inset-0 bg-gradient-to-t from-zinc-950 via-zinc-950/20 to-transparent" aria-hidden="true"></span>
                                    <span class="absolute bottom-0 p-6 block">
                                        <?php $cats = get_the_category(); if (!empty($cats)): ?>
                                            <span class="bg-primary text-white text-[10px] font-black px-2 py-0.5 rounded-lg uppercase mb-3 inline-block">
                                                <?php echo esc_html($cats[0]->name); ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="text-white text-xl font-bold leading-tight group-hover:underline block">
                                            <?php the_title(); ?>
                                        </span>
                                    </span>
                                </a>
                            </article>
                        <?php endwhile; wp_reset_postdata(); ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Latest Articles -->
            <section>
                <div class="flex items-center justify-between mb-8 border-b border-gray-100 dark:border-white/5 pb-4">
                    <h2 class="text-2xl font-black tracking-tight dark:text-white">Berita Terbaru</h2>
                </div>
                <div class="space-y-8">
                    <?php if (have_posts()): ?>
                        <?php while (have_posts()): the_post(); ?>
                            <?php get_template_part('template-parts/content', 'card', array('layout' => 'list')); ?>
                        <?php endwhile; ?>

                        <!-- Pagination -->
                        <div class="py-10">
                            <?php the_posts_pagination(array(
                                'prev_text' => '<span class="material-symbols-outlined">chevron_left</span>',
                                'next_text' => '<span class="material-symbols-outlined">chevron_right</span>',
                                'class' => 'mobilenews-pagination',
                            )); ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-12 bg-gray-50 dark:bg-zinc-900/50 rounded-3xl">
                            <p class="text-gray-500">Belum ada berita yang diterbitkan.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</main>

<?php
get_footer();
