<?php

namespace Config;

use App\Filters\AdminFilter;
use App\Filters\BatasUnggahFilter;
use App\Filters\CatatPengunjung;
use App\Filters\CsrfFilter;
use App\Filters\PerkecilHtml;
use App\Filters\ProsesBerkasFilter;
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        // Turunan filter bawaan: pesan galat berbahasa Indonesia (F7-24, K118).
        'csrf'            => CsrfFilter::class,
        'toolbar'         => DebugToolbar::class,
        'honeypot'        => Honeypot::class,
        'invalidchars'    => InvalidChars::class,
        'secureheaders'   => SecureHeaders::class,
        'cors'            => Cors::class,
        'forcehttps'      => ForceHTTPS::class,
        'pagecache'       => PageCache::class,
        'performance'     => PerformanceMetrics::class,
        'admin'           => AdminFilter::class,
        'batasunggah'     => BatasUnggahFilter::class,
        'perkecilhtml'    => PerkecilHtml::class,
        'catatpengunjung' => CatatPengunjung::class,
        'prosesberkas'    => ProsesBerkasFilter::class,
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'forcehttps', // Force Global Secure Requests
            'pagecache',  // Web Page Caching
        ],
        'after' => [
            'pagecache',   // Web Page Caching
            'performance', // Performance Metrics
            // Unggah dan unduh di latar (K374): pengalihan untuk permintaan
            // berkepala `X-Proses-Berkas` menjadi JSON `{alamat}`. Di sini,
            // bukan di `globals`, supaya pengalihan dari penyaring *before*
            // (belum masuk, CSRF, kiriman kebesaran) juga ikut.
            'prosesberkas',
            'toolbar',     // Debug Toolbar
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array{
     *     before: array<string, array{except: list<string>|string}>|list<string>,
     *     after: array<string, array{except: list<string>|string}>|list<string>
     * }
     */
    public array $globals = [
        'before' => [
            // 'honeypot',
            // Harus sebelum `csrf`: kiriman `POST` yang melebihi `post_max_size`
            // kehilangan token CSRF, jadi dialihkan dulu dengan pesan ramah.
            'batasunggah',
            'csrf',
            // 'invalidchars',
        ],
        'after' => [
            // 'honeypot',
            // Kepala keamanan (K67): X-Frame-Options, X-Content-Type-Options,
            // Referrer-Policy, dan lainnya di setiap jawaban, termasuk PDF,
            // Excel, dan gambar admin.
            'secureheaders',
            'perkecilhtml', // hanya bila `aplikasi.minify = true` dan jawaban `text/html`
            // Catatan pengunjung halaman publik (K102); halaman admin tidak dicatat.
            'catatpengunjung' => ['except' => ['admin', 'admin/*']],
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [];
}
