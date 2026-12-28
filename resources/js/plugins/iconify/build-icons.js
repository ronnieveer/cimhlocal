/**
 * This is an advanced example for creating icon bundles for Iconify SVG Framework.
 *
 * It creates a bundle from:
 * - All SVG files in a directory.
 * - Custom JSON files.
 * - Iconify icon sets.
 * - SVG framework.
 *
 * This example uses Iconify Tools to import and clean up icons.
 * For Iconify Tools documentation visit https://docs.iconify.design/tools/tools2/
 */
import { promises as fs } from 'node:fs';
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
// Installation: npm install --save-dev @iconify/tools @iconify/utils @iconify/json @iconify/iconify
import { isEmptyColor, parseColors } from '@iconify/tools/lib/colors/parse.js';
import { importDirectory } from '@iconify/tools/lib/import/directory.js';
import { runSVGO } from '@iconify/tools/lib/optimise/svgo.js';
import { cleanupSVG } from '@iconify/tools/lib/svg/cleanup.js';
import { getIcons, getIconsCSS, stringToIcon } from '@iconify/utils';
// Create require function for ES modules
const require = createRequire(import.meta.url);
const sources = {
    svg: [
    // {
    //   dir: 'resources/images/iconify-svg',
    //   monotone: true,
    //   prefix: 'custom',
    // },
    // {
    //   dir: 'emojis',
    //   monotone: false,
    //   prefix: 'emoji',
    // },
    ],
    icons: [
    // 'mdi:home',
    // 'mdi:account',
    // 'mdi:login',
    // 'mdi:logout',
    // 'octicon:book-24',
    // 'octicon:code-square-24',
    ],
    json: [
        // Custom JSON file
        // 'json/gg.json',
        // Iconify JSON file (@iconify/json is a package name, /json/ is directory where files are, then filename)
        // Tabler set: bundle only the icons actually referenced in source (see getUsedTablerIcons below),
        // plus any extra icons referenced only at runtime (menu_master.iconClass / shortcuts from the DB).
        {
            filename: require.resolve('@iconify-json/tabler/icons.json'),
            icons: [...getUsedTablerIcons(), ...getBackendOnlyIcons()],
        },
        {
            filename: require.resolve('@iconify-json/mdi/icons.json'),
            icons: [
                'close-circle',
                'language-javascript',
                'language-typescript',
            ],
        },
        {
            filename: require.resolve('@iconify-json/fa/icons.json'),
            icons: [
                'circle',
            ],
        },
        // Custom file with only few icons
        // {
        //   filename: require.resolve('@iconify-json/line-md/icons.json'),
        //   icons: [
        //     'home-twotone-alt',
        //     'github',
        //     'document-list',
        //     'document-code',
        //     'image-twotone',
        //   ],
        // },
    ],
};
// File to save bundle to
const target = join(__dirname, 'icons.css');
(async function () {
    // Create directory for output if missing
    const dir = dirname(target);
    try {
        await fs.mkdir(dir, {
            recursive: true,
        });
    }
    catch (err) {
        //
    }
    const allIcons = [];
    /**
     * Convert sources.icons to sources.json
     */
    if (sources.icons) {
        const sourcesJSON = sources.json ? sources.json : (sources.json = []);
        // Sort icons by prefix
        const organizedList = organizeIconsList(sources.icons);
        for (const prefix in organizedList) {
            const filename = require.resolve(`@iconify/json/json/${prefix}.json`);
            sourcesJSON.push({
                filename,
                icons: organizedList[prefix],
            });
        }
    }
    /**
     * Bundle JSON files and collect icons
     */
    if (sources.json) {
        for (let i = 0; i < sources.json.length; i++) {
            const item = sources.json[i];
            // Load icon set
            const filename = typeof item === 'string' ? item : item.filename;
            const content = JSON.parse(await fs.readFile(filename, 'utf8'));
            for (const key in content) {
                if (key === 'prefix' && content.prefix === 'tabler') {
                    for (const k in content.icons)
                        content.icons[k].body = content.icons[k].body.replace(/stroke-width="2"/g, 'stroke-width="1.5"');
                }
            }
            // Filter icons
            if (typeof item !== 'string' && item.icons?.length) {
                const filteredContent = getIcons(content, item.icons);
                if (!filteredContent)
                    throw new Error(`Cannot find required icons in ${filename}`);
                // Collect filtered icons
                allIcons.push(filteredContent);
            }
            else {
                // Collect all icons from the JSON file
                allIcons.push(content);
            }
        }
    }
    /**
     * Bundle custom SVG icons and collect icons
     */
    if (sources.svg) {
        for (let i = 0; i < sources.svg.length; i++) {
            const source = sources.svg[i];
            // Import icons
            const iconSet = await importDirectory(source.dir, {
                prefix: source.prefix,
            });
            // Validate, clean up, fix palette, etc.
            await iconSet.forEach(async (name, type) => {
                if (type !== 'icon')
                    return;
                // Get SVG instance for parsing
                const svg = iconSet.toSVG(name);
                if (!svg) {
                    // Invalid icon
                    iconSet.remove(name);
                    return;
                }
                // Clean up and optimise icons
                try {
                    // Clean up icon code
                    await cleanupSVG(svg);
                    if (source.monotone) {
                        // Replace color with currentColor, add if missing
                        // If icon is not monotone, remove this code
                        await parseColors(svg, {
                            defaultColor: 'currentColor',
                            callback: (attr, colorStr, color) => {
                                return !color || isEmptyColor(color) ? colorStr : 'currentColor';
                            },
                        });
                    }
                    // Optimise
                    await runSVGO(svg);
                }
                catch (err) {
                    // Invalid icon
                    console.error(`Error parsing ${name} from ${source.dir}:`, err);
                    iconSet.remove(name);
                    return;
                }
                // Update icon from SVG instance
                iconSet.fromSVG(name, svg);
            });
            // Collect the SVG icon
            allIcons.push(iconSet.export());
        }
    }
    // Generate CSS from collected icons
    const cssContent = allIcons
        .map(iconSet => getIconsCSS(iconSet, Object.keys(iconSet.icons), {
        iconSelector: '.{prefix}-{name}',
        mode: 'mask',
    }))
        .join('\n');
    // Save the CSS to a file
    await fs.writeFile(target, cssContent, 'utf8');
    console.log(`Saved CSS to ${target}!`);
})().catch(err => {
    console.error(err);
});
/**
 * Scan the application source for every tabler icon name referenced, so only
 * the icons actually used are bundled into icons.css (instead of the entire
 * ~12,000 icon Tabler set). Keeps the bundle lean and self-syncing: adding a
 * new tabler-* icon to source automatically includes it on the next build.
 */
