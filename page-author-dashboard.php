<?php
/**
 * Template Name: Author Dashboard
 */

if (!defined('ABSPATH')) {
    exit;
}

// Access Control
if (!is_user_logged_in()) {
    auth_redirect();
}

get_header();

$current_user = wp_get_current_user();
$user_id = $current_user->ID;
$user_avatar_url = get_avatar_url($user_id, array('size' => 96));

// Real statistics (no placeholder/random data).
$published_count = count_user_posts($user_id, 'post', true);
$draft_query = new WP_Query(array(
    'author'         => $user_id,
    'post_type'      => 'post',
    'post_status'    => array('draft', 'pending'),
    'posts_per_page' => 1,
    'fields'         => 'ids',
    'no_found_rows'  => false,  // need found_posts for count
));
$draft_count = (int) $draft_query->found_posts;
wp_reset_postdata();

$role_label = 'Member';
if (!empty($current_user->roles)) {
    $role_names = wp_roles()->get_names();
    $primary_role = reset($current_user->roles);
    if (isset($role_names[$primary_role])) {
        $role_label = translate_user_role($role_names[$primary_role]);
    }
}

// Recent Stories Query
$recent_stories = new WP_Query(array(
    'author' => $user_id,
    'post_type' => 'post',
    'post_status' => array('publish', 'draft', 'pending', 'future'),
    'posts_per_page' => 5,
    'ignore_sticky_posts' => 1,
    'no_found_rows' => true,
));

// Trending / Editorial Query (Site-wide, most viewed)
$trending_query = mobilenews_trending_query(3);
?>

