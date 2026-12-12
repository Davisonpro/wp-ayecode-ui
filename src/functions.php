<?php
/**
 * Global helper functions for AyeCode UI.
 *
 * The aui() function is the public API, defined here so every package copy has it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'aui' ) ) {
	/**
	 * Return the AUI singleton for rendering components.
	 *
	 * @return \AyeCode\UI\AUI|null
	 */
	function aui(): ?\AyeCode\UI\AUI {
		return \AyeCode\UI\AUI::instance();
	}
}
