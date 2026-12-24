import * as esbuild from 'esbuild';
import { sassPlugin } from 'esbuild-sass-plugin';
import pkg from '../package.json' with { type: 'json' };

const watch = process.argv.includes('--watch');

const banner =
	`/*! ${pkg.title} - ${pkg.version}\n` +
	` * ${pkg.homepage}\n` +
	` * Copyright (c) Xtendify Technologies ${new Date().getFullYear()}\n` +
	` * Licensed GPLv2+` +
	` */\n`;

const files = [
	{
		in: 'assets/js/admin-add-calendar.js',
		out: 'admin-add-calendar.min',
	},
	{ in: 'assets/js/admin.js', out: 'admin.min' },
	{ in: 'assets/js/sc-event-admin.js', out: 'sc-event-admin.min' },
	{ in: 'assets/js/default-calendar.js', out: 'default-calendar.min' },
	{ in: 'assets/js/oauth-helper-admin.js', out: 'oauth-helper-admin.min' },
	{ in: 'assets/css/admin-add-calendar.css', out: 'admin-add-calendar.min' },
	{ in: 'assets/css/admin.css', out: 'admin.min' },
	{ in: 'assets/css/default-calendar-common.css', out: 'default-calendar-common.min' },
	{ in: 'assets/scss/default-calendar-retro-common.scss', out: 'default-calendar-retro-common.min' },
	{ in: 'assets/css/default-calendar-grid.css', out: 'default-calendar-grid.min' },
	{ in: 'assets/css/default-calendar-list.css', out: 'default-calendar-list.min' },

	{ in: 'assets/scss/design-system.scss', out: 'design-system.min' },
	{ in: 'assets/scss/connect.scss', out: 'connect.min' },
	{ in: 'assets/scss/misc-settings.scss', out: 'misc-settings.min' },
	{ in: 'assets/scss/add-ons.scss', out: 'add-ons.min' },
	{ in: 'assets/scss/admin-global.scss', out: 'admin-global.min' },
	{ in: 'assets/scss/sc-event-admin.scss', out: 'sc-event-admin.min' },
	{ in: 'assets/scss/sc-event-single.scss', out: 'sc-event-single.min' },
	{ in: 'assets/scss/default-calendar-grid-retro.scss', out: 'default-calendar-grid-retro.min' },
	{ in: 'assets/scss/default-calendar-list-retro.scss', out: 'default-calendar-list-retro.min' },
];

const defaultConfig = {
	bundle: true,
	sourcemap: true,
	banner: {
		js: banner,
		css: banner,
	},
	minify: true,
};

const config = {
	...defaultConfig,
	entryPoints: files,
	loader: {
		'.png': 'file',
		'.ttf': 'file',
		'.woff': 'file',
		'.eot': 'file',
		'.svg': 'file',
	},
	outdir: 'assets/generated',
	plugins: [sassPlugin()],
};

if (watch) {
	const ctx = await esbuild.context(config);
	console.log('watching...');
	await ctx.watch();
} else {
	await esbuild.build(config);
}