<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-10">
    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Dashboard Sidebar Navigation -->
        <aside class="w-full lg:w-64 shrink-0">
            <div class="bg-white dark:bg-zinc-900 rounded-2xl border border-gray-100 dark:border-zinc-800 p-4 space-y-1 lg:sticky lg:top-24">
                <div class="flex items-center gap-3 px-3 py-2 mb-2">
                    <div class="size-9 bg-primary rounded-lg flex items-center justify-center text-white">
                        <span class="material-symbols-outlined text-xl" aria-hidden="true">newspaper</span>
                    </div>
                    <span class="font-bold text-lg tracking-tight dark:text-white">Dashboard</span>
                </div>
                <a class="flex items-center gap-3 px-3 py-2 rounded-xl bg-primary/10 text-primary" href="<?php echo esc_url(get_permalink(get_queried_object_id())); ?>" aria-current="page">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">dashboard</span>
                    <span class="text-sm font-semibold">Ringkasan</span>
                </a>
                <a class="flex items-center gap-3 px-3 py-2 rounded-xl text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-zinc-800" href="<?php echo esc_url(admin_url('edit.php')); ?>">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">article</span>
                    <span class="text-sm font-medium">Tulisan Saya</span>
                </a>
                <a class="flex items-center gap-3 px-3 py-2 rounded-xl text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-zinc-800" href="<?php echo esc_url(admin_url('post-new.php')); ?>">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">add_box</span>
                    <span class="text-sm font-medium">Tulis Baru</span>
                </a>
                <a class="flex items-center gap-3 px-3 py-2 rounded-xl text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-zinc-800" href="<?php echo esc_url(admin_url('profile.php')); ?>">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">person</span>
                    <span class="text-sm font-medium">Profil</span>
                </a>
                <a class="flex items-center gap-3 px-3 py-2 rounded-xl text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-zinc-800" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">logout</span>
                    <span class="text-sm font-medium">Keluar</span>
                </a>
                <div class="pt-3 mt-3 border-t border-gray-100 dark:border-zinc-800">
                    <a href="<?php echo esc_url(admin_url('post-new.php')); ?>"
                        class="w-full bg-primary hover:brightness-110 text-white rounded-xl py-2.5 text-sm font-bold transition-colors flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-sm" aria-hidden="true">add</span>
                        Buat Post Baru
                    </a>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 min-w-0">
            <header class="mb-8 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <img alt="" src="<?php echo esc_url($user_avatar_url); ?>" class="size-14 rounded-full object-cover border border-gray-200 dark:border-zinc-700" />
                    <div>
                        <h1 class="text-2xl md:text-3xl font-black tracking-tight text-gray-900 dark:text-white">
                            Selamat datang, <?php echo esc_html($current_user->first_name ?: $current_user->display_name); ?>!
                        </h1>
                        <p class="text-gray-500 text-sm mt-1">Ringkasan konten dan performa tulisan Anda.</p>
                    </div>
                </div>
            </header>

            <!-- Quick Stats Grid -->
            <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">
                <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-gray-100 dark:border-zinc-800 shadow-sm">
                    <div class="p-2 w-fit bg-primary/10 rounded-lg text-primary mb-4">
                        <span class="material-symbols-outlined" aria-hidden="true">article</span>
                    </div>
                    <p class="text-sm font-medium text-gray-500">Artikel Tayang</p>
                    <p class="text-2xl font-bold mt-1 tracking-tight dark:text-white tabular-nums"><?php echo number_format_i18n($published_count); ?></p>
                </div>
                <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-gray-100 dark:border-zinc-800 shadow-sm">
                    <div class="p-2 w-fit bg-orange-100 dark:bg-orange-900/30 rounded-lg text-orange-600 dark:text-orange-400 mb-4">
                        <span class="material-symbols-outlined" aria-hidden="true">edit_note</span>
                    </div>
                    <p class="text-sm font-medium text-gray-500">Draft &amp; Review</p>
                    <p class="text-2xl font-bold mt-1 tracking-tight dark:text-white tabular-nums"><?php echo number_format_i18n($draft_count); ?></p>
                </div>
                <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-gray-100 dark:border-zinc-800 shadow-sm">
                    <div class="p-2 w-fit bg-blue-100 dark:bg-blue-900/30 rounded-lg text-blue-600 dark:text-blue-400 mb-4">
                        <span class="material-symbols-outlined" aria-hidden="true">calendar_month</span>
                    </div>
                    <p class="text-sm font-medium text-gray-500">Bergabung Sejak</p>
                    <p class="text-2xl font-bold mt-1 tracking-tight dark:text-white tabular-nums"><?php echo esc_html(wp_date('Y', strtotime($current_user->user_registered))); ?></p>
                </div>
                <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-gray-100 dark:border-zinc-800 shadow-sm">
                    <div class="p-2 w-fit bg-primary rounded-lg text-white mb-4">
                        <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                    </div>
                    <p class="text-sm font-medium text-gray-500">Peran Akun</p>
                    <p class="text-2xl font-bold mt-1 tracking-tight dark:text-white"><?php echo esc_html($role_label); ?></p>
                </div>
            </section>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
                <!-- Recent Stories Table -->
                <div class="xl:col-span-2 space-y-6">
                    <div class="bg-white dark:bg-zinc-900 rounded-2xl border border-gray-100 dark:border-zinc-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100 dark:border-zinc-800 flex justify-between items-center">
                            <h2 class="font-bold text-lg dark:text-white">Tulisan Terbaru</h2>
                            <a class="text-primary text-sm font-semibold hover:underline" href="<?php echo esc_url(admin_url('edit.php')); ?>">Lihat Semua</a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left">
                                <thead class="bg-gray-50 dark:bg-zinc-800/50">
                                    <tr>
                                        <th class="px-6 py-3 text-xs font-bold text-gray-500 uppercase">Judul</th>
                                        <th class="px-6 py-3 text-xs font-bold text-gray-500 uppercase">Status</th>
                                        <th class="px-6 py-3 text-xs font-bold text-gray-500 uppercase">Kategori</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-zinc-800">
                                    <?php if ($recent_stories->have_posts()): ?>
                                        <?php while ($recent_stories->have_posts()):
                                            $recent_stories->the_post(); ?>
                                            <tr class="hover:bg-gray-50 dark:hover:bg-zinc-800/50 transition-colors">
                                                <td class="px-6 py-4">
                                                    <div class="font-semibold text-sm line-clamp-1">
                                                        <?php $edit_link = get_edit_post_link(get_the_ID()); ?>
                                                        <?php if ($edit_link): ?>
                                                            <a href="<?php echo esc_url($edit_link); ?>" class="dark:text-white hover:text-primary"><?php the_title(); ?></a>
                                                        <?php else: ?>
                                                            <span class="dark:text-white"><?php the_title(); ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="text-xs text-gray-400 mt-1">
                                                        <?php mobilenews_the_time('human'); ?>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <?php
                                                    $status = get_post_status();
                                                    $badge_class = 'bg-gray-100 text-gray-800';
                                                    if ('publish' === $status) {
                                                        $badge_class = 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400';
                                                    } elseif ('draft' === $status) {
                                                        $badge_class = 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-400';
                                                    } elseif ('pending' === $status) {
                                                        $badge_class = 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400';
                                                    } elseif ('future' === $status) {
                                                        $badge_class = 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400';
                                                    }
                                                    ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo esc_attr($badge_class); ?> capitalize">
                                                        <?php echo esc_html($status); ?>
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-400">
                                                        <?php
                                                        $cat = get_the_category();
                                                        echo !empty($cat) ? esc_html($cat[0]->name) : '-';
                                                        ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile;
                                        wp_reset_postdata(); ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" class="px-6 py-8 text-center text-gray-500 text-sm">Anda belum menulis artikel apa pun.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Trending & Tips Sidebar -->
                <div class="space-y-8">
                    <div class="bg-primary text-white rounded-2xl shadow-lg p-6 relative overflow-hidden">
                        <div class="relative z-10">
                            <h3 class="text-xl font-bold mb-2">Tips Redaksi</h3>
                            <p class="text-white/80 text-sm mb-4">Laporan dengan foto jelas, judul kuat, dan lokasi lengkap lebih cepat diverifikasi dan ditayangkan.</p>
                            <a href="<?php echo esc_url(admin_url('post-new.php')); ?>"
                                class="inline-block bg-white text-primary px-4 py-2 rounded-lg text-xs font-bold hover:bg-gray-100 transition-colors">Tulis Sekarang</a>
                        </div>
                        <span class="material-symbols-outlined absolute -right-4 -bottom-4 text-white/10 text-9xl" aria-hidden="true">campaign</span>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 rounded-2xl border border-gray-100 dark:border-zinc-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100 dark:border-zinc-800 flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary" aria-hidden="true">trending_up</span>
                            <h2 class="font-bold dark:text-white">Sedang Populer</h2>
                        </div>
                        <div class="p-6 space-y-5">
                            <?php if ($trending_query->have_posts()):
                                $count = 1;
                                while ($trending_query->have_posts()):
                                    $trending_query->the_post();
                                    ?>
                                    <div class="flex items-start gap-4">
                                        <span class="text-2xl font-black text-gray-100 dark:text-zinc-800" aria-hidden="true">
                                            <?php echo esc_html(str_pad($count, 2, '0', STR_PAD_LEFT)); ?>
                                        </span>
                                        <div>
                                            <div class="text-sm font-bold line-clamp-2">
                                                <a href="<?php the_permalink(); ?>" class="dark:text-white hover:text-primary"><?php the_title(); ?></a>
                                            </div>
                                            <div class="text-[11px] text-gray-500 uppercase tracking-tighter">
                                                <?php comments_number('0 Komentar', '1 Komentar', '% Komentar'); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php $count++; endwhile;
                                wp_reset_postdata(); endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php get_footer(); ?>
