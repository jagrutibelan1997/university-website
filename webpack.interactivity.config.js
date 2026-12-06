const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const path = require( 'path' );

module.exports = {
	...defaultConfig,
	entry: {
		index: path.resolve( __dirname, 'src/frontend-interactivity/index.js' ),
	},
	experiments: {
		...defaultConfig.experiments,
		outputModule: true,
	},
	output: {
		...defaultConfig.output,
		path: path.resolve( __dirname, 'build/frontend-interactivity' ),
		module: true,
		chunkFormat: 'module',
		environment: {
			...defaultConfig.output.environment,
			module: true,
		},
		library: {
			type: 'module',
		},
	},
};
