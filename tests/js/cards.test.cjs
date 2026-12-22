// Mounts every card from the built bundle (dist/js/entry.js) with real Vue 3 and small
// stand-ins for Nova 5's globals, and fails on any Vue warning or render error.
// Run: npm run build && npm test
const { JSDOM } = require("jsdom");
const fs = require("fs");
const path = require("path");
const vm = require("vm");
const assert = require("assert");

const dom = new JSDOM('<!doctype html><div id="app"></div>', { runScripts: "dangerously", pretendToBeVisual: true, url: "https://nova.test/nova" });
const win = dom.window;
for (const key of ["window", "document", "Element", "SVGElement", "HTMLElement"]) global[key] = key === "window" ? win : win[key];
const Vue = require("vue/dist/vue.cjs.js");

const responses = {
    "/nova-vendor/stepanenko3/nova-cards/system-resources": {
        disk_space: { total: { memory: "100.00", unit: "GB" }, used: { memory: "40.00", unit: "GB" }, use_percentage: 40 },
        memory_usage: { total: { memory: "16.00", unit: "GB" }, used: { memory: "8.00", unit: "GB" }, use_percentage: 50 },
        cpu_usage: { name: "Test CPU", use_percentage: 12.5 },
    },
    "/nova-vendor/stepanenko3/nova-cards/versions": { os: "Linux", php: "8.5.0", database: "sqlite 3.46.0", laravel: "13.0.0", nova: "5.0.0" },
    "/nova-vendor/stepanenko3/nova-cards/scheduled-jobs": [{ command: "inspire", expression: "* * * * *", humanReadableNextRun: "1 minute from now" }],
    "/nova-vendor/stepanenko3/nova-cards/ssl": { issuer: "Test CA", is_valid: true, expiration_date: "2 months from now", expiration_date_in_days: 60 },
    "/nova-vendor/stepanenko3/nova-cards/weather": {
        name: "Tokyo", timezone: 32400, sys: { country: "JP", sunrise: 1766354400, sunset: 1766390400 },
        weather: [{ icon: "01d", description: "clear sky" }], main: { temp: 10.4, feels_like: 9.6, humidity: 40 },
    },
};
const requested = [];
const fetchStub = async (url) => {
    const key = String(url).split("?")[0];
    requested.push(String(url));
    if (String(url).includes("q=Nowhere")) return { json: async () => ({ message: "Set OPENWEATHER_API_KEY to show the weather." }) };
    if (!(key in responses)) throw new Error("unexpected fetch " + url);
    return { json: async () => JSON.parse(JSON.stringify(responses[key])) };
};

// Like Nova's __(): the loaded translations, then :key replacements.
let translations = {};
const __ = (key, replace = {}) => Object.entries(replace).reduce((text, [k, v]) => text.replace(new RegExp(`:${k}`, "g"), String(v)), translations[key] ?? key);
const LaravelNova = { useLocalization: () => ({ __ }) };
// Stand-in for Nova 5's LaravelNovaUi.Icon (props: name = Heroicons v2 name, type = outline|solid|mini|micro)
// that reports names Heroicons v2 does not have; those render nothing in Nova.
const heroicons = require("@heroicons/vue/24/outline");
const iconProblems = [];
const iconsSeen = new Set();
const LaravelNovaUi = {
    Icon: {
        props: { name: { default: "ellipsis-horizontal" }, type: { default: "outline" } },
        setup(props) {
            const component = props.name.replace(/(^|-)([a-z0-9])/g, (_, __, c) => c.toUpperCase()) + "Icon";
            if (!heroicons[component]) iconProblems.push(`unknown Heroicons v2 icon "${props.name}"`);
            if (!["outline", "solid", "mini", "micro"].includes(props.type)) iconProblems.push(`invalid icon type "${props.type}"`);
            iconsSeen.add(props.name);
            return () => Vue.h("svg", { "data-icon": props.name });
        },
    },
};
const registered = {};
const Nova = { booting(cb) { cb({ component: (n, c) => (registered[n] = c) }, {}); } };

