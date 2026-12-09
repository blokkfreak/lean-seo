<?php
declare(strict_types=1);

namespace LeanSEO\Utils;

defined( 'ABSPATH' ) || exit;

/**
 * Hilfs-Trait zur gebundenen Registrierung und Entfernung von WordPress-Hooks.
 */
trait HookerTrait {

	/**
	 * Registriert eine Action an $this.
	 */
	protected function action( string $tag, string $method, int $priority = 10, int $accepted_args = 1 ): bool {
		return add_action( $tag, [ $this, $method ], $priority, $accepted_args );
	}

	/**
	 * Registriert einen Filter an $this.
	 */
	protected function filter( string $tag, string $method, int $priority = 10, int $accepted_args = 1 ): bool {
		return add_filter( $tag, [ $this, $method ], $priority, $accepted_args );
	}

	/**
	 * Entfernt eine Action von $this.
	 */
	protected function remove_action( string $tag, string $method, int $priority = 10 ): bool {
		return remove_action( $tag, [ $this, $method ], $priority );
	}

	/**
	 * Entfernt einen Filter von $this.
	 */
	protected function remove_filter( string $tag, string $method, int $priority = 10 ): bool {
		return remove_filter( $tag, [ $this, $method ], $priority );
	}
}
