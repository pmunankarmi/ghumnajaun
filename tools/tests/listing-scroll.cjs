/** Exercise the real infinite-scroll controller, keeping ordinary pagination as the fallback. */
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const assert = require('assert/strict');
const theme = path.resolve(__dirname, '../../wordpress/ghumnajaun');
const source = fs.readFileSync(path.join(theme, 'assets/theme.js'), 'utf8');
const controller = source.slice(source.indexOf('function initListingScroll()'), source.indexOf('    initListingScroll();')) + '\ninitListingScroll();';
const tick = () => new Promise(resolve => setImmediate(resolve));

async function test(gridId, failure = false) {
    const base = 'https://example.test/ne/explore/?from=Lalitpur&q=park';
    let watcher, observed, fetches = 0, refreshed = 0, updated = 0;
    const status = () => ({ hidden: true, textContent: '', dataset: { loading: 'Loading', error: 'Use next link' } });
    function pager(page, next) {
        const state = status();
        return {
            dataset: { listingPagination: gridId, currentPage: String(page) },
            state,
            contains: () => false,
            querySelector: selector => selector === '[data-listing-status]' ? state : next ? { href: base + '&gj_page=' + next } : null,
            replaceWith: replacement => { current = replacement; },
        };
    }
    const card = n => ({
        classList: { contains: name => name === 'col' },
        querySelector: () => ({ href: 'https://example.test/guide/' + n, getAttribute: () => 'https://example.test/guide/' + n, dataset: {} }),
    });
    const grid = {
        id: gridId, children: [card(1)],
        setAttribute: () => {}, removeAttribute: () => {},
        append: fragment => grid.children.push(...fragment.items),
    };
    let current = pager(1, 2);
    const context = {
        URL, window: { location: { href: base, origin: 'https://example.test' }, IntersectionObserver: true, DOMParser: true },
        root: { querySelector: () => current },
        document: {
            getElementById: () => grid, activeElement: null,
            createDocumentFragment: () => ({ items: [], append(c) { this.items.push(c); } }),
            importNode: node => node,
        },
        IntersectionObserver: class {
            constructor(callback) { watcher = callback; }
            observe(element) { observed = element; }
            unobserve() { observed = null; }
        },
        DOMParser: class {
            parseFromString() {
                return { getElementById: () => ({ children: [card(1), card(2)] }), querySelector: () => pager(2, null) };
            }
        },
        fetch: async url => {
            fetches++;
            assert.equal(url, base + '&gj_page=2');
            if (failure) throw Error('offline');
            return { ok: true, url, text: async () => '<html></html>' };
        },
        updateLinks: () => updated++,
        refreshDestinationViews: () => refreshed++,
    };
    vm.runInNewContext(controller, context);
    assert.equal(observed, current, 'next page is observed');
    watcher([{ isIntersecting: true }]);
    watcher([{ isIntersecting: true }]); // concurrent callbacks cannot duplicate the request
    await tick();
    assert.equal(fetches, 1);
    if (failure) {
        assert.equal(grid.children.length, 1);
        assert.equal(current.state.textContent, 'Use next link');
        assert.ok(current.querySelector('[data-listing-next]'));
        assert.equal(observed, null, 'do not retry endlessly');
    } else {
        assert.equal(grid.children.length, 2, 'append only the unseen card');
        assert.equal(current.dataset.currentPage, '2');
        assert.equal(observed, null, 'last page stops automatic fetching');
        assert.equal(updated, 1);
        assert.equal(refreshed, 1, 'appended destinations refresh read-only view badges');
    }
}
(async () => {
    await test('gj-blog-posts');
    await test('gj-list');
    await test('gj-list', true);
    const styles = fs.readFileSync(path.join(theme, 'assets/styles.css'), 'utf8');
    assert.match(styles, /#gj \.destination-trip \.visitor-information-note\s*\{\s*margin: 16px 0 0;/, 'Note spacing takes precedence over generic destination paragraphs');
    assert.match(styles, /#gj \.blog-card strong\s*\{[^}]*line-height: 1\.2;/, 'Multiline article titles have more leading');
    assert.match(styles, /#gj :is\(figcaption, \.wp-caption-text, \.wp-element-caption\)\s*\{[^}]*font-style: italic;[^}]*color: var\(--muted\);/, 'Native and classic WordPress captions stand apart from body text');
    const explore = fs.readFileSync(path.join(theme, 'template-parts/explore.php'), 'utf8');
    const blog = fs.readFileSync(path.join(theme, 'template-parts/blog.php'), 'utf8');
    assert.match(explore, /'names' => \$page\['items'\]/);
    assert.match(blog, /'posts' => \$page\['items'\]/);
    assert.ok(blog.indexOf('array_filter') < blog.indexOf('gj_listing_page'), 'Filter the blog category before slicing pages');
    assert.ok(!source.slice(source.indexOf('function results()'), source.indexOf('function mapSearch')).includes("find('list').innerHTML"), 'Browser filters must not overwrite the paginated server grid');
    console.log('PASS Blog/Explore scroll continuation, deduplication, end-of-list, offline fallback, pagination and readability');
})().catch(error => { console.error(error); process.exit(1); });
