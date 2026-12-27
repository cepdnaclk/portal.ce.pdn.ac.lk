const mix = require('laravel-mix')

/*
 |--------------------------------------------------------------------------
 | Mix Asset Management
 |--------------------------------------------------------------------------
 |
 | Mix provides a clean, fluent API for defining some Webpack build steps
 | for your Laravel application. By default, we are compiling the Sass
 | file for the application as well as bundling up all the JS files.
 |
 */

// CoreUI 3 and our @import lines use Sass syntax that is removed in Sass 3, and each
// build repeats the same warnings. Remove this before upgrading Sass to version 3.
const sassOptions = {
    outputStyle: 'expanded', // Mix's own default, which passing sassOptions replaces
    quietDeps: true,
    silenceDeprecations: ['import'],
}

mix.setPublicPath('public')
    .setResourceRoot('../') // Turns assets paths in css relative to css file
    .vue({ version: 3, runtimeOnly: true })
    .sass('resources/sass/frontend/app.scss', 'css/frontend.css', { sassOptions })
    .sass('resources/sass/backend/app.scss', 'css/backend.css', { sassOptions })
    .js('resources/js/frontend/app.js', 'js/frontend.js')
    .js('resources/js/backend/app.js', 'js/backend.js')
    .extract([
        'alpinejs',
        'jquery',
        'bootstrap',
        'popper.js',
        'axios',
        'sweetalert2',
        'lodash',
    ])
    .sourceMaps()

// Vue's bundler build reads this flag; Mix defines only the other two.
mix.webpackConfig((webpack) => ({
    plugins: [
        new webpack.DefinePlugin({
            __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: 'false',
        }),
    ],
}))

mix.copyDirectory('vendor/tinymce/tinymce', 'public/js/tinymce')

if (mix.inProduction()) {
    mix.version()
} else {
    // Uses inline source-maps on development
    mix.webpackConfig({
        devtool: 'inline-source-map',
    })
}
