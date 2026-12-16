<?php
/**
 * WebMCP — CMS-independent core
 * Originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * https://alex-palochkin.com/
 * GNU GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
namespace WebMCP;

/**
 * Internal dispatcher. No HTTP entry point or direct rendering/network access.
 * All tool arguments are checked again on the server.
 */
final class ContentTools
{
    private $discovery;
    private $source;
    private $extractor;
    private $enabled;
    private $contexts;
    private $tools;
    private $includeHidden;

    public function __construct(ContentCatalog $discovery, PublicContentSource $source,
        ContentExtractor $extractor, $enabled, array $contexts, array $tools, $includeHidden = false)
    {
        Configuration::validateScope($enabled,$contexts,$tools,$includeHidden);
        $this->discovery = $discovery;
        $this->source = $source;
        $this->extractor = $extractor;
        $this->enabled = $enabled;
        $this->contexts = $contexts;
        $this->tools = $tools;
        $this->includeHidden = $includeHidden;
    }

    private function inspect(int $id, string $context, WorkBudget $budget): ?array
    {
        $budget->call();
        $entry=$this->discovery->inspect($id,$context);
        $budget->checkpoint();
        if ($entry===null) return null;
        return $this->checkedEntry($entry,$id);
    }

    private function checkedEntry(array $entry, int $id): array
    {
        $keys=['id','parent_id','template_id','hidden_from_menu','searchable'];
        if (count($entry)!==count($keys)||array_diff($keys,array_keys($entry))
            ||$entry['id']!==$id||$id<1||$id>2147483647
            ||!is_int($entry['parent_id'])||$entry['parent_id']<0||$entry['parent_id']>2147483647
            ||$entry['parent_id']===$id
            ||!is_int($entry['template_id'])||$entry['template_id']<0||$entry['template_id']>2147483647
            ||!is_bool($entry['hidden_from_menu'])||!is_bool($entry['searchable'])) {
            throw new \RuntimeException('Invalid content catalog entry');
        }
        // Normalize key order for a stable before/after comparison.
        return array_replace(array_fill_keys($keys,null),$entry);
    }

    private function document(int $id, string $context, bool $full, WorkBudget $budget, ?array $expected=null): ?array
    {
        $before = $this->inspect($id, $context,$budget);
        if (!$before || ($expected!==null && $before!==$expected) || (!$this->includeHidden && $before['hidden_from_menu'])) return null;
        $budget->call();
        $html = $this->source->verifiedHtml($id, $context);
        $budget->checkpoint();
        if ($html === null) return null;
        $budget->html($html);
        $extracted = $this->extractor->extract($html);
        $budget->checkpoint();
        // Recheck structural permissions after potentially expensive retrieval.
        if ($this->inspect($id, $context,$budget) !== $before) return null;
        $result = ['id' => $id, 'metadata' => $extracted['metadata'], 'untrusted' => true];
        if ($full) $result['text'] = $extracted['text'];
        return $result;
    }

    private function requireDocument(int $id, string $context, bool $full, WorkBudget $budget): array
    {
        $page = $this->document($id, $context, $full,$budget);
        if ($page === null) throw new \RuntimeException('Public content unavailable');
        return $page;
    }

    public function execute(string $context, string $tool, array $input): array
    {
        $args = RequestPolicy::authorize($this->enabled, $this->contexts, $this->tools, $context, $tool, $input);
        $budget=new WorkBudget();
        $result=$this->dispatch($context,$tool,$args,$budget);
        $budget->checkpoint();
        return OutputPolicy::validate($tool,$result);
    }

    private function dispatch(string $context,string $tool,array $args,WorkBudget $budget): array
    {
        if ($tool === 'get_page' || $tool === 'get_page_metadata') {
            return $this->requireDocument($args['id'], $context, $tool === 'get_page',$budget);
        }
        if ($tool === 'get_site_info') {
            $budget->call();
            $id = $this->source->homeId($context);
            $budget->checkpoint();
            if ($id === null) throw new \RuntimeException('Public content unavailable');
            return $this->requireDocument($id, $context, false,$budget);
        }
        $parent = $tool === 'get_section' ? $args['id'] : ($args['parent_id'] ?? null);
        $section = null;
        if ($parent !== null && $parent !== 0) {
            $section = $this->requireDocument($parent, $context, $tool === 'get_section',$budget);
        }
        $items = [];
        $budget->call();
        $window = $this->discovery->window($context, $args['offset'], $args['limit'], $parent);
        $budget->checkpoint();
        if (count($window)!==2 || !array_key_exists('next_offset',$window)
            || !isset($window['items']) || !is_array($window['items'])
            || array_values($window['items'])!==$window['items'] || count($window['items'])>$args['limit']) {
            throw new \RuntimeException('Invalid catalog window');
        }
        $next=$window['next_offset'];
        if ($next!==null && (!is_int($next)||$next<=$args['offset']||$next>10000||$next>$args['offset']+$args['limit'])) {
            throw new \RuntimeException('Invalid catalog cursor');
        }
        $seen=[];
        $entries=[];
        foreach ($window['items'] as $entry) {
            if (!is_array($entry)||!is_int($entry['id']??null)) throw new \RuntimeException('Invalid catalog entry');
            $entry=$this->checkedEntry($entry,$entry['id']);
            if (isset($seen[$entry['id']])||($parent!==null && $entry['parent_id']!==$parent)) {
                throw new \RuntimeException('Invalid catalog scope');
            }
            $seen[$entry['id']]=true;
            $entries[]=$entry;
        }
        foreach ($entries as $entry) {
            if (!$this->includeHidden && $entry['hidden_from_menu']) continue;
            $search = $tool === 'search_content';
            if ($search && !$entry['searchable']) continue;
            $page = $this->document($entry['id'], $context, $search,$budget,$entry);
            if ($page === null) continue;
            $summary = ['id'=>$page['id'], 'title'=>$page['metadata']['title'],
                'description'=>$page['metadata']['description']];
            if ($search) {
                $haystack = $summary['title'] . ' ' . $summary['description'] . ' ' . $page['text'];
                if (mb_stripos($haystack, $args['query'], 0, 'UTF-8') === false) continue;
                $summary['excerpt'] = mb_substr($page['text'], 0, 500, 'UTF-8');
            }
            $items[] = $summary;
        }
        $result = ['items'=>$items,'next_offset'=>$window['next_offset'],'untrusted'=>true];
        if ($tool === 'get_section') $result['section'] = $section;
        return $result;
    }
}
