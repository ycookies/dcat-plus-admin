<style>
.stb-field{position:relative}
.stb-control{position:relative;display:flex;align-items:center;min-height:30px;padding:2px 28px 2px 8px;cursor:pointer;
    background:#fff;border:1px solid #d2d6de;border-radius:4px;line-height:1.4}
.stb-field:not(.stb-disabled) .stb-control:hover,.stb-field.open .stb-control{border-color:var(--stb-primary,#3c8dbc)}
.stb-text{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#333;font-weight:600}
.stb-text.is-empty{opacity:.6;font-weight:400}
.stb-badge{flex-shrink:0;margin-left:6px;max-width:45%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
    font-size:11px;font-weight:400;color:#8a93a3;background:#f1f3f6;border-radius:3px;padding:1px 6px}
.stb-caret{position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#999;font-size:11px;transition:transform .2s}
.stb-field.open .stb-caret{transform:translateY(-50%) rotate(180deg)}
.stb-clear{display:none;position:absolute;right:9px;top:50%;transform:translateY(-50%);width:15px;height:15px;line-height:13px;
    text-align:center;border-radius:50%;background:#e8eaee;color:#8a93a3;font-size:10px}
.stb-clear:hover{background:#fbc6c6;color:#e74c3c}
.stb-field.has-value:not(.stb-disabled) .stb-control:hover .stb-caret{display:none}
.stb-field.has-value:not(.stb-disabled) .stb-control:hover .stb-clear{display:block}
.stb-panel{display:none;position:absolute;top:100%;left:0;right:0;z-index:100;margin-top:4px;
    background:#fff;border:1px solid #d2d6de;border-radius:4px;box-shadow:0 6px 18px rgba(0,0,0,.15)}
.stb-search{padding:8px;border-bottom:1px solid #eef0f3}
.stb-search input{width:100%;border:1px solid #d2d6de;border-radius:3px;padding:4px 8px;font-size:13px;outline:none;background:#fff;color:#333}
.stb-search input:focus{border-color:var(--stb-primary,#3c8dbc)}
.stb-tabs{display:flex;overflow-x:auto;white-space:nowrap;border-bottom:1px solid #eef0f3;scrollbar-width:thin}
.stb-tabs::-webkit-scrollbar{height:4px}
.stb-tab{flex-shrink:0;padding:7px 12px;font-size:13px;color:#666;cursor:pointer;border-bottom:2px solid transparent;user-select:none}
.stb-tab:hover{color:var(--stb-primary,#3c8dbc)}
.stb-tab.active{color:var(--stb-primary,#3c8dbc);border-bottom-color:var(--stb-primary,#3c8dbc);font-weight:600}
.stb-list{max-height:240px;overflow-y:auto}
.stb-option{display:flex;align-items:center;padding:6px 12px;font-size:13px;color:#333;cursor:pointer}
.stb-option:hover{background:#f4f7fa}
.stb-option.active{color:var(--stb-primary,#3c8dbc);font-weight:600}
.stb-option .stb-check{display:none;margin-left:auto;padding-left:8px;font-weight:700}
.stb-option.active .stb-check{display:inline}
.stb-cat{padding:5px 12px 2px;font-size:11px;color:#98a1ae;background:#fafbfc}
.stb-empty{padding:14px 12px;font-size:12px;color:#98a1ae;text-align:center}
body.dark-mode .stb-control{background:#2a2e35;border-color:#4b515c}
body.dark-mode .stb-text{color:#d5d9e0}
body.dark-mode .stb-badge{background:#3e434c;color:#8b93a1}
body.dark-mode .stb-clear{background:#3e434c;color:#8b93a1}
body.dark-mode .stb-panel{background:#2a2e35;border-color:#4b515c;box-shadow:0 6px 18px rgba(0,0,0,.5)}
body.dark-mode .stb-search{border-bottom-color:#3e434c}
body.dark-mode .stb-search input{background:#1f232a;border-color:#4b515c;color:#d5d9e0}
body.dark-mode .stb-tabs{border-bottom-color:#3e434c}
body.dark-mode .stb-tab{color:#8b93a1}
body.dark-mode .stb-option{color:#d5d9e0}
body.dark-mode .stb-option:hover{background:#343a44}
body.dark-mode .stb-cat{color:#7d8492;background:#1f232a}
</style>

<div class="{!! $viewClass['form-group'] !!}">
    <label class="{!! $viewClass['label'] !!} control-label">{!! $label !!}</label>
    <div class="{!! $viewClass['field'] !!}">
        @include('admin::form.error')

        <div style="--stb-primary:{{ $primary }}" {!! $attributes !!}>
            <div class="stb-control">
                <span class="stb-text {{ $displayText === '' ? 'is-empty' : '' }}" data-stb-text
                      data-placeholder="{{ $placeholder }}">{{ $displayText !== '' ? $displayText : $placeholder }}</span>
                <span class="stb-badge" data-stb-badge @if($displayGroup === '') style="display:none" @endif>{{ $displayGroup }}</span>
                @if(! $disabled)
                    <span class="stb-clear" data-stb-clear>✕</span>
                    <span class="stb-caret">▾</span>
                @endif
            </div>

            @if(! $disabled)
                <input type="hidden" class="stb-input" name="{!! $name !!}" value="{{ $value }}">
                <div class="stb-panel">
                    <div class="stb-search"><input type="text" data-stb-search placeholder="{{ trans('admin.search') }}..."></div>
                    <div class="stb-tabs" data-stb-tabs></div>
                    <div class="stb-list" data-stb-list></div>
                </div>
                <script type="application/json" data-stb-json>{!! json_encode($groups, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
            @endif
        </div>

        @include('admin::form.help-block')

    </div>
</div>

@if(! $disabled)
<script init="{!! $selector !!}">
var $wrap = $this,
    $input = $wrap.find('.stb-input'),
    $control = $wrap.find('.stb-control'),
    $panel = $wrap.find('.stb-panel'),
    $tabs = $wrap.find('[data-stb-tabs]'),
    $list = $wrap.find('[data-stb-list]'),
    $search = $wrap.find('[data-stb-search]'),
    $text = $wrap.find('[data-stb-text]'),
    $badge = $wrap.find('[data-stb-badge]'),
    groups = [],
    active = {{ (int) $activeGroup }},
    flat = {};

try { groups = JSON.parse($wrap.find('[data-stb-json]').text()); } catch (e) {}

groups.forEach(function (g, gi) {
    var options = g.options || {};
    for (var v in options) {
        if (!(v in flat)) flat[v] = { label: String(options[v]), group: gi };
    }
});

var selected = $input.val() || '';

function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }

function renderTabs() {
    var html = '';
    groups.forEach(function (g, gi) {
        html += '<div class="stb-tab' + (gi === active ? ' active' : '') + '" data-gi="' + gi + '">' + esc(g.label) + '<\/div>';
    });
    $tabs.html(html);
    // 激活 tab 滚入可视区；延迟到面板 show 之后执行（隐藏态 offsetLeft/width 均为 0）
    setTimeout(function () {
        var $at = $tabs.find('.stb-tab.active');
        if ($at.length) $tabs.scrollLeft($at[0].offsetLeft - $tabs.width() / 2 + $at.outerWidth() / 2);
    }, 0);
}

function optionHtml(v, label, gi) {
    return '<div class="stb-option' + (String(v) === String(selected) ? ' active' : '') + '" data-v="' + esc(v) + '" data-g="' + gi + '">'
        + esc(label) + '<span class="stb-check">✓<\/span><\/div>';
}

function renderGroup(gi) {
    active = gi;
    renderTabs();
    var g = groups[gi] || { label: '', options: {} },
        html = '';
    for (var v in g.options) html += optionHtml(v, g.options[v], gi);
    $list.html(html || '<div class="stb-empty">该分组暂无选项<\/div>');
}

function renderSearch(q) {
    q = q.toLowerCase();
    var html = '';
    groups.forEach(function (g, gi) {
        var chunk = '';
        var options = g.options || {};
        for (var v in options) {
            if (String(v).toLowerCase().indexOf(q) > -1 || String(options[v]).toLowerCase().indexOf(q) > -1) {
                chunk += optionHtml(v, options[v], gi);
            }
        }
        if (chunk) html += '<div class="stb-cat">' + esc(g.label) + '<\/div>' + chunk;
    });
    renderTabs();
    $list.html(html || '<div class="stb-empty">无匹配结果<\/div>');
}

function setDisplay(value, fromGroup) {
    selected = String(value == null ? '' : value);
    // 同值可能出现在多个分组：点击时优先用所点分组的 label，否则回退首个出现的分组
    var hit = null;
    if (fromGroup !== undefined && groups[fromGroup] && groups[fromGroup].options[selected] !== undefined) {
        hit = { label: String(groups[fromGroup].options[selected]), group: fromGroup };
    } else {
        hit = flat[selected];
    }
    if (selected === '') {
        $text.text($text.attr('data-placeholder')).addClass('is-empty');
        $badge.text('').hide();
        $wrap.removeClass('has-value');
    } else if (hit) {
        $text.text(hit.label).removeClass('is-empty');
        var gl = groups[hit.group] ? groups[hit.group].label : '';
        $badge.text(gl).toggle(!! gl);
        $wrap.addClass('has-value');
        active = hit.group;
    } else {
        $text.text(selected).removeClass('is-empty');
        $badge.text('').hide();
        $wrap.addClass('has-value');
    }
}

function openPanel() {
    $search.val('');
    renderGroup(active >= 0 ? active : 0);
    $wrap.addClass('open');
    $panel.show();
}

function closePanel() {
    $wrap.removeClass('open');
    $panel.hide();
}

$control.on('click', function () {
    $wrap.hasClass('open') ? closePanel() : openPanel();
});

$tabs.on('click', '.stb-tab', function () {
    $search.val('');
    // 重渲染必须延后到本次 click 冒泡结束：同步执行会替换掉正在派发事件的 tab 节点，
    // 事件冒泡到 document 时 e.target 已成孤儿节点，document 关闭器 closest 判定失败误关面板
    var gi = Number($(this).attr('data-gi'));
    setTimeout(function () { renderGroup(gi); }, 0);
});

$search.on('input', function () {
    var q = $.trim(this.value);
    q ? renderSearch(q) : renderGroup(active >= 0 ? active : 0);
});

$list.on('click', '.stb-option', function () {
    var $opt = $(this),
        v = $opt.attr('data-v'),
        g = Number($opt.attr('data-g'));
    $input.val(v).trigger('change');
    setDisplay(v, isNaN(g) ? undefined : g);
    $list.find('.stb-option').removeClass('active');
    $opt.addClass('active');
    closePanel();
});

$wrap.find('[data-stb-clear]').on('click', function (e) {
    e.stopPropagation();
    $input.val('').trigger('change');
    setDisplay('');
    closePanel();
});

$(document).on('click', function (e) {
    // isConnected 防线：本字段任何 handler 在事件派发途中重渲染 DOM 都会把 e.target 变孤儿，
    // 孤儿节点 closest 必然为空，不能据此判定「点击了面板外」（同类问题的根治在渲染时机，此处兜底）
    if (e.target.isConnected && ! $(e.target).closest($wrap).length) closePanel();
});
</script>
@endif
