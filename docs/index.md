---
layout: home

hero:
  name: think-tree
  text: ThinkPHP 8 树型结构工具包
  tagline: 一次初始化建立索引，输出树形下拉、UL 菜单、树形数组与统一响应。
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
  - title: 索引化结构
    details: 初始化时按父级分组建立索引，子节点定位 O(1)，递归渲染避免重复扫描数据集。
  - title: 多种通用输出
    details: 树形下拉、嵌套 UL、后台菜单、树形数组与扁平缩进列表，模板与占位符可自由定制。
  - title: 统一响应
    details: Tree::toResponse() 复用已初始化的树数据，将树数组、扁平列表输出为标准 JSON。
  - title: ThinkPHP 8.1 原生
    details: PHP 8.4 严格类型，服务自动合并配置，不可变 TreeConfig 注入容器，依赖 think-response ^9.0。
  - title: 当前栏目高亮
    details: 自动读取请求中 id 的数值参数并合并到选中集合，支持路由参数与查询参数。
  - title: 叶子节点控制
    details: onlyleaf 按子级结构或 fields.is_last 判断最终栏目。
---