const ctx = vm.createContext({ window: win, document: win.document, Vue, LaravelNova, LaravelNovaUi, Nova, console, fetch: fetchStub, setInterval, clearInterval, setTimeout, clearTimeout, URLSearchParams, Intl, Date, Math, globalThis: null });
ctx.globalThis = ctx; ctx.self = ctx;
vm.runInContext(fs.readFileSync(path.join(__dirname, "../../dist/js/entry.js"), "utf8"), ctx);
global.fetch = fetchStub;

const problems = [];
// What PollingTrait::initPolling() sends.
const pollingMeta = { polling: true, pollingStart: false, pollingTime: 10000 };
async function mount(name, card) {
    const root = win.document.createElement("div");
    win.document.body.appendChild(root);
    const app = Vue.createApp({ components: { C: registered[name] }, data: () => ({ card }), template: '<C :card="card" />' });
    for (const [n, c] of Object.entries(registered)) app.component(n, c);
    app.component("Loader", { template: "<span></span>" });
    // Nova 5's own global (Buttons/InertiaButton.vue); anything Nova 5 lacks fails as an unresolved component.
    app.component("InertiaButton", { props: ["href", "variant"], template: '<a data-inertia :href="href"><slot /></a>' });
    app.directive("tooltip", {});
    app.config.globalProperties.__ = __;
    app.config.warnHandler = (msg) => problems.push(`${name}: ${msg}`);
    app.config.errorHandler = (err) => problems.push(`${name}: ${err && err.stack}`);
    app.mount(root);
    for (let i = 0; i < 5; i++) { await new Promise((r) => setTimeout(r, 0)); await Vue.nextTick(); }
    const text = root.textContent.replace(/\s+/g, " ").trim();
    return { root, text, app };
}

