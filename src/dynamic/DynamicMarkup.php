<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

use InvalidArgumentException;

use function htmlspecialchars;
use function in_array;

use const ENT_HTML5;
use const ENT_QUOTES;
use const ENT_SUBSTITUTE;

/**
 * The placeholders a cached page carries for per-visitor content, and the
 * small script that fills them on sites without ParallelogramJS.
 *
 * Each placeholder has `data-dynamic-fill` (the fragment's name, or `csrf`),
 * `data-dynamic-fill-endpoint` (where to ask) and
 * `data-dynamic-fill-status` (`pending`, then `filled` or `error`).
 *
 * @internal
 */
final readonly class DynamicMarkup
{
    public const string ATTRIBUTE = 'data-dynamic-fill';

    public const string ENDPOINT_ATTRIBUTE = 'data-dynamic-fill-endpoint';

    public const string STATUS_ATTRIBUTE = 'data-dynamic-fill-status';

    public const array TAGS = ['span', 'div'];

    public const string SCRIPT = <<<'JS'
        (function(w,d){if(w.pCacheDynamic){return}w.pCacheDynamic=1;var A='data-dynamic-fill',S=A+'-status';
        function mark(e,s){e.setAttribute(S,s)}
        function fill(m,data){var f=data.fragments||{};m.forEach(function(e){var n=e.getAttribute(A),v=f[n];
        if(n==='csrf'){if(!data.csrf){mark(e,'error');return}if(e.tagName==='META'){e.setAttribute('content',data.csrf.value)}else{e.value=data.csrf.value}mark(e,'filled');return}
        if(!v){mark(e,'error');return}if('html' in v){e.innerHTML=v.html}else{e.textContent=v.value===null?'':String(v.value)}mark(e,'filled')});
        d.dispatchEvent(new CustomEvent('p-cache:dynamic',{detail:data}))}
        function run(){var m=Array.prototype.slice.call(d.querySelectorAll('['+A+']'));if(!m.length){return}
        var names=[],csrf=0,url=m[0].getAttribute(A+'-endpoint')||'/p-cache/dynamic',q=[];
        m.forEach(function(e){var n=e.getAttribute(A);if(n==='csrf'){csrf=1}else if(names.indexOf(n)<0){names.push(n)}});
        if(names.length){q.push('fragments='+encodeURIComponent(names.join(',')))}if(csrf){q.push('csrf=1')}
        fetch(url+(q.length?'?'+q.join('&'):''),{credentials:'same-origin',headers:{Accept:'application/json'}})
        .then(function(r){if(!r.ok){throw new Error('HTTP '+r.status)}return r.json()})
        .then(function(data){fill(m,data)})
        .catch(function(err){m.forEach(function(e){mark(e,'error')});d.dispatchEvent(new CustomEvent('p-cache:dynamic-error',{detail:{error:err}}))})}
        if(d.readyState==='loading'){d.addEventListener('DOMContentLoaded',run)}else{run()}})(window,document);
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
     * The script that fills the page's placeholders, for sites without
     * ParallelogramJS.
     */
    public function script(?string $nonce = null): string
    {
        $attribute = null === $nonce || '' === $nonce ? '' : ' nonce="' . self::escape($nonce) . '"';

        return "<script{$attribute}>" . self::SCRIPT . '</script>';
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
