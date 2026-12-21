<?php

declare(strict_types=1);

use Tangible\Foundation\Plugin;

/**
 * A Plugin is four stated facts, checked once, and what follows from the file.
 */
class PluginTest extends WP_UnitTestCase {
    private static function example(array $with = []): Plugin {
        $facts = $with + [
            'slug' => 'example',
            'title' => 'Example',
            'version' => '1.2.3',
            'file' => WP_PLUGIN_DIR.'/example/example.php',
        ];

        return new Plugin($facts['slug'], $facts['title'], $facts['version'], $facts['file']);
    }

    public function test_it_holds_the_four_facts_under_their_final_names(): void {
        $plugin = self::example();

        $this->assertSame('example', $plugin->slug);
        $this->assertSame('Example', $plugin->title);
        $this->assertSame('1.2.3', $plugin->version);
        $this->assertSame(WP_PLUGIN_DIR.'/example/example.php', $plugin->file);
        $this->assertSame(['slug', 'title', 'version', 'file'], array_keys(get_object_vars($plugin)));
    }

    public function test_it_can_be_made_with_named_arguments(): void {
        $plugin = new Plugin(file: WP_PLUGIN_DIR.'/example/example.php', version: '1.2.3', title: 'Example', slug: 'example');

        $this->assertSame('example', $plugin->slug);
    }

    public function test_it_cannot_change_once_made(): void {
        $plugin = self::example();

        $this->expectException(Error::class);
        $plugin->slug = 'other'; // @phpstan-ignore-line
    }

    public function test_it_cannot_grow_new_properties(): void {
        $plugin = self::example();

        $this->expectException(Error::class);
        $plugin->extra = true; // @phpstan-ignore-line
    }

    /** @dataProvider good_slugs */
    public function test_it_accepts_identifier_slugs(string $slug): void {
        $this->assertSame($slug, self::example(['slug' => $slug])->slug);
    }

    public static function good_slugs(): array {
        return [['example'], ['design-upgrade-pro'], ['tangible_seo'], ['h5p'], ['2fa-helper']];
    }

    /** @dataProvider bad_slugs */
    public function test_it_refuses_slugs_that_are_not_identifiers(string $slug): void {
        $this->expectException(InvalidArgumentException::class);
        self::example(['slug' => $slug]);
    }

    public static function bad_slugs(): array {
        return [[''], ['Example'], ['my plugin'], ['-example'], ['_example'], ['example/example.php'], ['exämple'], ["example\n"]];
    }

    /** @dataProvider facts_that_cannot_be_empty */
    public function test_it_refuses_an_empty_fact(string $name): void {
        $this->expectException(InvalidArgumentException::class);
        self::example([$name => '']);
    }

    /** @dataProvider facts_that_cannot_be_empty */
    public function test_it_refuses_a_blank_fact(string $name): void {
        $this->expectException(InvalidArgumentException::class);
        self::example([$name => '  ']);
    }

    public static function facts_that_cannot_be_empty(): array {
        return [['title'], ['version'], ['file']];
    }

    public function test_the_basename_is_how_wordpress_names_the_plugin(): void {
        $this->assertSame('example/example.php', self::example()->basename());
    }

    public function test_paths_resolve_inside_the_plugins_folder(): void {
        $plugin = self::example();

        $this->assertSame(WP_PLUGIN_DIR.'/example/', $plugin->path());
        $this->assertSame(WP_PLUGIN_DIR.'/example/assets/logo.svg', $plugin->path('assets/logo.svg'));
        $this->assertSame($plugin->path('assets/logo.svg'), $plugin->path('/assets/logo.svg'));
    }

    public function test_urls_resolve_inside_the_plugins_folder(): void {
        $plugin = self::example();

        $this->assertSame(WP_PLUGIN_URL.'/example/', $plugin->url());
        $this->assertSame(WP_PLUGIN_URL.'/example/assets/logo.svg', $plugin->url('assets/logo.svg'));
        $this->assertSame($plugin->url('assets/logo.svg'), $plugin->url('/assets/logo.svg'));
        $this->assertSame($plugin->url(), $plugin->url('/'));
    }

    public function test_urls_go_through_wordpress_so_sites_can_filter_them(): void {
        $filter = static fn (string $url): string => str_replace('http://', 'https://cdn.', $url);
        add_filter('plugins_url', $filter);

        $this->assertStringStartsWith('https://cdn.', self::example()->url('assets/logo.svg'));
        $this->assertStringStartsWith('https://cdn.', self::example()->url());
    }

    public function test_making_one_adds_no_hooks_and_stores_nothing(): void {
        global $wp_filter, $wpdb;
        $hooks = array_map(static fn ($hook) => count($hook->callbacks), $wp_filter);
        $queries = $wpdb->num_queries;

        $plugin = self::example();
        $plugin->basename();
        $plugin->path('a');

        $this->assertSame($hooks, array_map(static fn ($hook) => count($hook->callbacks), $wp_filter));
        $this->assertSame($queries, $wpdb->num_queries);
    }
}
