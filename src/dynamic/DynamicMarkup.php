<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

use InvalidArgumentException;

use function htmlspecialchars;
use function in_array;
use function json_encode;
use function str_contains;
use function str_replace;
use function strripos;
use function substr;

use const ENT_HTML5;
use const ENT_QUOTES;
use const ENT_SUBSTITUTE;
use const JSON_HEX_TAG;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * The placeholders a cached page carries for per-visitor content, and the
 * small script that fills them.
 *
 * Each placeholder has `data-dynamic-fill` (the fragment's name, or `csrf`),
 * `data-dynamic-fill-endpoint` (where to ask) and
 * `data-dynamic-fill-status` (`pending`, `loading`, then `filled` or
 * `error`).
 *
 * @internal
 */
final readonly class DynamicMarkup
{
    public const string ATTRIBUTE = 'data-dynamic-fill';

    public const string ENDPOINT_ATTRIBUTE = 'data-dynamic-fill-endpoint';

    public const string STATUS_ATTRIBUTE = 'data-dynamic-fill-status';

    public const array TAGS = ['span', 'div'];

    /**
     * Fills every pending placeholder, and Craft's `<craft-csrf-input>`
     * elements (written when `asyncCsrfInputs` is on), with one request to
     * the endpoint. It keeps watching the page, so placeholders that arrive
     * later, such as with a page swapped in by a router, are filled too.
     * `ENDPOINT` stands for the endpoint used when a placeholder doesn't name
     * one.
     */
    public const string SCRIPT = <<<'JS'
        (function(w,d){if(w.pCacheDynamic){return}w.pCacheDynamic=1;var A='data-dynamic-fill',S=A+'-status',C='craft-csrf-input',E=ENDPOINT,T=0;
        function mark(e,s){e.setAttribute(S,s)}
        function isToken(e){return e.tagName==='CRAFT-CSRF-INPUT'||e.getAttribute(A)==='csrf'}
        function token(e,t){if(e.tagName==='CRAFT-CSRF-INPUT'){var i=d.createElement('input');i.type='hidden';i.name=t.name;i.value=t.value;e.replaceWith(i);return}
        if(e.tagName==='META'){e.setAttribute('content',t.value)}else{e.value=t.value}mark(e,'filled')}
        function fill(m,data){var f=data.fragments||{};m.forEach(function(e){if(isToken(e)){if(data.csrf){token(e,data.csrf)}else{mark(e,'error')}return}
        var v=f[e.getAttribute(A)];if(!v){mark(e,'error');return}if('html' in v){e.innerHTML=v.html}else{e.textContent=v.value===null?'':String(v.value)}mark(e,'filled')});
        d.dispatchEvent(new CustomEvent('p-cache:dynamic',{detail:data}))}
        function run(){T=0;var m=Array.prototype.slice.call(d.querySelectorAll('['+A+']['+S+'="pending"],'+C+':not(['+S+'])'));if(!m.length){return}
        var names=[],csrf=0,url=E,q=[];
        m.forEach(function(e){mark(e,'loading');if(e.hasAttribute(A+'-endpoint')){url=e.getAttribute(A+'-endpoint')}if(isToken(e)){csrf=1}else{var n=e.getAttribute(A);if(names.indexOf(n)<0){names.push(n)}}});
        if(names.length){q.push('fragments='+encodeURIComponent(names.join(',')))}if(csrf){q.push('csrf=1')}
        fetch(url+(q.length?'?'+q.join('&'):''),{credentials:'same-origin',headers:{Accept:'application/json'}})
        .then(function(r){if(!r.ok){throw new Error('HTTP '+r.status)}return r.json()})
        .then(function(data){fill(m,data)})
        .catch(function(err){m.forEach(function(e){mark(e,'error')});d.dispatchEvent(new CustomEvent('p-cache:dynamic-error',{detail:{error:err}}))})}
        function later(){if(!T){T=setTimeout(run,0)}}
        function start(){run();if(w.MutationObserver){new MutationObserver(later).observe(d.documentElement,{childList:true,subtree:true})}}
        if(d.readyState==='loading'){d.addEventListener('DOMContentLoaded',start)}else{start()}})(window,document);
        JS;

    /**
     * @param string $endpoint The endpoint's site-relative path, such as `/p-cache/dynamic`.
     */
    public function __construct(
        private string $endpoint,
    ) {}

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, encoding: 'UTF-8');
    }

    /**
     * A hidden field for the CSRF token, empty until it's filled.
     *
     * @param string $param The token's field name.
     */
    public function csrfInput(string $param): string
    {
        return (
            '<input type="hidden" name="'
                . self::escape($param)
                . '" value=""'
                . $this->marker(FragmentName::CSRF)
                . '>'
        );
    }

    /**
     * A placeholder showing the fallback until the fragment arrives.
     *
     * @param string $fallback HTML shown until it's filled, and if it can't be.
     * @param string $tag      `span` or `div`.
     *
     * @throws InvalidArgumentException When the name or tag isn't allowed.
     */
    public function fragment(string $name, string $fallback = '', string $tag = 'span'): string
    {
        if (! in_array($tag, self::TAGS, strict: true)) {
            throw new InvalidArgumentException("A fragment placeholder can be a span or a div, not “{$tag}”.");
        }

        return "<{$tag}" . $this->marker(FragmentName::check($name)) . ">{$fallback}</{$tag}>";
    }

    /**
     * The script that fills the page's placeholders.
     */
    public function script(?string $nonce = null): string
    {
        $attribute = null === $nonce || '' === $nonce ? '' : ' nonce="' . self::escape($nonce) . '"';
        $endpoint  = json_encode($this->endpoint, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);

        return "<script{$attribute}>" . str_replace('ENDPOINT', $endpoint, self::SCRIPT) . '</script>';
    }

    /**
     * A page's HTML with the script added before its closing `</body>`.
     * A page that already has the script, or has no `</body>`, is left as
     * it is.
     */
    public function withScript(string $html, ?string $nonce = null): string
    {
        $end = strripos($html, needle: '</body>');

        if (false === $end || str_contains($html, 'w.pCacheDynamic=1')) {
            return $html;
        }

        return substr($html, offset: 0, length: $end) . $this->script($nonce) . substr($html, $end);
    }

    private function marker(string $name): string
    {
        return (
            ' '
                . self::ATTRIBUTE
                . '="'
                . self::escape($name)
                . '" '
                . self::ENDPOINT_ATTRIBUTE
                . '="'
                . self::escape($this->endpoint)
                . '" '
                . self::STATUS_ATTRIBUTE
                . '="pending"'
        );
    }
}
