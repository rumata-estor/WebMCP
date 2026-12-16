<?php
/**
 * WebMCP for MODX Revolution
 * Originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * https://alex-palochkin.com/
 * GNU GPLv3 with Section 7(b) attribution.
 * See LICENSE and ADDITIONAL-TERMS.md.
 */
namespace WebMCP;

use WebMCP\Platform\ModxRepository;

final class ContentDiscovery implements ContentCatalog
{
    private $repository;
    private $contexts;
    private $excludedIds;
    private $excludedTemplates;

    public function __construct(ModxRepository $repository, array $contexts, array $excludedIds = [], array $excludedTemplates = [])
    {
        $this->repository = $repository;
        $this->contexts = $contexts;
        $this->excludedIds = $excludedIds;
        $this->excludedTemplates = $excludedTemplates;
    }

    private function allowedRow(array $row, string $context, int $now): bool
    {
        foreach (['id','parent','context_key','published','deleted','pub_date','unpub_date',
            'template','class_key','hidemenu','searchable','content_type','content_dispo'] as $key) {
            if (!array_key_exists($key, $row) || $row[$key] === null) return false;
        }
        return $row['context_key'] === $context
            && (int)$row['published'] === 1 && (int)$row['deleted'] === 0
            && ((int)$row['pub_date'] === 0 || (int)$row['pub_date'] <= $now)
            && ((int)$row['unpub_date'] === 0 || (int)$row['unpub_date'] > $now)
            && in_array($row['class_key'], ['modDocument', 'MODX\\Revolution\\modDocument'], true)
            && (int)$row['content_dispo'] === 0
            && !in_array((int)$row['id'], $this->excludedIds, true)
            && !in_array((int)$row['template'], $this->excludedTemplates, true)
            && $this->repository->isHtml((int)$row['content_type'])
            && $this->repository->resourceIsUnrestricted((int)$row['id']);
    }

    /**
     * Structural metadata only. Context must come from trusted CMS routing.
     * This is a conservative ACL exclusion gate, not a proof of public HTTP
     * access: custom plugins and routing still require separate verification.
     */
    public function inspect(int $id, string $context): ?array
    {
        if ($id < 1 || !in_array($context, $this->contexts, true)
            || !$this->repository->contextIsUnrestricted($context)) return null;
        $now = time();
        $row = $this->repository->resource($id);
        if (!$row || !$this->allowedRow($row, $context, $now)) return null;
        $seen = [$id => true];
        $parent = (int)$row['parent'];
        while ($parent !== 0) {
            if ($parent < 0 || isset($seen[$parent]) || count($seen) >= 128) return null;
            $seen[$parent] = true;
            $ancestor = $this->repository->resource($parent);
            if (!$ancestor || !$this->allowedRow($ancestor, $context, $now)) return null;
            $parent = (int)$ancestor['parent'];
        }
        return [
            'id' => $id, 'parent_id' => (int)$row['parent'],
            'template_id' => (int)$row['template'],
            'hidden_from_menu' => (int)$row['hidemenu'] === 1,
            'searchable' => (int)$row['searchable'] === 1,
        ];
    }

    public function scan(string $context, int $offset = 0): array
    {
        if (!in_array($context, $this->contexts, true)
            || !$this->repository->contextIsUnrestricted($context)) return [];
        $out = [];
        foreach ($this->repository->candidateIds($context, $offset) as $id) {
            $entry = $this->inspect($id, $context);
            if ($entry !== null) $out[] = $entry;
        }
        return $out;
    }

    /**
     * Bounded candidate pagination. The offset is a candidate cursor, not a
     * count of matches; a filtered window may be empty and still have a next
     * cursor. At most limit documents are considered.
     */
    public function window(string $context, int $offset, int $limit, ?int $parent = null): array
    {
        if ($limit < 1 || $limit > 20 || $offset < 0 || $offset > 10000) {
            throw new \InvalidArgumentException('Invalid tool window');
        }
        if (!in_array($context, $this->contexts, true)
            || !$this->repository->contextIsUnrestricted($context)) {
            return ['items'=>[], 'next_offset'=>null];
        }
        $ids = $this->repository->candidateIds($context, $offset, $limit, $parent);
        $items = [];
        foreach ($ids as $id) {
            $entry = $this->inspect($id, $context);
            if ($entry !== null) $items[] = $entry;
        }
        $next = $offset + count($ids);
        return ['items'=>$items, 'next_offset'=>count($ids) === $limit && $next <= 10000 ? $next : null];
    }
}
