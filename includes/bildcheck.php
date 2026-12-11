<?php
defined( 'ABSPATH' ) || exit;

function shc_bildcheck_code() {
	$code = file_get_contents( dirname( __DIR__ ) . '/assets/bildcheck.js' );
	return trim( preg_replace( '/\n\s*/', '', $code ) );
}

add_shortcode( 'sh_bildcheck', function () {
	$code = shc_bildcheck_code();
	$href = 'javascript:' . rawurlencode( $code );
	ob_start();
	?>
<div class="sh-bildcheck">
	<p class="sh-bildcheck-row">
		<a class="sh-bildcheck-bm" href="<?php echo esc_attr( $href ); ?>" onclick="return false;" draggable="true">Bildgrößen-Check</a>
		<button type="button" class="sh-bildcheck-try">Auf dieser Seite ausprobieren</button>
	</p>
	<p class="sh-bildcheck-hint">Zieh den schwarzen Button in deine Lesezeichenleiste. Auf jeder beliebigen Seite reicht dann ein Klick auf das Lesezeichen.</p>
	<details>
		<summary>Code für die Konsole der Entwicklertools</summary>
		<pre class="sh-bildcheck-code"><code><?php echo esc_html( $code ); ?></code></pre>
		<button type="button" class="sh-bildcheck-copy">Code kopieren</button>
	</details>
</div>
<style>
.sh-bildcheck-row{display:flex;flex-wrap:wrap;gap:.75rem;align-items:center}
.sh-bildcheck-bm,.sh-bildcheck button{font:inherit;font-weight:600;padding:.7rem 1.2rem;border:2px solid var(--wp--preset--color--ink);border-radius:0;cursor:pointer;text-decoration:none}
.sh-bildcheck-bm{background:var(--wp--preset--color--ink);color:#fff;cursor:grab}
.sh-bildcheck-bm:hover{background:var(--wp--preset--color--accent-dark);border-color:var(--wp--preset--color--accent-dark);color:#fff}
.sh-bildcheck button{background:#fff;color:var(--wp--preset--color--ink)}
.sh-bildcheck-hint{font-size:.95rem}
.sh-bildcheck-code{max-height:14rem;overflow:auto;white-space:pre-wrap;word-break:break-all;font-size:.8rem}
.sh-bildcheck summary{cursor:pointer;font-weight:600}
</style>
<script>
(function(){
var w=document.currentScript.previousElementSibling.previousElementSibling;
var code=w.querySelector('.sh-bildcheck-code').textContent;
w.querySelector('.sh-bildcheck-try').addEventListener('click',function(){(new Function(code))();});
w.querySelector('.sh-bildcheck-copy').addEventListener('click',function(e){var b=e.target;navigator.clipboard.writeText(code).then(function(){b.textContent='Kopiert';setTimeout(function(){b.textContent='Code kopieren'},2000)})});
})();
</script>
	<?php
	return ob_get_clean();
} );
