<?php
/**
 * Registry for audio providers.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds the available audio providers.
 */
class MAPC_Audio_Providers {

	/**
	 * Registered providers keyed by id.
	 *
	 * @var MAPC_Audio_Provider[]
	 */
	private $providers = array();

	/**
	 * Register the providers that ship with the plugin.
	 *
	 * @return void
	 */
	public function register_defaults() {
		$this->register( new MAPC_Provider_Local() );
		$this->register( new MAPC_Provider_SoundCloud() );
		$this->register( new MAPC_Provider_Audius() );
		$this->register( new MAPC_Provider_YouTube() );
		$this->register( new MAPC_Provider_External() );
	}

	/**
	 * Register a provider.
	 *
	 * @param MAPC_Audio_Provider $provider Provider instance.
	 * @return void
	 */
	public function register( MAPC_Audio_Provider $provider ) {
		$this->providers[ $provider->get_id() ] = $provider;
	}

	/**
	 * Get a provider by id.
	 *
	 * @param string $id Provider id.
	 * @return MAPC_Audio_Provider|null
	 */
	public function get( $id ) {
		return isset( $this->providers[ $id ] ) ? $this->providers[ $id ] : null;
	}

	/**
	 * All registered providers.
	 *
	 * @return MAPC_Audio_Provider[]
	 */
	public function all() {
		return $this->providers;
	}

	/**
	 * Provider ids.
	 *
	 * @return string[]
	 */
	public function ids() {
		return array_keys( $this->providers );
	}

	/**
	 * Default provider id.
	 *
	 * @return string
	 */
	public function default_id() {
		$ids = $this->ids();
		return isset( $ids[0] ) ? $ids[0] : 'local';
	}
}
