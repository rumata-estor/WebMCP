/**
 * WebMCP — CMS-independent core
 * Originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * https://alex-palochkin.com/
 * https://github.com/rumata-estor/WebMCP
 * GNU GPLv3 with Section 7(b) attribution.
 * See LICENSE and ADDITIONAL-TERMS.md.
 */

const id = { type: 'integer', minimum: 1, maximum: 2147483647 };
const pagination = {
    offset: { type: 'integer', minimum: 0, maximum: 10000, default: 0 },
    limit: { type: 'integer', minimum: 1, maximum: 20, default: 10 }
};
const definitions = {
    get_site_info: {
        en: 'Return public information about this website.',
        ru: 'Получить публичную информацию о сайте.',
        properties: {}, required: []
    },
    get_navigation: {
        en: 'List public navigation entries in the current website context.',
        ru: 'Получить публичную структуру навигации текущего контекста сайта.',
        properties: { parent_id: { ...id, minimum: 0, default: 0 }, ...pagination }, required: []
    },
    search_content: {
        en: 'Find public pages relevant to a text query in the current context.',
        ru: 'Найти публичные страницы по текстовому запросу в текущем контексте.',
        properties: { query: { type: 'string', minLength: 1, maxLength: 200 }, ...pagination }, required: ['query']
    },
    get_page: {
        en: 'Retrieve the public text content of a page by its resource ID.',
        ru: 'Получить публичное текстовое содержимое страницы по ID ресурса.',
        properties: { id }, required: ['id']
    },
    get_section: {
        en: 'Retrieve a public section and its permitted child pages.',
        ru: 'Получить публичный раздел и доступные дочерние страницы.',
        properties: { id, ...pagination }, required: ['id']
    },
    get_page_metadata: {
        en: 'Retrieve public metadata about a page by its resource ID.',
        ru: 'Получить публичные метаданные страницы по ID ресурса.',
        properties: { id }, required: ['id']
    }
};
const owns = (object, key) => Object.prototype.hasOwnProperty.call(object, key);

export const toolNames = Object.freeze(Object.keys(definitions));

// The public response contract is an allowlist, not a generic JSON object.
const text = maxLength => ({ type: 'string', maxLength });
const record = properties => ({type:'object', properties, required:Object.keys(properties), additionalProperties:false});
const metadata = record({
    title:text(300), description:text(1000), language:text(35), author:text(300),
    published:text(80), modified:text(80),
    schema_types:{type:'array', maxItems:30, items:text(61)}
});
const page = record({id, metadata, untrusted:{const:true}});
const fullPage = record({...page.properties, text:text(24000)});
const summary = record({id, title:text(300), description:text(1000)});
const searchSummary = record({...summary.properties, excerpt:text(500)});
const list = item => record({
    items:{type:'array', maxItems:20, items:item},
    next_offset:{type:['integer','null'], minimum:0, maximum:10000},
    untrusted:{const:true}
});
const outputSchemas = {
    get_site_info:page, get_page:fullPage, get_page_metadata:page,
    get_navigation:list(summary), search_content:list(searchSummary),
    get_section:record({...list(summary).properties, section:fullPage})
};

function checkValue(value, schema) {
    if (owns(schema,'const')) return value === schema.const;
    if (schema.type === 'object') {
        if (value === null || typeof value !== 'object' || Array.isArray(value)) return false;
        const keys = Object.keys(value);
        return keys.length === schema.required.length &&
            keys.every(key => owns(schema.properties,key)) &&
            schema.required.every(key => owns(value,key) && checkValue(value[key],schema.properties[key]));
    }
    if (schema.type === 'array') return Array.isArray(value) && value.length <= schema.maxItems &&
        Array.from(value).every(item => checkValue(item,schema.items));
    if (schema.type === 'string') return typeof value === 'string' && Array.from(value).length <= schema.maxLength;
    if (value === null && Array.isArray(schema.type) && schema.type.includes('null')) return true;
    return Number.isSafeInteger(value) && value >= schema.minimum && value <= schema.maximum;
}

export function validateOutput(name, value) {
    if (!owns(outputSchemas,name) || !checkValue(value,outputSchemas[name])) {
        throw new TypeError('Invalid WebMCP response');
    }
    return value;
}


