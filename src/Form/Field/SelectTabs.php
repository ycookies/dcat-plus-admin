<?php

namespace Dcat\Admin\Form\Field;

use Dcat\Admin\Admin;
use Dcat\Admin\Form\Field;
use Dcat\Admin\Support\Helper;

/**
 * 分组 Tab 选择器：Select 的分组变体，面向「选项很多且有天然分组」的场景。
 * 下拉面板顶部为分组 label 作为 tabs（放不下时横向滚动），点 tab 切换该分组的
 * 选项列表；搜索框非空时跨全部分组过滤，结果按分组显示小标题。单选。
 *
 * 数据结构（与 Select::groups 同构，支持 Closure 延迟求值）：
 *   $form->selectTabs('page', '页面路径')->groups([
 *       ['label' => '默认分组', 'options' => ['pages/index/index' => 'index', ...]],
 *       ['label' => '课程', 'options' => ['sub-packages/fithub/coach/courses' => '课程主页']],
 *   ]);
 *
 * 回填：编辑时按存的裸值反查所在分组，渲染时即显示选项 label（附分组小徽标）、
 * 打开面板自动激活对应 tab；值在所有分组都找不到时直接显示裸值本身（选项列表
 * 更新导致旧值失效的兜底）；空值显示 placeholder。
 */
class SelectTabs extends Field
{
    protected $view = 'admin::form.select-tabs';

    /**
     * 分组数据：[['label' => 'xx', 'options' => [值 => 显示名]], ...].
     *
     * @var array|\Closure
     */
    protected $groups = [];

    /**
     * 设置分组数据.
     *
     * @param  array|\Closure  $groups
     * @return $this
     */
    public function groups($groups)
    {
        $this->groups = $groups;

        return $this;
    }

    /**
     * groups() 别名，语义对齐 Select::options.
     *
     * @param  array|\Closure  $options
     * @return $this
     */
    public function options($options = [])
    {
        return $this->groups($options);
    }

    /**
     * 求值并规整分组数据：label 转 string、options 值统一转 string.
     */
    protected function formatGroups(): array
    {
        $groups = $this->groups;
        if ($groups instanceof \Closure) {
            $groups = $groups->bindTo($this->values());
            $groups = call_user_func($groups, $this->value(), $this);
        }

        $formatted = [];
        foreach (Helper::array($groups) as $group) {
            $formatted[] = [
                'label'   => (string) ($group['label'] ?? ''),
                'options' => array_map('strval', Helper::array($group['options'] ?? [])),
            ];
        }

        return $formatted;
    }

    /**
     * {@inheritdoc}
     */
    public function render()
    {
        $groups = $this->formatGroups();

        // 展平建 值 => ['label' => 显示名, 'group' => 分组下标] 映射，用于回显与定位
        $flat = [];
        foreach ($groups as $index => $group) {
            foreach ($group['options'] as $value => $label) {
                $flat[$value] = $flat[$value] ?? ['label' => $label, 'group' => $index];
            }
        }

        $selected = $this->value();
        $selected = ($selected === null) ? '' : (string) $selected;

        // 回显：找到 = 选项显示名；找不到 = 裸值本身；空 = placeholder（blade 内判断）
        if ($selected === '') {
            $displayText = '';
            $displayGroup = '';
            $activeGroup = 0;
        } elseif (isset($flat[$selected])) {
            $displayText = $flat[$selected]['label'];
            $displayGroup = $groups[$flat[$selected]['group']]['label'];
            $activeGroup = $flat[$selected]['group'];
        } else {
            $displayText = $selected;
            $displayGroup = '';
            $activeGroup = 0;
        }

        $this->addVariables([
            'groups'       => $groups,
            'displayText'  => $displayText,
            'displayGroup' => $displayGroup,
            'activeGroup'  => $activeGroup,
            'primary'      => Admin::color()->get('primary'),
        ]);

        // 结构类并入元素 class：attributes 的 class 与字段选择器类必须合一，
        // 若 blade 元素自带 class 会与 attributes 的 class 重复，浏览器按首个生效、字段类被丢，
        // Dcat.init 选择器就匹配不到元素（初始化失效）。
        // 本字段类的 class 要在 parent::render() 的 setDefaultClass 之前自己拼好（含选择器类）
        $class = trim((string) $this->getElementClassString().' '.trim((string) ($this->attributes['class'] ?? '')));
        $class = trim($class.' stb-field');
        if ($selected !== '') {
            $class .= ' has-value';
        }
        if (! empty($this->attributes['disabled'])) {
            $class .= ' stb-disabled';
        }
        $this->attribute('class', $class);

        return parent::render();
    }
}
