<?php

declare(strict_types=1);

namespace Tangible\Foundation;

\defined('ABSPATH') || exit;

/**
 * What a plugin is: the four facts every Tangible package needs to know about it.
 *
 * A plugin makes one of these in its main file and hands the same object to each
 * package it uses. It is a value: nothing here adds a hook, stores anything or
 * prints anything, and it can't change once made.
 *
 * Everything else about the plugin is derived from `file`, never passed in.
 */
final readonly class Plugin {
    /**
     * @param string $slug The stable identifier: lowercase letters, digits, hyphens and underscores, starting with a letter or digit. Packages keep their records under it, so it never changes once released.
     * @param string $title the name people see
     * @param string $version the plugin's version, as its header states it
     * @param string $file the main plugin file: `__FILE__` there
     *
     * @throws \InvalidArgumentException when a value is empty, or the slug isn't a valid identifier
     */
    public function __construct(
        public string $slug,
        public string $title,
        public string $version,
        public string $file,
    ) {
        if (1 !== preg_match('/^[a-z0-9][a-z0-9_-]*$/D', $slug)) {
            throw new \InvalidArgumentException(esc_html("Plugin: the slug \"{$slug}\" must be lowercase letters, digits, hyphens and underscores, starting with a letter or digit"));
        }
        foreach (['title' => $title, 'version' => $version, 'file' => $file] as $name => $value) {
            if ('' === trim($value)) {
                throw new \InvalidArgumentException(esc_html("Plugin: \"{$slug}\" has an empty {$name}"));
            }
        }
    }

    /** How WordPress names the plugin, e.g. `my-plugin/my-plugin.php`. */
    public function basename(): string {
        return plugin_basename($this->file);
    }

    /**
     * A path inside the plugin's folder. With no argument, the folder itself,
     * with a trailing slash.
     */
    public function path(string $relative = ''): string {
        return plugin_dir_path($this->file).ltrim($relative, '/');
    }

    /**
     * A URL inside the plugin's folder. With no argument, the folder itself,
     * with a trailing slash.
     */
    public function url(string $relative = ''): string {
        $relative = ltrim($relative, '/');

        return '' === $relative ? plugin_dir_url($this->file) : plugins_url($relative, $this->file);
    }
}
