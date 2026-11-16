import { visualizer } from 'rollup-plugin-visualizer'

export default {
  build: [

    /**
     * Script: Common for all contexts
     */
    {
      src: 'assets/src/global.ts',
      dest: 'assets/build/index.min.js',
      react: 'wp',
      rollupPlugins: [
        visualizer({
          filename: '.rollup-plugin-visualizer.html',
        })
      ],
    },

    /**
     * Copy styles from @tangible/ui, but prefix with .tf-interface to prevent
     * conflict with other version of tangible-ui
     * 
     * .tui-interface         -> .tf-interface.tui-interface
     * :where(.tui-interface) -> .tf-interface:where(.tui-interface)
     * .tui-button            -> .tf-interface .tui-button
     */
    {
      task: 'sass',
      src: 'node_modules/@tangible/ui/styles/all.unlayered.css',
      dest: 'assets/build/all.unlayered.min.css',
      map: false,
      postCssPlugins: [{
        postcssPlugin: 'prefix-tui',
        Rule(rule) {
          const parent = rule.parent
          if (parent?.type === 'atrule' && /keyframes$/i.test(parent.name)) return

          rule.selectors = rule.selectors.map(selector => {
            const trimmed = selector.trim()
            if (trimmed.startsWith('.tf-interface')) return selector

            return /^(:where\(\.tui-interface\)|\.tui-interface)/.test(trimmed)
              ? '.tf-interface' + trimmed
              : '.tf-interface ' + trimmed
          })
        }
      }],
    },

    /**
     * Example
     */
    {
      src: 'assets/src/example/index.ts',
      dest: 'assets/build/example.min.js',
      react: 'wp',
    },
  ],
  /**
   * Styles are built by Vite, and not by the roller: the roller uses its own
   * version of sass (1.69.5), so the version from package.json would be ignored
   *
   * The list is kept here with the same format as the build tasks, and is
   * read by vite.config.js
   *
   * @see https://github.com/TangibleInc/fields/pull/98#issuecomment-6297745665
   * @see https://github.com/TangibleInc/tangible-roller/blob/main/package.json
   */
  styles: [
    {
      src: 'assets/src/contexts/default/index.scss',
      dest: 'assets/build/default/index.min.css'
    },
    {
      src: 'assets/src/contexts/wp/index.scss',
      dest: 'assets/build/wp/index.min.css'
    },
    {
      src: 'assets/src/contexts/elementor/index.scss',
      dest: 'assets/build/elementor/index.min.css'
    },
    {
      src: 'assets/src/contexts/beaver-builder/index.scss',
      dest: 'assets/build/beaver-builder/index.min.css'
    },
    {
      src: 'assets/src/example/index.scss',
      dest: 'assets/build/example.min.css',
    },
  ],
  archive: {
    root: 'tangible-fields',
    src: [
      '*.php',
      'assets/**',
      'dynamic-values/**',
      'elements/**',
      'example/**',
      'fields/**',
      'vendor/tangible/**',
      'readme.txt'
    ],
    dest: 'publish/tangible-fields.zip',
    exclude: [
      'assets/src',
      '**/tests',
      '**/*.scss',
      '**/*.jsx',
      '**/*.ts',
      '**/*.tsx'
    ],
  },
  /**
   * Dependencies for production are installed in `vendor/tangible`, which is included
   * in the published zip package. Those for development are in `tangible-dev`, which
   * is excluded from the archive.
   * 
   * In the file `.wp-env.json`, these folders are mounted to the virtual file system
   * for local development and testing.
   */
  install: [
    {
      git: 'git@github.com:tangibleinc/framework',
      dest: 'vendor/tangible/framework',
      branch: 'main',
    },
    {
      git: 'git@github.com:tangibleinc/updater',
      dest: 'vendor/tangible/updater',
      branch: 'main',
    },
  ],
  installDev: [
    {
      zip: 'https://downloads.wordpress.org/plugin/beaver-builder-lite-version.latest-stable.zip',
      dest: 'vendor/tangible-dev/beaver-builder-lite-version'
    },
    {
      zip: 'https://downloads.wordpress.org/plugin/elementor.latest-stable.zip',
      dest: 'vendor/tangible-dev/elementor'
    },
  ] 
}