export function validateInput(name, input) {
    if (!owns(definitions, name)) throw new TypeError('Unknown WebMCP tool');
    if (input === null || typeof input !== 'object' || Array.isArray(input)) {
        throw new TypeError('Expected an object');
    }
    const { properties, required } = definitions[name];
    const result = {};
    for (const key of Object.keys(input)) {
        if (!owns(properties, key)) throw new TypeError('Unexpected parameter: ' + key);
    }
    for (const [key, spec] of Object.entries(properties)) {
        if (!owns(input, key)) {
            if (required.includes(key)) throw new TypeError('Missing parameter: ' + key);
            if (owns(spec, 'default')) result[key] = spec.default;
            continue;
        }
        let value = input[key];
        if (spec.type === 'integer') {
            if (!Number.isSafeInteger(value) || value < spec.minimum || value > spec.maximum) {
                throw new TypeError('Invalid integer: ' + key);
            }
        } else {
            if (typeof value !== 'string') throw new TypeError('Invalid text: ' + key);
            value = value.trim();
            if (Array.from(value).length < spec.minLength || Array.from(value).length > spec.maxLength) {
                throw new TypeError('Invalid text length: ' + key);
            }
        }
        result[key] = value;
    }
    return result;
}

/**
 * Registers only explicitly enabled, built-in read-only tools.
 * The executor is supplied by the future public-content integration and must
 * enforce server-side authorization independently of this browser adapter.
 * This module performs no registration automatically and makes no requests.
 */
export async function registerContentTools(modelContext, executor, config = {}) {
    if (!modelContext || typeof modelContext.registerTool !== 'function') {
        return { supported: false, registered: [] };
    }
    if (config.enabled !== true) return { supported: true, registered: [] };
    if (typeof executor !== 'function' || !Array.isArray(config.enabledTools)) {
        throw new TypeError('An executor and explicit tool allowlist are required');
    }
    const enabled = new Set(config.enabledTools);
    for (const name of enabled) {
        if (typeof name !== 'string' || !owns(definitions, name)) throw new TypeError('Unknown tool in allowlist');
    }
    const locale = typeof config.locale === 'string' && /^ru(?:[-_]|$)/i.test(config.locale) ? 'ru' : 'en';
    const registered = [];
    const lifetime = new AbortController();
    let ready = false;
    let busy = false;
    const stop = () => { ready = false; lifetime.abort(); };
    try {
    for (const name of toolNames) {
        if (!enabled.has(name)) continue;
        const definition = definitions[name];
        const inputSchema = JSON.parse(JSON.stringify({
            type: 'object',
            properties: definition.properties,
            required: definition.required,
            additionalProperties: false
        }));
        await modelContext.registerTool({
            name,
            description: definition[locale],
            inputSchema,
            outputSchema: JSON.parse(JSON.stringify(outputSchemas[name])),
            execute: async (input, options = {}) => {
                if (!ready || lifetime.signal.aborted || options.signal?.aborted) {
                    throw new DOMException('Aborted', 'AbortError');
                }
                const args = validateInput(name, input);
                if (busy) throw new Error('WebMCP tool busy');
                busy = true;
                const invocation = new AbortController();
                const cancel = () => invocation.abort();
                lifetime.signal.addEventListener('abort', cancel, { once: true });
                options.signal?.addEventListener('abort', cancel, { once: true });
                try {
                    // Preserve cancellation even on browsers with no AbortSignal.any.
                    if (lifetime.signal.aborted || options.signal?.aborted) cancel();
                    if (invocation.signal.aborted) throw new DOMException('Aborted', 'AbortError');
                    const result = await executor(name, args, invocation.signal);
                    if (invocation.signal.aborted) throw new DOMException('Aborted', 'AbortError');
                    return validateOutput(name, result);
                } finally {
                    busy = false;
                    lifetime.signal.removeEventListener('abort', cancel);
                    options.signal?.removeEventListener('abort', cancel);
                }
            },
            annotations: { readOnlyHint: true, untrustedContentHint: true, consequentialHint: false }
        }, { signal: lifetime.signal, exposedTo: [] });
        registered.push(name);
    }
    ready = true;
    return { supported: true, registered, dispose: stop };
    } catch (error) {
        stop();
        throw error;
    }
}


/**
 * Keep the current Chromium registration API and the newer draft ToolManager
 * API behind one boundary. No user-agent sniffing or cross-origin exposure.
 */
export function selectRegistrationContext(documentObject, windowObject) {
    if (typeof windowObject?.toolManager?.registerTool === 'function') {
        return {
            registerTool(tool, options) {
                const { name, description, inputSchema, outputSchema, annotations, execute } = tool;
                return windowObject.toolManager.registerTool({
                    name,
                    naturalLanguageProperties: {
                        description, inputSchema, outputSchema, annotations
                    },
                    execute: async (...args) => {
                        const result = await execute(...args);
                        if (!result || typeof result !== 'object' || Array.isArray(result)) {
                            throw new TypeError('Expected structured result');
                        }
                        return result;
                    }
                }, options);
            }
        };
    }
    return documentObject?.modelContext;
}
