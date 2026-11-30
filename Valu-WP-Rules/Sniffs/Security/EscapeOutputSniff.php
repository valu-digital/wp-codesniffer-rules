<?php
/**
 * Valu override of WordPress.Security.EscapeOutput.
 *
 * WPCS 3 does not recognise namespace-relative function calls such as
 * `Helpers\esc_wysiwyg()`: it reports the first name segment ("Helpers") as
 * unescaped output, and no ruleset property changes that. This sniff passes
 * such calls to WPCS under their name as written (e.g. `Helpers\esc_wysiwyg`),
 * so they can be listed in customAutoEscapedFunctions / customEscapingFunctions.
 *
 * The namespace is chosen so that the sniff code stays
 * `WordPress.Security.EscapeOutput`: existing phpcs:ignore annotations and
 * ruleset properties keep working unchanged.
 */

namespace ValuWPRules\WordPress\Sniffs\Security;

use PHP_CodeSniffer\Util\Tokens;
use WordPressCS\WordPress\Sniffs\Security\EscapeOutputSniff as WPCSEscapeOutputSniff;

final class EscapeOutputSniff extends WPCSEscapeOutputSniff {

	/**
	 * Hide the namespace prefix of qualified function calls from the parent sniff,
	 * and give it the full qualified name as the function name instead.
	 *
	 * Only the sniff's own copy of the tokens is changed, and it is restored afterwards.
	 *
	 * @param int    $start The position to start checking from.
	 * @param int    $end   The position to stop the check at.
	 * @param string $code  The error code to use.
	 *
	 * @return int
	 */
	protected function check_code_is_escaped( $start, $end, $code = 'OutputNotEscaped' ) {
		// WPCS lowercases the called name but not the configured names, so `Helpers\…` would never match.
		$this->customAutoEscapedFunctions = array_map( 'strtolower', (array) $this->customAutoEscapedFunctions );
		$this->customEscapingFunctions    = array_map( 'strtolower', (array) $this->customEscapingFunctions );

		$original_tokens = $this->tokens;

		for ( $i = $start; $i < $end; $i++ ) {
			if ( ! $this->is_name_part( $i ) ) {
				continue;
			}

			$first = $i;
			$name  = '';
			while ( $i < $end && $this->is_name_part( $i ) ) {
				$name .= $this->tokens[ $i ]['content'];
				++$i;
			}
			$last = $i - 1;
			$i    = $last;

			// Unqualified and fully qualified global names are already handled by WPCS.
			$name = ltrim( $name, '\\' );
			if ( false === strpos( $name, '\\' ) ) {
				continue;
			}

			$next = $this->phpcsFile->findNext( Tokens::$emptyTokens, ( $last + 1 ), null, true );
			$prev = $this->phpcsFile->findPrevious( Tokens::$emptyTokens, ( $first - 1 ), null, true );
			if ( false === $next
				|| \T_OPEN_PARENTHESIS !== $this->tokens[ $next ]['code']
				|| ( false !== $prev && \T_NEW === $this->tokens[ $prev ]['code'] )
			) {
				continue;
			}

			for ( $k = $first; $k < $last; $k++ ) {
				$this->tokens[ $k ]['code'] = \T_WHITESPACE;
				$this->tokens[ $k ]['type'] = 'T_WHITESPACE';
			}
			$this->tokens[ $last ]['content'] = $name;
		}

		try {
			return parent::check_code_is_escaped( $start, $end, $code );
		} finally {
			$this->tokens = $original_tokens;
		}
	}

	/**
	 * Whether the token can be part of a (qualified) name.
	 *
	 * @param int $ptr Token position.
	 *
	 * @return bool
	 */
	private function is_name_part( $ptr ) {
		return \T_STRING === $this->tokens[ $ptr ]['code'] || \T_NS_SEPARATOR === $this->tokens[ $ptr ]['code'];
	}
}
