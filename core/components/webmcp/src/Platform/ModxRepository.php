<?php
/**
 * WebMCP for MODX Revolution
 * Originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * https://alex-palochkin.com/
 * GNU GPLv3 with Section 7(b) attribution.
 * See LICENSE and ADDITIONAL-TERMS.md.
 */
namespace WebMCP\Platform;

/**
 * Read-only MODX data adapter. Never invokes the parser, resource rendering,
 * plugins or user-supplied SQL. A failed query is not evidence of public access.
 */
final class ModxRepository
{
    private $modx;
    private $prefix;

    public function __construct($modx)
    {
        $this->modx = $modx;
        $version = $modx->getVersionData()['full_version'] ?? '';
        if (preg_match('/^3\./', $version)) {
            $this->prefix = 'MODX\\Revolution\\';
        } elseif (preg_match('/^2\.8\./', $version)) {
            $this->prefix = '';
        } else {
            throw new \RuntimeException('Unsupported MODX version');
        }
    }

    private function rows(string $type, array $fields, array $where = [], int $limit = 1, int $offset = 0, string $sort = ''): array
    {
        $class = $this->prefix . $type;
        $q = $this->modx->newQuery($class);
        if (!$q) throw new \RuntimeException('MODX query unavailable');
        $q->select(implode(', ', array_map([$this->modx, 'escape'], $fields)));
        if ($where) $q->where($where);
        if ($sort !== '') $q->sortby($this->modx->escape($sort), 'ASC');
        $q->limit($limit, $offset);
        if (!$q->prepare() || !$q->stmt || !$q->stmt->execute()) {
            throw new \RuntimeException('MODX query failed: ' . $type . ' (SQLSTATE ' . ($q->stmt ? $q->stmt->errorCode() : 'prepare') . ')');
        }
        $rows = $q->stmt->fetchAll(\PDO::FETCH_ASSOC);
        if (!is_array($rows) || $q->stmt->errorCode() !== '00000') {
            throw new \RuntimeException('MODX query result unavailable');
        }
        return $rows;
    }

    public function contextKeys(int $offset = 0): array
    {
        if ($offset < 0 || $offset > 10000) throw new \InvalidArgumentException('Invalid offset');
        return array_column($this->rows('modContext', ['key'], [], 100, $offset, 'key'), 'key');
    }

    public function contextIsUnrestricted(string $key): bool
    {
        if ($key === '' || in_array($key, ['mgr', 'root'], true)) return false;
        if (count($this->rows('modContext', ['key'], ['key' => $key])) !== 1) return false;
        // MODX context creation commonly installs an Administrator ACL and
        // an anonymous Load Only ACL. Require explicit anonymous load when
        // any ACL is present. Never inherit the current manager user's rights.
        $acl = $this->rows('modAccessContext', ['principal','principal_class','policy'], ['target' => $key], 101);
        if (!$acl) return true;
        if (count($acl) > 100) return false;
        foreach ($acl as $entry) {
            if ((int)$entry['principal'] !== 0 || $entry['principal_class'] !== $this->prefix . 'modUserGroup') continue;
            $policy = $this->rows('modAccessPolicy', ['data'], ['id'=>(int)$entry['policy']])[0] ?? [];
            $data = json_decode((string)($policy['data'] ?? ''), true);
            if (is_array($data) && in_array($data['load'] ?? null, [true, 1, '1'], true)) return true;
        }
        return false;
    }

    private function resourceFields(): array
    {
        return ['id', 'parent', 'context_key', 'published', 'deleted', 'pub_date',
            'unpub_date', 'template', 'class_key', 'hidemenu', 'searchable', 'content_type', 'content_dispo'];
    }

    public function resource(int $id): ?array
    {
        return $this->rows('modResource', $this->resourceFields(), ['id' => $id])[0] ?? null;
    }

    public function resourceIsUnrestricted(int $id): bool
    {
        // Deliberately conservative: any group membership or direct ACL is
        // excluded, even if a particular anonymous policy would allow access.
        return !$this->rows('modResourceGroupResource', ['document'], ['document' => $id])
            && !$this->rows('modAccessResource', ['id'], ['target' => $id]);
    }

    public function isHtml(int $id): bool
    {
        $row = $this->rows('modContentType', ['mime_type'], ['id' => $id])[0] ?? [];
        return strtolower((string)($row['mime_type'] ?? '')) === 'text/html';
    }

    public function candidateIds(string $context, int $offset, int $limit = 100, ?int $parent = null): array
    {
        if ($offset < 0 || $offset > 10000 || $limit < 1 || $limit > 100) {
            throw new \InvalidArgumentException('Invalid scan window');
        }
        $where = ['context_key' => $context, 'published' => 1, 'deleted' => 0];
        if ($parent !== null) $where['parent'] = $parent;
        $rows = $this->rows('modResource', ['id'], $where, $limit, $offset, 'id');
        return array_map('intval', array_column($rows, 'id'));
    }
}
