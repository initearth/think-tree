<?php

namespace InitEarth\ThinkTree\Layui;

/**
 * layui 时间线渲染
 *
 * 输出纯静态 layui-timeline HTML。
 */
class LayuiTimeline extends Component
{
    /**
     * 渲染 layui 时间线的循环项
     *
     * 仅输出 layui-timeline-item 结构，外层时间线容器由调用方自行包裹。
     *
     * @param array  $data    时间线数据
     * @param string $title   标题字段名
     * @param string $content 内容字段名，内容支持 HTML
     * @param string $icon    图标字段名，值为 layui 图标类名
     * @return string
     */
    public function render(array $data = [], $title = '', $content = '', $icon = '')
    {
        if (!$data) {
            return '';
        }

        $title = $title !== '' ? $title : $this->tree->getLayuiConfig('timeline', 'title', 'title');
        $content = $content !== '' ? $content : $this->tree->getLayuiConfig('timeline', 'content', 'content');
        $icon = $icon !== '' ? $icon : $this->tree->getLayuiConfig('timeline', 'icon', 'icon');

        $html = '';
        foreach ($data as $item) {
            $iconClass = 'layui-icon layui-timeline-axis';
            if (isset($item[$icon]) && $item[$icon] !== '') {
                $iconClass .= ' ' . htmlspecialchars($item[$icon], ENT_QUOTES, 'UTF-8');
            }

            $contentHtml = '<div class="layui-timeline-content layui-text">';
            if (isset($item[$title]) && $item[$title] !== '') {
                $contentHtml .= '<h3 class="layui-timeline-title">'
                    . htmlspecialchars($item[$title], ENT_QUOTES, 'UTF-8') . '</h3>';
            }
            if (isset($item[$content]) && $item[$content] !== '') {
                $contentHtml .= $item[$content];
            }
            $contentHtml .= '</div>';

            $html .= '<div class="layui-timeline-item"><i class="' . $iconClass . '"></i>'
                . $contentHtml . '</div>';
        }

        return $html;
    }
}
