<?php
defined( 'ABSPATH' ) || exit;

function shc_ki_bots() {
	return array(
		array( 'GPTBot', 'OpenAI', 'Training' ),
		array( 'OAI-SearchBot', 'OpenAI', 'Suche' ),
		array( 'ChatGPT-User', 'OpenAI', 'Nutzerabruf' ),
		array( 'ClaudeBot', 'Anthropic', 'Training' ),
		array( 'Claude-SearchBot', 'Anthropic', 'Suche' ),
		array( 'Claude-User', 'Anthropic', 'Nutzerabruf' ),
		array( 'Google-Extended', 'Google', 'Training' ),
		array( 'Applebot-Extended', 'Apple', 'Training' ),
		array( 'PerplexityBot', 'Perplexity', 'Suche' ),
		array( 'Perplexity-User', 'Perplexity', 'Nutzerabruf' ),
		array( 'CCBot', 'Common Crawl', 'Training' ),
		array( 'Meta-ExternalAgent', 'Meta', 'Training' ),
		array( 'Amazonbot', 'Amazon', 'Training' ),
		array( 'Bytespider', 'ByteDance', 'Training' ),
	);
}

function shc_ki_parse_robots( $text ) {
	$groups  = array();
	$current = null;
	$last_ua = false;
	$aliases = array(
		'user-agent' => 'ua', 'useragent' => 'ua', 'user agent' => 'ua',
		'allow'      => 'allow',
		'disallow'   => 'disallow', 'dissallow' => 'disallow', 'dissalow' => 'disallow', 'disalow' => 'disallow',
	);
	foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
		$line = trim( explode( '#', $line, 2 )[0] );
		if ( '' === $line || false === strpos( $line, ':' ) ) {
			continue;
		}
		list( $key, $val ) = array_map( 'trim', explode( ':', $line, 2 ) );
		$key = $aliases[ preg_replace( '/\s+/', ' ', strtolower( $key ) ) ] ?? '';
		if ( 'ua' === $key ) {
			if ( null === $current || ! $last_ua ) {
				$groups[] = array( 'agents' => array(), 'rules' => array() );
				$current  = count( $groups ) - 1;
			}
			$token = '*' === $val ? '*' : strtolower( trim( explode( '/', $val, 2 )[0] ) );
			if ( '' !== $token ) {
				$groups[ $current ]['agents'][] = $token;
			}
			$last_ua = true;
		} elseif ( 'allow' === $key || 'disallow' === $key ) {
			if ( null !== $current ) {
				$groups[ $current ]['rules'][] = array( 'allow' === $key, $val );
			}
			$last_ua = false;
		} else {
			$last_ua = false;
		}
	}
	return $groups;
}

function shc_ki_rules_for( $groups, $bot ) {
	$bot   = strtolower( $bot );
	$rules = array();
	foreach ( $groups as $g ) {
		if ( in_array( $bot, $g['agents'], true ) ) {
			$rules = array_merge( $rules, $g['rules'] );
		}
	}
	if ( $rules ) {
		return array( $rules, true );
	}
	foreach ( $groups as $g ) {
		if ( in_array( '*', $g['agents'], true ) ) {
			$rules = array_merge( $rules, $g['rules'] );
		}
	}
	return array( $rules, false );
}

function shc_ki_allowed( $rules, $path ) {
	$best = -1;
	$ok   = true;
	foreach ( $rules as $r ) {
		list( $allow, $p ) = $r;
		if ( '' === $p ) {
			continue;
		}
		if ( '/' !== $p[0] && '*' !== $p[0] ) {
			$p = '/' . $p;
		}
		$anchored = '$' === substr( $p, -1 );
		$body     = $anchored ? substr( $p, 0, -1 ) : $p;
		$rx       = '#^' . implode( '.*', array_map( function ( $s ) { return preg_quote( $s, '#' ); }, explode( '*', $body ) ) ) . ( $anchored ? '$' : '' ) . '#';
		if ( preg_match( $rx, $path ) ) {
			$len = strlen( $p );
			if ( $len > $best || ( $len === $best && $allow ) ) {
				$best = $len;
				$ok   = $allow;
			}
		}
	}
	return $ok;
}

function shc_ki_status( $rules ) {
	$dis = array_filter( $rules, function ( $r ) { return ! $r[0] && '' !== $r[1]; } );
	if ( ! $dis ) {
		return 'allowed';
	}
	if ( ! shc_ki_allowed( $rules, '/' ) && ! shc_ki_allowed( $rules, '/beispiel/seite.html' ) ) {
		foreach ( $rules as $r ) {
			if ( $r[0] && '' !== $r[1] && '/' !== $r[1] && '/$' !== $r[1] ) {
				return 'partial';
			}
		}
		return 'blocked';
	}
	return 'partial';
}

