require('@babel/register')
const webpack = require('webpack')
const path = require('path')
const glob = require('glob')
const webpackConfig = require('./webpack.config.babel').default
const { VueLoaderPlugin } = require('vue-loader')
const commonConfig = require('./dll.webpack.config.babel').default.find(
  config => config.name === 'common'
)
const testFiles = process.env.XE_TEST_FILES
  ? process.env.XE_TEST_FILES.split(',')
      .map(file => file.trim())
      .filter(Boolean)
  : ['tests/**/*.spec.js']

const expandFiles = (pattern, options = {}) =>
  glob
    .sync(path.resolve(__dirname, pattern), {
      nodir: true,
      follow: true
    })
    .map(file => Object.assign({ pattern: file }, options))

module.exports = function (config) {
  config.set({
    basePath: '',
    frameworks: ['mocha'],
    files: [
      ...expandFiles('node_modules/jquery/dist/jquery.js', { watched: false }),
      ...expandFiles('../../assets/vendor.js', { watched: false }),
      ...expandFiles('../../assets/common.js', { watched: false }),
      ...expandFiles('../../assets/**/*.{css,png,jpg,jpeg,gif,svg,woff,woff2,ttf,eot}', {
        included: false,
        watched: false
      }),
      ...expandFiles('../../assets/core/**/*.js', { included: false, watched: false }),
      ...expandFiles('../../assets/vendor/**/*.js', { included: false, watched: false }),
      ...[].concat(...testFiles.map(pattern => expandFiles(pattern)))
    ],
    proxies: {
      '/assets/': '/absolute' + path.resolve(__dirname, '../../assets') + '/'
    },
    preprocessors: {
      'tests/**/*.js': ['webpack']
    },
    reporters: ['mocha'],
    hostname: '127.0.0.1',
    listenAddress: '127.0.0.1',
    port: 9876,
    colors: true,
    logLevel: config.LOG_INFO,
    autoWatch: !process.env.CI,
    browsers: ['jsdom'],
    singleRun: Boolean(process.env.CI),
    concurrency: 1,
    webpack: {
      mode: 'development',
      devtool: 'inline-source-map',
      module: {
        rules: [
          ...webpackConfig.module.rules,
          ...commonConfig.module.rules.filter(rule => rule.test.test('.vue'))
        ]
      },
      resolve: webpackConfig.resolve,
      externals: webpackConfig.externals,
      plugins: [
        ...webpackConfig.plugins.filter(plugin => plugin instanceof webpack.DllReferencePlugin),
        new VueLoaderPlugin()
      ],
      watch: false
    },
    webpackServer: {
      noInfo: true
    }
  })
}
