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
    details: 支持树形下拉框、UL 列表、后台菜单、layui nav/menu 循环结构及 tree/treeTable/dropdown 数据。
  - title: 当前栏目高亮
    details: 自动读取当前请求 URL 中 id 的数值，输出选中与展开状态。
  - title: 灵活配置
    details: 配置按 default 与 layui 各模块拆分，主键、名称字段、模板和子级字段均可调整。
  - title: 便捷查询
    details: 快速获取直属子级、全部子孙节点、父级路径及其 ID 集合。
  - title: 叶子节点控制
    details: 只允许选择最终栏目，可按子级结构自动判断，也可读取 is_last 字段。
  - title: ThinkPHP 8.1 原生
    details: PHP 8.4 严格类型、服务自动注册配置、初始化 O(1) 索引，依赖 topthink/framework 与 initearth/think-response。
  - title: 统一响应
    details: 通过 toResponse() 将树数据、下拉选项与 layui 组件数据输出为 think-response 统一 JSON 响应。
---