function shc_ki_host( $input ) {
	$input = strtolower( trim( (string) $input ) );
	if ( ! preg_match( '#^[a-z]+://#', $input ) ) {
		$input = 'https://' . $input;
	}
	$host = wp_parse_url( $input, PHP_URL_HOST );
	if ( ! $host || strlen( $host ) > 253 || false === strpos( $host, '.' ) ) {
		return '';
	}
	if ( function_exists( 'idn_to_ascii' ) && preg_match( '/[^\x20-\x7e]/', $host ) ) {
		$host = (string) idn_to_ascii( $host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46 );
	}
	if ( ! preg_match( '/^[a-z0-9.-]+$/', $host ) || filter_var( $host, FILTER_VALIDATE_IP ) ) {
		return '';
	}
	$ips = gethostbynamel( $host );
	if ( ! $ips ) {
		return '';
	}
	foreach ( $ips as $ip ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return '';
		}
	}
	return $host;
}

function shc_ki_fetch( $url, $limit ) {
	$res = wp_safe_remote_get( $url, array(
		'timeout'             => 8,
		'redirection'         => 3,
		'limit_response_size' => $limit,
		'user-agent'          => 'seo-head-ki-bot-checker/1.0 (+https://www.seo-head.de/ki-bot-checker/)',
	) );
	if ( is_wp_error( $res ) ) {
		return array( 0, '', '' );
	}
	return array( (int) wp_remote_retrieve_response_code( $res ), (string) wp_remote_retrieve_body( $res ), (string) wp_remote_retrieve_header( $res, 'content-type' ) );
}

function shc_ki_check( $host ) {
	list( $code, $body ) = shc_ki_fetch( 'https://' . $host . '/robots.txt', 500000 );
	if ( 0 === $code && 0 !== strpos( $host, 'www.' ) ) {
		$host                = 'www.' . $host;
		list( $code, $body ) = shc_ki_fetch( 'https://' . $host . '/robots.txt', 500000 );
	}
	$state = 'ok';
	if ( 0 === $code ) {
		$state = 'unreachable';
	} elseif ( in_array( $code, array( 401, 403, 429 ), true ) ) {
		$state = 'denied';
	} elseif ( $code >= 400 && $code < 500 ) {
		$state = 'missing';
	} elseif ( $code >= 500 ) {
		$state = 'error';
	} elseif ( preg_match( '/<(html|!doctype|head|body)\b/i', substr( $body, 0, 4096 ) ) && ! preg_match( '/^\s*user-?agent\s*:/im', $body ) ) {
		$state = 'html';
	}
	$groups = 'ok' === $state ? shc_ki_parse_robots( $body ) : array();
	$bots   = array();
	foreach ( shc_ki_bots() as $b ) {
		if ( in_array( $state, array( 'unreachable', 'denied', 'error' ), true ) ) {
			$bots[] = array( 'bot' => $b[0], 'vendor' => $b[1], 'type' => $b[2], 'status' => 'unknown', 'explicit' => false );
			continue;
		}
		list( $rules, $explicit ) = shc_ki_rules_for( $groups, $b[0] );
		$bots[] = array( 'bot' => $b[0], 'vendor' => $b[1], 'type' => $b[2], 'status' => shc_ki_status( $rules ), 'explicit' => $explicit );
	}
	list( $lcode, $lbody, $ltype ) = shc_ki_fetch( 'https://' . $host . '/llms.txt', 200000 );
	$llms = 200 === $lcode && '' !== trim( $lbody ) && ! preg_match( '/<(html|!doctype)\b/i', substr( $lbody, 0, 2048 ) ) && false === stripos( $ltype, 'html' );
	return array(
		'host'    => $host,
		'robots'  => array( 'state' => $state, 'code' => $code ),
		'bots'    => $bots,
		'llms'    => $llms,
		'checked' => gmdate( 'c' ),
	);
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'seohead/v1', '/ki-check', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array( 'domain' => array( 'required' => true, 'type' => 'string' ) ),
		'callback'            => function ( WP_REST_Request $r ) {
			$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
			$key = 'shc_kirl_' . md5( $ip . wp_salt() );
			$n   = (int) get_transient( $key );
			if ( $n >= 20 ) {
				return new WP_Error( 'rate_limited', 'Zu viele Abfragen. Bitte versuch es in einer Stunde wieder.', array( 'status' => 429 ) );
			}
			$host = shc_ki_host( $r['domain'] );
			if ( '' === $host ) {
				return new WP_Error( 'invalid_domain', 'Bitte gib eine gültige, öffentlich erreichbare Domain ein.', array( 'status' => 400 ) );
			}
			$cache = 'shc_ki_' . md5( $host );
			$data  = get_transient( $cache );
			if ( false === $data ) {
				set_transient( $key, $n + 1, HOUR_IN_SECONDS );
				$data = shc_ki_check( $host );
				set_transient( $cache, $data, 6 * HOUR_IN_SECONDS );
			}
			$resp = rest_ensure_response( $data );
			$resp->header( 'Cache-Control', 'no-store' );
			return $resp;
		},
	) );
} );

