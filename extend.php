<?php

use ErnestDefoe\Salvage\Api;
use ErnestDefoe\Salvage\Console\WorkCommand;
use ErnestDefoe\Salvage\Listener\TrackPostLinks;
use ErnestDefoe\Salvage\Provider;
use Flarum\Extend;
use Flarum\Foundation\Paths;
use Flarum\Http\UrlGenerator;
use Flarum\Post\CommentPost;
use Illuminate\Console\Scheduling\Event;

// extend.php runs on every request, so it never reads one of Salvage's own
// class constants (Settings::DEFAULTS, Mirror::DISK): that would autoload the
// class at boot and take every request down while a deploy is updating
// Composer's files. The literals below are kept in step with Settings::DEFAULTS
// and Mirror::DISK by ExtendPhpTest.
$settings = (new Extend\Settings())
    ->default('ernestdefoe-salvage.check_links', true)
    ->default('ernestdefoe-salvage.mirror_images', true)
    ->default('ernestdefoe-salvage.use_fof_upload', true)
    ->default('ernestdefoe-salvage.per_run', 40)
    ->default('ernestdefoe-salvage.recheck_days', 30)
    ->default('ernestdefoe-salvage.max_image_kb', 5120)
    ->default('ernestdefoe-salvage.daily_mb', 500)
    ->default('ernestdefoe-salvage.skip_domains', '')
    ->default('ernestdefoe-salvage.archive', true)
    ->default('ernestdefoe-salvage.auto_archive', false)
    ->default('ernestdefoe-salvage.flag_posts', false)
    ->default('ernestdefoe-salvage.scan_cursor', '');

return [
    // Only for flarum/flags: how a "broken link" flag reads. Without Flags,
    // the forum loads nothing of Salvage's.
    (new Extend\Conditional())
        ->whenExtensionEnabled('flarum-flags', fn () => [
            (new Extend\Frontend('forum'))
                ->js(__DIR__.'/js/dist/forum.js'),
        ]),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less'),

    new Extend\Locales(__DIR__.'/locale'),

    $settings,

    (new Extend\ServiceProvider())
        ->register(Provider::class),

    // Eloquent's own events, so posts saved by any code path are covered,
    // not only those saved through the API. Resolved only when a post saves.
    (new Extend\Event())
        ->listen('eloquent.saving: '.CommentPost::class, [TrackPostLinks::class, 'saving'])
        ->listen('eloquent.saved: '.CommentPost::class, [TrackPostLinks::class, 'saved']),

    // Mirrored images when FoF Upload is not used. A Flarum disk, so a forum
    // can point it at S3 or anywhere else like its other disks.
    (new Extend\Filesystem())
        ->disk('ernestdefoe-salvage', fn (Paths $paths, UrlGenerator $url) => [
            'root' => "$paths->public/assets/salvage",
            'url' => $url->to('forum')->path('assets/salvage'),
            'visibility' => 'public',
        ]),

    (new Extend\Routes('api'))
        ->get('/salvage/overview', 'salvage.overview', Api\OverviewController::class)
        ->get('/salvage/links', 'salvage.links', Api\LinksController::class)
        ->get('/salvage/links/{id:\d+}/posts', 'salvage.links.posts', Api\LinkPostsController::class)
        ->post('/salvage/links/{id:\d+}', 'salvage.links.decide', Api\DecideController::class)
        ->post('/salvage/scan', 'salvage.scan', Api\ScanController::class),

    (new Extend\Console())
        ->command(WorkCommand::class)
        ->schedule(WorkCommand::class, function (Event $event): void {
            $event->everyFiveMinutes();
        }),
];