(async () => {
    const expected = ["calendar-card", "countdown-card", "embed-card", "environment-card", "greeter-card", "html-card", "linkable-card", "percentage-card", "scheduled-jobs-card", "ssl-card", "system-resources-card", "versions-card", "weather-card", "world-clock-card"];
    for (const n of expected) assert.ok(registered[n], `registers ${n}`);

    let r = await mount("system-resources-card", { ...pollingMeta, title: "Resources", polling: true });
    assert.match(r.text, /Test CPU/); assert.match(r.text, /8\.00/);

    r = await mount("versions-card", { ...pollingMeta, title: "Versions" });
    assert.match(r.text, /sqlite 3\.46\.0/); assert.match(r.text, /13\.0\.0/);

    r = await mount("scheduled-jobs-card", { ...pollingMeta, title: "Jobs" });
    assert.match(r.text, /inspire/); assert.match(r.text, /1 minute from now/);

    r = await mount("ssl-card", { ...pollingMeta, domain: "example.com" });
    assert.match(r.text, /Test CA/);
    assert.match(r.text, /\(\s*60 days\s*\)/, r.text);

    r = await mount("weather-card", { ...pollingMeta, city: "Tokyo", lang: "en" });
    assert.match(r.text, /Tokyo, JP/);
    // 1766354400 = 2025-12-21 22:00 UTC; Tokyo is UTC+9 -> 07:00, whatever the browser's zone.
    assert.match(r.text, /Sunrise\s*07:00/, r.text);
    assert.ok(r.root.querySelector("img").getAttribute("src").startsWith("https://"), "icon over https");
    r = await mount("weather-card", { ...pollingMeta, city: "Nowhere" });
    assert.match(r.text, /Set OPENWEATHER_API_KEY to show the weather\./, "shows why there is no weather");

    // ->startPolling()->pollingTime(20) keeps fetching.
    const before = requested.length;
    r = await mount("versions-card", { ...pollingMeta, pollingStart: true, pollingTime: 20 });
    await new Promise((res) => setTimeout(res, 120));
    assert.ok(requested.length - before >= 3, `polling refetches (${requested.length - before} requests)`);
    r.app.unmount();

    r = await mount("percentage-card", { name: "Done", count: 1, total: 4, label: "tasks", percentagePrecision: 0 });
    assert.match(r.text, /Done\s*25%\s*1 of 4 tasks/, r.text);
    r = await mount("percentage-card", { name: "Empty", count: 0, total: 0, label: "", percentagePrecision: 2 });
    assert.match(r.text, /No Data/); assert.doesNotMatch(r.text, /NaN/);

    win.__htmlCardRan = 0;
    r = await mount("html-card", { content: "<p>Hello</p><script>window.__htmlCardRan++</script>", center: true });
    assert.match(r.text, /Hello/);
    assert.strictEqual(win.__htmlCardRan, 1, "script in HtmlCard runs once");
    r = await mount("html-card", { content: "<b>Bare</b>", withoutCardStyles: true });
    assert.match(r.text, /Bare/);

    r = await mount("world-clock-card", { title: "Clock", timezones: ["Asia/Tokyo", "UTC"] });
    const tokyo = new Date().toLocaleString("sv-SE", { timeZone: "Asia/Tokyo" }).slice(11, 16);
    assert.ok(r.text.includes(tokyo), `Tokyo time ${tokyo} shown in: ${r.text}`);
    assert.match(r.text, /Tokyo/); assert.doesNotMatch(r.text, /Asia\/Tokyo/, "shows the city, the zone is the tooltip");
    assert.strictEqual(r.root.querySelector("td[title]").getAttribute("title"), "Asia/Tokyo");

    r = await mount("calendar-card", { day: { name: "Monday", withMonth: "22 December" }, year: 2026, dayOfWeek: 1, dayOfYear: 356, weekOfMonth: 4, weekOfYear: 52, daysInMonth: 31, quarter: 4, timezone: "UTC" });
    assert.match(r.text, /Monday 22 December/);
    r = await mount("countdown-card", { title: "Launch", to: Date.now() + 3600e3, label: "until launch" });
    assert.match(r.text, /until launch/);
    r = await mount("embed-card", { url: "https://example.com", hasPadding: true });
    r = await mount("environment-card", { title: "Env", env: "production" });
    assert.match(r.text, /production/i);
    r = await mount("linkable-card", { title: "Docs", subtitle: "Read", url: "https://example.com", target: "_blank" });
    assert.match(r.text, /Docs/);
    r = await mount("greeter-card", { user_name: "Ada Lovelace", message: "Hi,", buttons: [{ name: "Profile", target: "/profile" }, { name: "Docs", target: "https://nova.laravel.com/docs" }], stats: [{ value: "3", label: "Posts" }], verified: true });
    assert.match(r.text, /Ada Lovelace/);

    const links = [...r.root.querySelectorAll("a")].map((a) => [a.textContent.trim(), a.getAttribute("href"), a.hasAttribute("data-inertia")]);
    assert.deepStrictEqual(links, [["Profile", "/profile", true], ["Docs", "https://nova.laravel.com/docs", false]], "buttons: Inertia for the app, plain links elsewhere");
    // #11: with the package's uk.json loaded the cards speak Ukrainian, :days included.
    translations = require("../../resources/lang/uk.json");
    r = await mount("ssl-card", { ...pollingMeta, domain: "example.com" });
    assert.match(r.text, /Видавець/); assert.match(r.text, /\(\s*60 дн\.\s*\)/, r.text); assert.match(r.text, /Сертифікат дійсний/);
    r = await mount("system-resources-card", pollingMeta);
    assert.match(r.text, /Метрики сервера/); assert.match(r.text, /Використано/);
    translations = {};

    assert.deepStrictEqual([...new Set(iconProblems)], [], "icons");
    for (const icon of ["arrow-path", "clock"]) assert.ok(iconsSeen.has(icon), `${icon} icon rendered: ${[...iconsSeen]}`);
    assert.ok(iconsSeen.has("sun") || iconsSeen.has("moon"), "world clock icon rendered");
    assert.deepStrictEqual(problems, [], "no Vue warnings or errors:\n" + problems.join("\n"));
    console.log(`ok - ${expected.length} cards registered and rendered; requests: ${requested.length}`);
    process.exit(0);
})().catch((e) => { console.error(e); console.error(problems.join("\n")); process.exit(1); });
