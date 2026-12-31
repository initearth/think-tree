import { defineConfig } from 'vitepress'

export default defineConfig({
  lang: 'zh-CN',
  title: 'think-tree',
  description: 'ThinkPHP 8 树型结构工具包，支持无限级分类、HTML/JSON/JSON 字符串输出与 think-response 统一响应。',
  base: '/think-tree/',
  lastUpdated: true,
  head: [
    ['meta', { name: 'theme-color', content: '#3c8772' }]
  ],
  themeConfig: {
    nav: [
      { text: '指南', link: '/guide/' },
      { text: 'API', link: '/guide/api' },
      { text: '示例', link: '/guide/examples' }
    ],
    sidebar: {
      '/guide/': [
        {
          text: '开始',
          items: [
            { text: '介绍与安装', link: '/guide/' }
          ]
        },
        {
          text: '指南',
          items: [
            { text: '配置', link: '/guide/config' },
            { text: 'API 参考', link: '/guide/api' },
            { text: '常用示例', link: '/guide/examples' }
          ]
        }
      ]
    },
    socialLinks: [
      { icon: 'github', link: 'https://github.com/initearth/think-tree' }
    ],
    search: {
      provider: 'local'
    },
    outline: {
      level: [2, 3],
      label: '本页目录'
    },
    docFooter: {
      prev: '上一篇',
      next: '下一篇'
    },
    lastUpdated: {
      text: '最后更新'
    },
    editLink: {
      pattern: 'https://github.com/initearth/think-tree/edit/main/docs/:path',
      text: '在 GitHub 上编辑此页'
    },
    footer: {
      message: 'MIT Licensed',
      copyright: 'Copyright © initearth'
    }
  }
})