function getUsedTablerIcons() {
    const iconifyDir = dirname(fileURLToPath(import.meta.url));
    const srcDir = dirname(dirname(iconifyDir));
    const extensions = ['.vue', '.js', '.ts', '.json', '.scss', '.tsx', '.jsx'];
    const names = [];
    function walk(dir) {
        for (const entry of readdirSync(dir)) {
            const full = join(dir, entry);
            const stat = statSync(full);
            if (stat.isDirectory()) {
                walk(full);
            }
            else if (extensions.includes(extname(entry))) {
                const content = readFileSync(full, 'utf8');
                const matches = content.match(/\btabler-[a-z0-9-]+/g);
                if (matches)
                    names.push(...matches.map(name => name.slice(7)));
            }
        }
    }
    walk(srcDir);
    return [...new Set(names)];
}

/**
 * Tabler icon names used ONLY by backend-driven UI (menu_master.iconClass and
 * user shortcut rows in the DB). These never appear verbatim in static frontend
 * source, so the source scan above cannot see them; without bundling them the
 * sidebar/shortcuts render empty squares. Keep this list in sync whenever such
 * an icon is introduced.
 */
function getBackendOnlyIcons() {
    return [
        'stethoscope',
        'message-circle-2',
    ];
}
function extname(file) {
    const i = file.lastIndexOf('.');
    return i === -1 ? '' : file.slice(i);
}
/**
 * Sort icon names by prefix
 */
function organizeIconsList(icons) {
    const sorted = Object.create(null);
    icons.forEach(icon => {
        const item = stringToIcon(icon);
        if (!item)
            return;
        const prefix = item.prefix;
        const prefixList = sorted[prefix] ? sorted[prefix] : (sorted[prefix] = []);
        const name = item.name;
        if (!prefixList.includes(name))
            prefixList.push(name);
    });
    return sorted;
}
