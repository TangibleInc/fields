import path from 'path'
import config from './tangible.config.js'

const { styles } = config

export default (({ mode }) => ({
  css: {
    transformer   : 'lightningcss',
  },
  build: {
    outDir        : 'assets/build',
    // build directory is shared with the roller
    emptyOutDir   : false,
    cssMinify     : mode !== 'development',
    rollupOptions : {
      input   : styles.map(({ src }) => src),
      output  : {
        assetFileNames: asset => {

          const style = styles.find(
            ({ src }) => (asset.originalFileNames ?? [])
              .some(name => name.endsWith(src))
          )

          if (!style) {
            throw new Error(
              `No destination in tangible.config.js for ${asset.names?.[0]}`
            )
          }
          return path.relative('assets/build', style.dest)
        }
      }
    }
  }
}))
