<?php
/**
 * Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
require __DIR__ . '/../packages/core/src/ContentExtractor.php';
use WebMCP\ContentExtractor;
function expect($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
    echo "PASS $message\n";
}
$extractor = new ContentExtractor();
$html = <<<'HTML'
<!doctype html><html lang="ru"><head>
<title>Документация MODX</title><meta name="description" content="Описание">
<script type="application/ld+json">{"@graph":[{"@type":"TechArticle","author":{"name":"Alexander","email":"private@example.test"},"datePublished":"2026-12-01","dateModified":"2026-12-16","secret":"DO_NOT_EXPOSE"}]}</script>
</head><body><header>EXTERNAL_HEADER</header><nav>MENU</nav><main>
<h1>Заголовок</h1><p>Текст &amp; <strong>жирный</strong>.</p>
<script>JS_SECRET</script><style>CSS_SECRET</style><template>TEMPLATE_SECRET</template>
<p hidden>HIDDEN_SECRET</p><div aria-hidden="true">ARIA_SECRET</div>
<div style="color:red; display: none !important">STYLE_SECRET</div>
<form>FORM_SECRET<input value="PASSWORD"></form><aside>SIDEBAR_SECRET</aside>
<p>Второй абзац</p></main><footer>FOOTER_SECRET</footer></body></html>
HTML;
$r = $extractor->extract($html);
expect(strpos($r['text'], 'Заголовок') !== false && strpos($r['text'], 'Текст & жирный.') !== false, 'UTF-8 and HTML entity extraction');
expect(strpos($r['text'], 'Второй абзац') !== false && strpos($r['text'], "\n") !== false, 'paragraph boundaries');
foreach (['EXTERNAL_HEADER','MENU','JS_SECRET','CSS_SECRET','TEMPLATE_SECRET','HIDDEN_SECRET','ARIA_SECRET','STYLE_SECRET','FORM_SECRET','PASSWORD','SIDEBAR_SECRET','FOOTER_SECRET','DO_NOT_EXPOSE','private@example.test'] as $secret) {
    expect(strpos(json_encode($r), $secret) === false, 'exclude ' . $secret);
}
expect($r['metadata']['title'] === 'Документация MODX' && $r['metadata']['language'] === 'ru', 'head metadata');
expect($r['metadata']['author'] === 'Alexander' && $r['metadata']['published'] === '2026-12-01' && $r['metadata']['schema_types'] === ['TechArticle'], 'bounded JSON-LD metadata');
expect($r['untrusted'] === true, 'untrusted content flag');
expect($extractor->extract('<html><body><nav>menu</nav><article><h2>Article</h2><p>Body</p></article><p>Other</p></body></html>')['text'] === "Article\n\nBody", 'article fallback');
expect($extractor->extract('<html><body><header>header</header><p>Body</p><footer>footer</footer></body></html>')['text'] === 'Body', 'body fallback');
expect(mb_strlen($extractor->extract('<main>'.str_repeat('я',25000).'</main>')['text']) === 24000, 'text bound');
foreach (['', "\xFF", str_repeat('x', 2097153)] as $bad) {
    $rejected=false;
    try {$extractor->extract($bad);} catch (InvalidArgumentException $e) {$rejected=true;}
    expect($rejected, 'reject invalid or oversized input');
}

$excluded = $extractor->extract('<main>Visible<div data-webmcp-exclude>EXCLUDED_MARKER</div></main>');
expect(strpos($excluded['text'], 'EXCLUDED_MARKER') === false, 'explicit content exclusion');
