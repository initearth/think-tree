---
layout: home

hero:
  name: think-tree
  text: ThinkPHP 通用树型结构生成类
  tagline: 基于 id / pid 字段构建无限级分类，轻松输出树形下拉框、UL 列表、后台菜单与树形数组。
  actions:
    - theme: brand
      text: 快速开始
      link: /guide/
    - theme: alt
      text: API 参考
      link: /guide/api
    - theme: alt
      text: GitHub
      link: https://github.com/initearth/think-tree

features:
  - title: 无限级分类
    details: 基于 id / pid 字段构建任意层级的树型结构，不依赖数据库扩展。
  - title: 多种输出
    details: 支持树形下拉框、UL 列表、后台菜单、layui 导航/菜单/树/树表/下拉/时间线及树形数组。
  - title: 灵活配置
    details: 主键、父级、名称字段，以及空格占位符和修饰符号均可配置。
  - title: 便捷查询
    details: 快速获取直属子级、全部子孙节点、父级路径及其 ID 集合。
  - title: 叶子节点控制
    details: 只允许选择最终栏目，可按子级结构自动判断，也可读取 is_last 字段。
  - title: 轻量无侵入
    details: 单个类实现，零额外依赖，兼容 ThinkPHP 8.1+。
---
