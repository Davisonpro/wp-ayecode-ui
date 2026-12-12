<?php
/**
 * AyeCode UI Package Loader
 *
 * Sole entry point for the package; registers hooks only, no business logic.
 *
 * @package AyeCode\UI
 */

namespace AyeCode\UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loader class.
 *
 * Instantiated once by the package loader; the only place hooks are registered.
 */
class Loader {

	/**
	 * Register all package hooks.
	 */
	public function __construct() {
		// Test page (/?preview-aui) overrides settings before the first (cached) read.
		add_filter( 'ayecode-ui-settings', [ Preview::instance(), 'filter_settings' ], 20 );

		// Core init: settings, constants, body classes.
		add_action( 'init', array( SettingsOrchestrator::instance(), 'init' ) );

		// Front end performance switches for the BlockStrap setup; hooks before init.
		Performance::instance()->register_hooks();

		// Register settings with WordPress.
		add_action( 'admin_init', array( SettingsOrchestrator::instance(), 'register_settings' ) );

		// Test page, admins only.
		add_action( 'template_redirect', [ Preview::instance(), 'send_headers' ] );
		add_filter( 'template_include', [ Preview::instance(), 'template' ], 99 );
		add_filter( 'wp_robots', [ Preview::instance(), 'robots' ] );
		add_filter( 'pre_get_document_title', [ Preview::instance(), 'document_title' ] );
		add_filter( 'body_class', [ Preview::instance(), 'body_class' ] );
		add_action( 'wp_enqueue_scripts', [ Preview::instance(), 'enqueue' ], 20 );

		// Register all assets early so they can be conditionally enqueued.
		add_action( 'wp_enqueue_scripts', array( AssetManager::instance(), 'register_assets' ), 1 );
		add_action( 'admin_enqueue_scripts', array( AssetManager::instance(), 'register_assets' ), 1 );

		// Lazy-loading: detect AyeCode blocks during render and enqueue if found.
		add_filter( 'render_block', array( AssetManager::instance(), 'detect_ayecode_blocks' ), 10, 2 );
		add_action( 'wp_super_duper_rendered', array( AssetManager::instance(), 'detect_super_duper_output' ) );
		add_action( 'wp_head', array( AssetManager::instance(), 'enqueue_if_detected' ), 7 );

		// render_block fires after wp_head, so ask again in the footer, where a late stylesheet prints.
		add_action( 'wp_footer', array( AssetManager::instance(), 'enqueue_if_detected' ), 7 );

		// Theme-dependent hooks; BLOCKSTRAP_VERSION is defined after plugins_loaded.
		add_action( 'after_setup_theme', [ $this, 'register_theme_hooks' ], 20 );

		// Admin notices and fix handler.
		add_action( 'admin_notices', array( Admin::instance(), 'show_admin_style_notice' ) );
		add_action( 'admin_init', array( Admin::instance(), 'maybe_fix_admin_settings' ) );
		add_action( 'admin_init', array( Admin::instance(), 'maybe_enable_seen_blocks' ) );
		add_action( 'admin_notices', array( Admin::instance(), 'show_seen_blocks_notice' ) );
	}

	/**
	 * Register the hooks that depend on the active theme.
	 *
	 * BlockStrap gets palette colors in the block pickers; other themes get the Customizer section.
	 * customize_register would add a Customize menu to a block theme, so BlockStrap skips it.
	 *
	 * @return void
	 */
	public function register_theme_hooks(): void {
		if ( defined( 'BLOCKSTRAP_VERSION' ) ) {
			add_filter( 'sd_get_aui_colors', [ Customizer::instance(), 'add_palette_colors' ], 10, 2 );
			add_filter( 'sd_get_aui_colors_flat', [ Customizer::instance(), 'add_palette_colors_flat' ], 10, 2 );
		} else {
			add_action( 'customize_register', [ Customizer::instance(), 'register_customizer_settings' ] );
		}
	}
}
