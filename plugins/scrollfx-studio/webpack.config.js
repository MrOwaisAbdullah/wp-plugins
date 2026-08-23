/**
 * Extends @wordpress/scripts' default config with a second entry:
 * build/dashboard.js — the custom admin app (light deps, code-split from
 * the editor bundle).
 */
const defaults = require('@wordpress/scripts/config/webpack.config');

module.exports = {
	...defaults,
	entry: {
		...defaults.entry,
		dashboard: './src/dashboard/index.jsx',
	},
};
