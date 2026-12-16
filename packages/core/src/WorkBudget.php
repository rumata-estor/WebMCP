<?php
/** WebMCP — originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * https://alex-palochkin.com/
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
namespace WebMCP;

/** Per-invocation cooperative budget; not a hard timeout or global rate limit. */
final class WorkBudget
{
    private $deadline;
    private $calls=0;
    private $bytes=0;
    public function __construct() { $this->deadline=hrtime(true)+5000000000; }
    public function checkpoint(): void {
        if (hrtime(true)>$this->deadline) throw new \RuntimeException('WebMCP work budget exceeded');
    }
    public function call(): void {
        $this->checkpoint();
        if (++$this->calls>64) throw new \RuntimeException('WebMCP work budget exceeded');
    }
    public function html(string $html): void {
        $this->checkpoint();
        $this->bytes+=strlen($html);
        if ($this->bytes>8388608) throw new \RuntimeException('WebMCP work budget exceeded');
    }
}