add_shortcode( 'sh_ki_check', function () {
	$api = esc_url( rest_url( 'seohead/v1/ki-check' ) );
	ob_start();
	?>
<form class="sh-kicheck" data-api="<?php echo $api; ?>">
	<label for="sh-kicheck-domain">Domain</label>
	<div class="sh-kicheck-row">
		<input id="sh-kicheck-domain" name="domain" type="text" inputmode="url" autocomplete="off" placeholder="beispiel.de" required>
		<button type="submit">Prüfen</button>
	</div>
	<p class="sh-kicheck-msg" role="status" aria-live="polite"></p>
	<div class="sh-kicheck-out"></div>
</form>
<style>
.sh-kicheck label{display:block;font-weight:600;margin-bottom:.4rem}
.sh-kicheck-row{display:flex;gap:0}
.sh-kicheck input{flex:1;min-width:0;font:inherit;padding:.7rem .8rem;border:2px solid var(--wp--preset--color--ink);border-right:0;border-radius:0}
.sh-kicheck button{font:inherit;font-weight:600;padding:.7rem 1.2rem;border:2px solid var(--wp--preset--color--ink);background:var(--wp--preset--color--ink);color:#fff;border-radius:0;cursor:pointer}
.sh-kicheck button:hover{background:var(--wp--preset--color--accent-dark);border-color:var(--wp--preset--color--accent-dark)}
.sh-kicheck-out table{width:100%;border-collapse:collapse;margin-top:1rem;font-size:.95rem}
.sh-kicheck-out th,.sh-kicheck-out td{text-align:left;padding:.45rem .5rem;border-bottom:1px solid var(--wp--preset--color--rule)}
.sh-kicheck-out .s-blocked{color:#b42318;font-weight:600}
.sh-kicheck-out .s-allowed{color:#1a7f37;font-weight:600}
.sh-kicheck-out .s-partial{color:var(--wp--preset--color--accent-dark);font-weight:600}
</style>
<script>
(function(){
var f=document.currentScript.previousElementSibling.previousElementSibling;
var L={allowed:'erlaubt',blocked:'gesperrt',partial:'teilweise',unknown:'unbekannt'};
var R={ok:'gefunden',missing:'nicht vorhanden (alles erlaubt)',html:'liefert HTML statt Text (wie leer gewertet)',denied:'Zugriff verweigert',error:'Serverfehler',unreachable:'nicht erreichbar'};
function esc(s){return String(s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
f.addEventListener('submit',function(e){
e.preventDefault();
var d=f.domain.value.trim(),m=f.querySelector('.sh-kicheck-msg'),o=f.querySelector('.sh-kicheck-out');
if(!d)return;
m.textContent='Prüfe '+d+' …';o.innerHTML='';
fetch(f.dataset.api+'?domain='+encodeURIComponent(d)).then(function(r){return r.json().then(function(j){return{ok:r.ok,j:j}})}).then(function(x){
if(!x.ok){m.textContent=x.j.message||'Fehler bei der Abfrage.';return}
var j=x.j,b=0,h='';
j.bots.forEach(function(r){if(r.status==='blocked')b++;h+='<tr><td>'+esc(r.bot)+'</td><td>'+esc(r.vendor)+'</td><td>'+esc(r.type)+'</td><td class="s-'+r.status+'">'+L[r.status]+(r.explicit?'':' <small>(über *)</small>')+'</td></tr>'});
m.textContent=j.host+': robots.txt '+(R[j.robots.state]||j.robots.state)+', '+b+' von '+j.bots.length+' KI-Bots komplett gesperrt, llms.txt '+(j.llms?'vorhanden':'nicht gefunden')+'.';
o.innerHTML='<table><thead><tr><th>Bot</th><th>Anbieter</th><th>Zweck</th><th>Status</th></tr></thead><tbody>'+h+'</tbody></table>';
}).catch(function(){m.textContent='Die Abfrage ist fehlgeschlagen. Bitte später noch einmal versuchen.'});
});
})();
</script>
	<?php
	return ob_get_clean();
} );
