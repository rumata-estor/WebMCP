/**
 * Originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * GNU GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
import test from 'node:test';
import assert from 'node:assert/strict';
import { registerContentTools, toolNames, validateInput, validateOutput, selectRegistrationContext } from '../packages/browser/runtime.mjs';

test('only the six agreed read-only tools are defined', () => {
    assert.deepEqual(toolNames, [
        'get_site_info', 'get_navigation', 'search_content',
        'get_page', 'get_section', 'get_page_metadata'
    ]);
});

test('unsupported and disabled environments have no side effects', async () => {
    assert.deepEqual(await registerContentTools(undefined), { supported: false, registered: [] });
    const context = { registerTool() { throw Error('must not register'); } };
    assert.deepEqual(await registerContentTools(context), { supported: true, registered: [] });
});

test('explicit allowlist, localized descriptions, and awaited registration', async () => {
    const tools = [];
    const context = { async registerTool(tool) { await Promise.resolve(); tools.push(tool); } };
    let received;
    const executor = async (name, args, signal) => { received = {name,args,signal}; return {items:[],next_offset:null,untrusted:true}; };
    const result = await registerContentTools(context, executor, {
        enabled: true, locale: 'ru-RU', enabledTools: ['search_content', 'get_page', 'get_page']
    });
    assert.deepEqual(result.registered, ['search_content', 'get_page']);
    assert.match(tools[0].description, /Найти/);
    assert.equal(tools[0].annotations.readOnlyHint, true);
    assert.equal(tools[0].inputSchema.additionalProperties, false);
    const signal = new AbortController().signal;
    const response = await tools[0].execute({ query: ' MODX ' }, { signal });
    assert.deepEqual(response, {items:[],next_offset:null,untrusted:true});
    assert.equal(received.name, 'search_content');
    assert.deepEqual(received.args, { query: 'MODX', offset: 0, limit: 10 });
    assert.equal(received.signal.aborted, false);
    assert.ok(received.signal instanceof AbortSignal);
    result.dispose();
});

test('unknown tools and invalid configuration fail before registration', async () => {
    const context = { registerTool() { throw Error('must not register'); } };
    await assert.rejects(registerContentTools(context, () => {}, {
        enabled: true, enabledTools: ['get_page', 'delete_page']
    }), /Unknown tool/);
    await assert.rejects(registerContentTools(context, () => {}, { enabled: true }), /allowlist/);
});

test('input validation rejects unrecognized keys and unsafe or invalid values', () => {
    for (const value of [0, -1, 1.5, '1', null, 2147483648]) {
        assert.throws(() => validateInput('get_page', { id: value }));
    }
    assert.throws(() => validateInput('get_page', { id: 1, context_key: 'mgr' }));
    assert.throws(() => validateInput('get_page', JSON.parse('{"id":1,"__proto__":{}}')));
    assert.throws(() => validateInput('search_content', { query: '  ' }));
    assert.throws(() => validateInput('search_content', { query: 'x'.repeat(201) }));
    assert.throws(() => validateInput('search_content', { query: 'x', limit: 21 }));
    assert.throws(() => validateInput('get_page', {}));
    assert.throws(() => validateInput('get_site_info', null));
    assert.throws(() => validateInput('constructor', {}));
    assert.deepEqual(validateInput('get_navigation', {}), { parent_id: 0, offset: 0, limit: 10 });
});

test('invalid input or aborted calls never reach the executor', async () => {
    let tool;
    let calls = 0;
    await registerContentTools({ registerTool(t) { tool = t; } }, () => { calls++; }, {
        enabled: true, enabledTools: ['get_page']
    });
    await assert.rejects(tool.execute({ id: -1 }));
    const controller = new AbortController();
    controller.abort();
    await assert.rejects(tool.execute({ id: 1 }, { signal: controller.signal }), { name: 'AbortError' });
    assert.equal(calls, 0);
});


test('draft ToolManager uses nested natural-language properties and current API fallback', async () => {
    let draft;
    const context = selectRegistrationContext({}, { toolManager: { registerTool(t) { draft = t; } } });
    const page={id:1,metadata:{title:'Title',description:'',language:'en',author:'',published:'',modified:'',schema_types:[]},untrusted:true,text:'Public'};
    await registerContentTools(context, async () => page, { enabled: true, enabledTools: ['get_page'] });
    assert.equal(draft.name, 'get_page');
    assert.equal(draft.naturalLanguageProperties.annotations.untrustedContentHint, true);
    assert.equal(draft.naturalLanguageProperties.outputSchema.additionalProperties,false);
    assert.deepEqual(await draft.execute({ id: 1 }), page);
    const legacy = { registerTool() {} };
    assert.equal(selectRegistrationContext({ modelContext: legacy }, {}), legacy);
});


test('registration failure revokes only owned registrations and disables retained callbacks', async () => {
    const installed = new Map();
    const retained = [];
    const foreign = {name:'get_page'};
    installed.set(foreign.name, foreign);
    const context = {registerTool(tool, options) {
        if (installed.has(tool.name)) throw Error('collision');
        installed.set(tool.name, tool);
        retained.push(tool);
        options.signal.addEventListener('abort', () => installed.delete(tool.name), {once:true});
    }};
    let calls=0;
    await assert.rejects(registerContentTools(context, async()=>{calls++;return {};},
        {enabled:true,enabledTools:['get_site_info','get_page']}), /collision/);
    assert.deepEqual([...installed.values()], [foreign]);
    await assert.rejects(retained[0].execute({}), {name:'AbortError'});
    assert.equal(calls,0);
});

test('one invocation per registration and cancellation discards late results', async () => {
    let tool, finish, invokedSignal;
    const result = await registerContentTools({registerTool(t){tool=t;}},
        (name,args,signal)=>{invokedSignal=signal;return new Promise(resolve=>{finish=resolve;});},
        {enabled:true,enabledTools:['get_page']});
    const pending=tool.execute({id:1});
    await assert.rejects(tool.execute({id:2}), /busy/);
    result.dispose();
    assert.equal(invokedSignal.aborted,true);
    finish({text:'late fixture'});
    await assert.rejects(pending,{name:'AbortError'});
    await assert.rejects(tool.execute({id:1}),{name:'AbortError'});
});


test('output allowlist rejects secret fields and malformed or oversized results', () => {
    const good={id:1,metadata:{title:'Title',description:'',language:'en',author:'',published:'',modified:'',schema_types:[]},untrusted:true,text:'Public'};
    assert.deepEqual(validateOutput('get_page',good),good);
    assert.throws(()=>validateOutput('get_page',{...good,cookie:'fixture'}));
    assert.throws(()=>validateOutput('get_page',{...good,metadata:{...good.metadata,secret:'fixture'}}));
    assert.throws(()=>validateOutput('get_page',{...good,untrusted:false}));
    assert.throws(()=>validateOutput('get_page',{...good,text:'x'.repeat(24001)}));
    assert.throws(()=>validateOutput('get_page_metadata',good));
    assert.throws(()=>validateOutput('search_content',{items:[],next_offset:10001,untrusted:true}));
});
