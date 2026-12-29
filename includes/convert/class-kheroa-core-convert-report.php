<?php
/**
 * Conversion report.
 *
 * Every element records what happened to it, and every parameter whose value
 * differs from the builder's default and was not converted is listed, so nothing is
 * lost silently.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Collects per-element results.
 */
class Kheroa_Core_Convert_Report {

	/**
	 * Regular expression for the shortcodes of the builder being converted, to
	 * list the ones that remain inside text. Empty when it has none.
	 *
	 * @var string
	 */
	public string $shortcodes = '';

	/**
	 * Counts per element and status.
	 *
	 * @var array<string,array<string,int>>
	 */
	private array $elements = array();

	/**
	 * Parameters not converted: element → param → example value.
	 *
	 * @var array<string,array<string,string>>
	 */
	private array $params = array();

	/**
	 * Free-form notes: element → note → count.
	 *
	 * @var array<string,array<string,int>>
	 */
	private array $notes = array();

	/**
	 * Record one converted element.
	 *
	 * @param string $tag    Element.
	 * @param string $status converted|approximated|kept|unsupported.
	 * @return void
	 */
	public function element( string $tag, string $status ): void {
		$this->elements[ $tag ][ $status ] = ( $this->elements[ $tag ][ $status ] ?? 0 ) + 1;
	}

	/**
	 * Record a parameter that had no conversion.
	 *
	 * @param string $tag   Element.
	 * @param string $param Parameter.
	 * @param string $value Value found.
	 * @return void
	 */
	public function param( string $tag, string $param, string $value ): void {
		if ( ! isset( $this->params[ $tag ][ $param ] ) ) {
			$this->params[ $tag ][ $param ] = mb_substr( $value, 0, 80 );
		}
	}

	/**
	 * Record a note.
	 *
	 * @param string $tag  Element.
	 * @param string $note Short code for the situation.
	 * @param string $info Extra detail.
	 * @return void
	 */
	public function note( string $tag, string $note, string $info = '' ): void {
		$key                         = $note . ( '' !== $info ? ':' . $info : '' );
		$this->notes[ $tag ][ $key ] = ( $this->notes[ $tag ][ $key ] ?? 0 ) + 1;
	}

	/**
	 * Report as an array.
	 *
	 * @return array<string,mixed>
	 */
	public function to_array(): array {
		ksort( $this->elements );
		ksort( $this->params );
		ksort( $this->notes );
		// Objects, not lists, even when empty: consumers read them as maps.
		return array(
			'elements'           => (object) $this->elements,
			'unconverted_params' => (object) $this->params,
			'notes'              => (object) $this->notes,
		);
	}
}
