<?php
/**
 * Best-effort presentation only. Reports never take free text.
 *
 * @package Debugora
 */

namespace Debugora;

final class Privacy {
	/**
	 * Hide ambiguous records entirely. For assignments hide the remainder,
	 * including spaces, broken quotes, extra headers and more credentials.
	 */
	public static function message( array $group ): string {
		$text   = $group['message'];
		$hidden = __( '[MESSAGE HIDDEN]', 'debugora' );
		if ( $group['cut'] || 'unknown' === $group['severity'] || '' === $text || strlen( $text ) > 4096 ||
			0 !== preg_match( '/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]/u', $text ) ) {
			return $hidden;
		}

		$rules = array(
			'~(?:pass(?:word|phrase|wd|code)?|pwd|pswd).*~i' => __( '[PASSWORD HIDDEN]', 'debugora' ),
			'~(?:api[ _-]?key|x-api-key).*~i' => __( '[API KEY HIDDEN]', 'debugora' ),
			'~(?:token|bearer|authorization|jwt|(?<![a-z0-9_-])[a-z0-9_-]{6,}\.[a-z0-9_-]{6,}\.[a-z0-9_-]{4,}).*~i' => __( '[TOKEN HIDDEN]', 'debugora' ),
			'~(?:cookie|session|phpsessid|\bsid\b|credentials?|secret|private[ _-]?key|-----BEGIN|(?:sk|pk)[_-](?:test|live)[_-]|(?:db|database)[ _-]?(?:name|host|user|url)|dsn|auth|signature|(?:access|client|signing|consumer)[ _-]?key|[?&][^&?\s=]+=|\b(?:key|user|username|pin|code)\b["\x27 ]*[:=]).*~i' => __( '[SENSITIVE VALUE HIDDEN]', 'debugora' ),
			'~(?<!\S)\S*://.*|\bwww\..*|(?:^|\s)[a-z0-9.-]+\.[a-z]{2,}[/?].*~i' => __( '[URL HIDDEN]', 'debugora' ),
			'~(?<!\S)\S*@\S*~u'               => __( '[EMAIL HIDDEN]', 'debugora' ),
			'~(?:\d{1,3}\.){3}\d{1,3}|(?:[a-f0-9]{0,4}:){2,8}[a-f0-9:.%]*~i' => __( '[IP HIDDEN]', 'debugora' ),
			'~\+?\d(?:[ ().-]*\d){6,15}~'     => __( '[PHONE HIDDEN]', 'debugora' ),
			'~(?:[a-z]:[\\\\/]|[/\\\\]).*~i'  => __( '[PATH HIDDEN]', 'debugora' ),
		);
		foreach ( $rules as $pattern => $label ) {
			$text = preg_replace_callback( $pattern, static fn() => $label, $text );
			if ( null === $text ) {
				return $hidden;
			}
		}
		return $text;
	}
}
